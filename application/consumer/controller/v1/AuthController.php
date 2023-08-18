<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AuthController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 10:48
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;

use app\admin\model\HospitalModel;
use app\common\exception\FailureException;
use app\common\model\AttentionModel;
use app\common\model\LogHandleModel;
use app\common\model\TeachHospitalModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\service\DeliveryService;
use app\common\service\HospitalStoreService;
use app\common\service\MiddleService;
use app\common\service\WeightService;
use app\common\service\PushService;
use app\consumer\model\ConsumerPayLogModel;
use app\consumer\repo\AttentionRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\service\BirthService;
use app\consumer\service\PayService;
use app\consumer\validate\ConsumerInfoValidate;
use app\doctor\model\InterventionModel;
use app\doctor\service\HisService;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\RemarkUtil;
use app\utils\RequestUtil;
use app\utils\Send;
use app\utils\SendSmsUtil;
use think\Controller;
use think\facade\Cache;
use think\facade\Cookie;
use think\facade\Log;
use think\Request;
use think\Validate;
use app\utils\YlySignService;
use app\consumer\service\PartnerService;
use think\facade\Env;

class AuthController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 发送短信验证码
     *
     * @param Request $request
     * @author   Dylan
     * @datetime 2019-07-31 14:19
     *
     */
    public function sendsms(Request $request)
    {
        $userInfo = $request->userInfo;

        $data = $request->param();

        // 1.参数验证
        $validate = new Validate;
        $validate->rule(
            [
                'mobile|手机号' => 'require|regex:1[3-9]{1}[0-9]{9}'
            ]
        );

        if ( !$validate->check($data)) {
            self::returnMsg(6110, [], $validate->getError());
        }

        // 2.发送验证码
        $randNum = randomkeys(4, TRUE);
        $content = (new SendSmsUtil)->sendSms($data['mobile'], Constant::TEMPLATE_ID, ['code' => $randNum]);
        $redis   = Cache::store('redis');
        $redis->set(
            sprintf(Constant::REDIS_MOBILE_PREFIX, $data['mobile'], $userInfo['openid']),
            $randNum,
            300
        );
        model("Weixin")->insertCommon(
            't_log_sms',
            [
                'mobile'         => $data['mobile'],
                'validate_code'  => $randNum,
                'sms_type'       => 0,
                'result_content' => json_encode($content),
                'ip'             => request()->ip(),
                'openid'         => '',
                'user_type'      => 0,
            ]
        );

        self::returnMsg(200, [], '发送成功');
    }

    /**
     * 注册第一步
     *
     * @param Request $request
     * @throws FailureException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-07-31 10:53
     *
     */
    public function register(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();

        if ($request->isGet()) {

            $data = AttentionRepo::getRegisterDoctorInfo($consumerId);
            /** 2019-11-14 update：zhd 显示头像统一为医护端头像 */
            $data['avatar'] = Constant::DOCTOR_CHAT_HEAD_IMAGE;
            self::returnMsg(200, $data);
        }

        // 1.参数验证
        $validate = new ConsumerInfoValidate;
        if ( !$validate->scene('register')->check($params)) {
            self::returnMsg(6120, [], $validate->getError());
        }

        // 2.验证码校验
        /** 检验验证码是否正确 */
        $obj      = model('Weixin')->queryDataDict('msg_code');
        $objArray = $obj->toArray();
        $redis    = Cache::store('redis');
        if ($objArray['data'][0]['item_value'] != $params['validate_code']) {
            $code = $redis->get(sprintf(Constant::REDIS_MOBILE_PREFIX, $params['mobile'], $userInfo['openid']));
            if ($code == NULL) {
                self::returnMsg(4402);
            }
            if ($code != $params['validate_code']) {
                self::returnMsg(4403);
            }
        }

        $userModel = new WxConsumerInfoModel();
        $userItem  = $userModel->item(['mobile' => $params['mobile'], 'is_delete' => 0], 'id,user_id,perfect_status');

        //对接北京妇产的临时解决方案,没得办法了。。。。
        if ( !empty($userItem) && !empty($userInfo['id']) && $userItem['id'] != $userInfo['id']) {

            $attModel    = new AttentionModel();
            $wxUserModel = new WxUserInfoModel();

            $uuid = str_replace('-', '', uuid());
            $removeMobile = $params['mobile'].'_remove_'.$uuid;
            $userModel->save(['is_delete' => 1], ['id' => $userInfo['id'], 'mobile' => $removeMobile]);
            $wxUserModel->save(['is_delete' => 1], ['openid' => $userInfo['openid']]);
            $wxUserModel->save(['openid' => $userInfo['openid'], 'unionid' => $userInfo['unionid']],
                ['id' => $userItem['user_id']]
            );

            $attModel->save(['is_delete' => 1], ['attention_user' => $userInfo['id']]);

            self::returnMsg(200, ['perfect_status' => intval($userItem['perfect_status'])], '注册成功');
        }

        $set = [
            'mobile'          => $params['mobile'],
            'real_name'       => $params['real_name'],
            'reg_time'        => date("Y-m-d H:i:s"),
            'register_status' => 1,
            'is_close'        => 0
        ];

        // todo 若医院为用户人数套餐，减少有效数
        $comboFlag = (new PayService())->checkHospitalConsumerCombo(3, $userInfo['id']);
        if ($comboFlag) $set['is_close'] = 1;            //患者人数套餐且已达到人数上线, 关闭用户

        //  更新
        $weiXin = new Weixin();

        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $userInfo['id']], $set);
        LogHandleModel::consumerUpdate($userInfo['id'], __METHOD__, 0, $userInfo, $set);

        // 查询是否有匹配的 HIS 数据（异步）
        $host       = Env::get('APP_ADMIN_URL') . '/v1/his/consumer/sync/register';
        $asyncParam = [
            'consumerId' => $userInfo['id'],
            'mobile'     => $params['mobile']
        ];
        curlByPost($host, $asyncParam, [], 1);

        //todo 同步用户到布谷中台
        //(new MiddleService())->syncConsumerToMiddle($params['mobile']);

        self::returnMsg(200, [], '注册成功');
    }

    /**
     * 方法描述 用户完善信息
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-08-26 17:06:30
     * @name time
     */
    public function perfect(Request $request, WeightService $weightService)
    {

        $userInfo = $request->userInfo;
        $param    = $request->put();

        if ($userInfo['register_status'] == 0) {
            self::returnMsg(5001);
        }

        if ($param['height'] < 100 || $param['height'] > 250) {
            self::returnMsg(5001, [], '身高异常，范围应在【100-250】');
        }

        if ( !empty($param['pregnancyWeight']) && ($param['pregnancyWeight'] < 30 || $param['pregnancyWeight'] > 250)) {
            self::returnMsg(5001, [], '体重异常，范围应在【30-250】');
        }

        if ($userInfo['perfect_status'] == 1) {
            self::returnMsg(5001, [], '用户信息已完善');
        }

        $birthId = !empty($param['deliveryId']) ? $param['deliveryId'] : '';
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $weiXin = new Weixin();
        $data   = [
            'birth_date'          => $param['birthDate'],
            'profession'          => $param['profession'],
            'height'              => $param['height'],
            'perfect_status'      => 1,
            'perfect_time'        => date('Y-m-d H:i:s', time()),
            'pregnancy_state'     => $param['pregnancyState'],
            'registration_number' => $param['registrationNumber'],
        ];

        if (isset($param['attendingGroup']) && $param['attendingGroup'] != '') {
            $data['attending_group'] = $param['attendingGroup'];
        }

        //初始胎次信息
        $deliveryData = [];
        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            $data['pregnancy_weight'] = $param['pregnancyWeight'];
            $data['last_menstrual']   = $param['lastMenstrual'];
            $data['births']           = $param['births'];
            $data['due_date']         = dueDate($param['lastMenstrual']);

            $deliveryData = [
                'consumerId'         => $userInfo['id'],
                'lastMenstrual'      => $param['lastMenstrual'],
                'pregnancyWeight'    => $param['pregnancyWeight'],
                'births'             => $param['births'],
                'registrationNumber' => $param['registrationNumber'],
                'height'             => $param['height'],
            ];
        }

        //添加胎次信息
        if ($deliveryData) {
            $deliveryRes = (new DeliveryService())->pregnancy($deliveryData);
            if ( !$deliveryRes || $deliveryRes['code'] != 200) {
                $logInfo = [
                    'params'         => $param,
                    'deliveryParams' => $deliveryData,
                    'deliveryRes'    => $deliveryRes
                ];
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode($logInfo, JSON_UNESCAPED_UNICODE), 'log');
//                $deliveryMsg = !empty($deliveryRes['msg']) ? $deliveryRes['msg'] : '胎次记录失败';
//                self::returnMsg(5002, [], $deliveryMsg);
            }
        }

        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $userInfo['id']], $data);
        LogHandleModel::consumerUpdate($userInfo['id'], __METHOD__, $birthId, $userInfo, $data);

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $consumer                  = new WxConsumerInfoModel();
            $consumer->id              = $userInfo['id'];
            $consumer->pregnancy_state = Constant::PREGNANCY_STATE[0];

            // 若为孕前 则孕前体重则是当前体重
            $weightService->day($consumer, date('Y-m-d H:i:s', time()), $param['pregnancyWeight'], '', $birthId);
        }

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            $bmi   = round(CalculatUtil::bmi($param['height'] / 100, $param['pregnancyWeight']), 2);
            $count = $weiXin->countCommon('t_consumer_pregnancy_weight',
                ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0]);
            if ($count == 0) {
                $weightService->resetCurve($userInfo['id'], $bmi, FALSE, $birthId);
            } else {
                $weightService->resetCurve($userInfo['id'], $bmi, TRUE, $birthId);
            }
        }

        // 完善信息后给用户推送客服信息
        if ($pushTitle = (new PushService)->getEvaluationResultPushTitle(9)) {
            subSendCustomMsg($userInfo['openid'], $pushTitle, WxUserInfoModel::USER_TYPE_CONSUMER);
        }

        self::returnMsg();
    }

    /**
     * 判断用户状态
     *
     * @param Request $request
     * @author   Dylan
     * @datetime 2019-08-10 14:30
     *
     */
    public function status(Request $request)
    {
        try {
            $starttimes = DateUtil::getMsecTime();
            $userInfo   = $request->userInfo;

            $weiXin    = new Weixin();
            $nutrition = $weiXin->queryCommon('t_ffq_questionnaire_result',
                ['consumer_id' => $userInfo['id'], 'delivery_id' => $userInfo['birthId'], 'is_delete' => 0], 'id');

            /* 5.医院信息 */
            $field    = ['hospital.id, hospital.name, hospital.version_type'];
            $hospital = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], $field);
            //$vipServiceTime = (new ConsumerPayLogModel())->fetchConsumerServiceTime($hospital['id'], $userInfo['id']);

            //家医小程序入口标识
            $fmMiniProgramFlag = 0;
            $config            = config('family_doctor_config');
            $hospitalIdArr     = !empty($config['consumer_open_hospital']) ? explode(',', $config['consumer_open_hospital']) : [];
            if ($hospitalIdArr && in_array($hospital['id'], $hospitalIdArr)) $fmMiniProgramFlag = 1;

            //商城标识
            $store = (new HospitalStoreService())->findStoreByHospital($hospital['id'], 'home');

            //所在医院是否开通孕育科教
            $pregnantTeachFlag = (new TeachHospitalModel())->checkHospitalFlag($hospital['id']);

            //todo init consumer birth
            (new BirthService())->initConsumerBirth($userInfo['id'], $userInfo['pregnancy_state'], $userInfo['last_menstrual']);

            $data = [
                'register_status'   => $userInfo['register_status'] == 1 ? 1 : 0, //是否注册
                //'subscribe_status'  => $userInfo['subscribe_status'], //是否订阅
                'evaluation_status' => $userInfo['is_evaluation'] == 1 ? 1 : 0, //是否测评
                'perfect_status'    => $userInfo['perfect_status'] == 1 ? 1 : 0,
                'pregnancy_state'   => $userInfo['pregnancy_state'],
                'nutrition_status'  => empty($nutrition) ? 0 : 1,
                'fmMiniProgramFlag' => $fmMiniProgramFlag,
                'store'             => $store,
                'pregnantTeachFlag' => $pregnantTeachFlag ? 1 : 0
            ];

            $logArr = [
                'route'      => $request->url(),
                'role_id'    => $userInfo['id'],
                'params'     => json_encode($request->param()),
                'return'     => json_encode($data),
                'starttimes' => $starttimes,
            ];
            RequestUtil::log($logArr);

            self::returnMsg(200, $data, '');
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            self::returnMsg($e->getCode(), [], $e->getMessage());
        }
    }

    /**
     * 布谷引流注册方法
     * @param Request $request
     */
    public function partnerRegister(Request $request)
    {
        $params   = $request->get();
        $rule     = ['registerData' => 'require'];
        $validate = $this->validate($params, $rule);

        if ($validate !== TRUE) {
            self::returnMsg(71001, [], $validate);
        }

        $signService = new YlySignService(config('app.yly_partner'));
        $data        = $signService->decrypt($params['registerData']);

        if ($data == FALSE) {
            self::returnMsg(71002, [], '数据解密失败');
        }

        $data = json_decode($data, TRUE);
        if ($signService->checkSign($data) !== TRUE) {
            self::returnMsg(71003, [], '签名错误');
        }

        $result = (new PartnerService())->channelUserRegister($data);

        if ($result['code'] !== 200) {
            self::returnMsg(71004, [], '注册失败请刷新重试');
        }

        $url = config('app.location.web_host');
        $url .= "/consumer.html#/gdm?partnerRegister=1";
        Cookie::set('token', $result['data']['token'], 86000);

        return $this->redirect($url);
    }

    public function getTestData(Request $request)
    {
        $params = $request->get();

        $signService    = new YlySignService(config('app.yly_partner'));
        $params['sign'] = $signService->getSign($params);
        $str            = $signService->encrypt(json_encode($params, 256));
        $registerData   = urlencode($str);

        self::returnMsg(200, [$registerData], 'success');
    }

    public function protocolCoincide(Request $request)
    {
        $userInfo          = $request->userInfo;
        $interventionModel = new InterventionModel();
        $list              = $interventionModel->queryDataDict('protocol_coincide', 'desc');
        if ( !empty($list)) {
            $data = $list[0];
            if ($userInfo['protocol_version'] == NULL || $userInfo['protocol_version'] != $data['item_key']) {
                $result = [
                    'registerStatus'  => $userInfo['register_status'],
                    'protocolContext' => $data['item_value'],
                    'protocolVersion' => $data['item_key']
                ];

                self::returnMsg(200, $result);
            }
        }

        self::returnMsg();
    }

    public function recodeProtocolCoincide(Request $request)
    {

        $userInfo          = $request->userInfo;
        $interventionModel = new InterventionModel();
        $list              = $interventionModel->queryDataDict('protocol_coincide', 'desc');
        if ( !empty($list)) {
            $data   = $list[0];
            $weiXin = new Weixin();
            $weiXin->updateCommon('t_wx_consumer_info', ['id' => $userInfo['id']], ['protocol_version' => $data['item_key']]);
        }

        self::returnMsg();
    }

    /**
     * 用户注销
     * @param Request $request
     * @return void
     */
    public function cancelAccount(Request $request) {
        $userInfo          = $request->userInfo;
        $userModel = new WxConsumerInfoModel();
        $wxUserModel = new WxUserInfoModel();
        $attModel    = new AttentionModel();

        $uuid = str_replace('-', '', uuid());
        $removeMobile = $userInfo['mobile'].'_remove_'.$uuid;
        $userModel->save(['is_delete' => 1], ['id' => $userInfo['id'], 'mobile' => $removeMobile]);
        $wxUserModel->save(['is_delete' => 1], ['openid' => $userInfo['openid']]);
        $attModel->save(['is_delete' => 1], ['attention_user' => $userInfo['id']]);
        $model = new Weixin();
        $data = $model->queryCommon('t_wx_mp_user_info', ['unionid' => $userInfo['unionid'], 'is_delete' => 0], '*');
        if (!empty($data)) {
            $model->updateCommon('t_wx_mp_user_info', ['unionid' => $userInfo['unionid']], ['is_delete' => 1]);
        }

        self::returnMsg(200, [], 'success');
    }
}

