<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    MyController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-07 10:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;

use app\admin\model\HospitalModel;
use app\common\model\AttentionModel;
use app\common\model\WxConsumerInfoModel;
use app\common\service\BloodSugarService;
use app\common\service\DeliveryService;
use app\common\service\WeightService;
use app\consumer\model\ConsumerPayLogModel;
use app\consumer\model\MyModel;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\repo\WxUserInfoRepo;
use app\consumer\service\PushControlService;
use app\consumer\service\ScreeningStatistics;
use app\consumer\service\UserService;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\RequestUtil;
use app\utils\Send;
use think\Controller;
use think\Request;
use think\response\Json;
use app\common\model\Weixin;

class MyController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 我的-首页
     *
     * @return Json
     * @author   Dylan
     * @datetime 2019-08-07 10:28
     *
     */
    public function index()
    {
        $data = [];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }

    /**
     * 我的-个人资料
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-07 10:29
     *
     */
    public function info(Request $request)
    {
        $starttimes = DateUtil::getMsecTime();
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        if ($request->isPost()) {

            $params = $request->only(['birth_date', 'real_name', 'educational_level', 'sex']);

            /* @var WxConsumerInfoModel $consumerInfo */
            $consumerInfo = WxConsumerInfoRepo::getConsumerBy($consumerId);

            if (isset($params['birth_date'])) {
                $consumerInfo->birth_date = $params['birth_date'];
            }

            if (isset($params['real_name'])) {
                $consumerInfo->real_name = $params['real_name'];
            }

            if (isset($params['educational_level'])) {
                $consumerInfo->educational_level = $params['educational_level'];
            }

            if (isset($params['sex'])
                && in_array(
                    $params['sex'],
                    [WxConsumerInfoModel::SEX_MALE, WxConsumerInfoModel::SEX_FEMALE]
                )
            ) {
                $consumerInfo->sex = $params['sex'];
            }

            $consumerInfo->save();

            self::returnMsg(200, []);
        }

        $wxUser = WxUserInfoRepo::getWxUserBy($userInfo['user_id']);

        /* 5.医院信息 */
        $field = ['hospital.id, hospital.name, hospital.version_type'];
        $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, $field);
        $isConsumerPay = $hospital['version_type'] == HospitalModel::VERSION_TYPE_CONSUMER_PAY ? 1 : 0;
        //会员到期时间
        $vipServiceTime = (new ConsumerPayLogModel())->fetchConsumerServiceTime($hospital['id'], $consumerId);
        //$vipExpireTime = strtotime($userInfo['vip_expire_time']) > 0 ? date('Y-m-d', strtotime($userInfo['vip_expire_time'])) : '';

        //孕周
        $gestationalWeek = '';
        if ($userInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
            $gestationalWeek = gestationalWeek($userInfo['last_menstrual']);
        }

        //最近分娩状态
        list($haveDelivery, $deliveryAge, $lastDeliveryTime) = (new DeliveryService())->fetchConsumerDeliveryStatus($consumerId);

        $groupLabel = '';
        if ($userInfo['group_label']) $groupLabel = WxConsumerInfoModel::GROUP_LABELS[$userInfo['group_label']];

        $data = [
            'info' => [
                'avatar' => ($wxUser['head_img_url'] && $wxUser['head_img_url'] != Constant::DOCTOR_CHAT_HEAD_IMAGE) ? $wxUser['head_img_url'] : Constant::CONSUMER_DEFAULT_AVATAR,
                'real_name' => $userInfo['real_name'],
                'birth_date' => $userInfo['birth_date'],
                'mobile' => CommonUtil::hideMobile($userInfo['mobile']),
                'groupLabel' => $groupLabel,
                'educational_level' => $userInfo['educational_level'],
                'sex' => $userInfo['sex'],
                'pregnancyState' => $userInfo['pregnancy_state'],
                'registrationNumber' => $userInfo['registration_number'],
                'nowWeight' => $userInfo['now_weight'],
                'lastMenstrual' => $userInfo['last_menstrual'],
                'isEvaluation' => $userInfo['is_evaluation'],
                'profession' => $userInfo['profession'],
                'height' => round($userInfo['height']),
                'pregnancyWeight' => round($userInfo['pregnancy_weight']),
                'isVip' => $vipServiceTime ? 1 : 0,
                'vipExpireTime' => $vipServiceTime,
                'isConsumerPay' => $isConsumerPay,
                'hospitalName' => $hospital['name'],
                'gestationalWeek' => $gestationalWeek,
                'haveDelivery' => $haveDelivery,
                'deliveryAge' => $deliveryAge,
                'lastDeliveryTime' => $lastDeliveryTime
            ],
        ];

        $logArr = [
            'route' => $request->url(),
            'role_id' => $consumerId,
            'params' => json_encode($request->param()),
            'return' => json_encode($data),
            'starttimes' => $starttimes,
        ];
        RequestUtil::log($logArr);

        self::returnMsg(200, $data);
    }

    /**
     * 更新为怀孕状态
     */
    public function pregnancy(Request $request)
    {
        $userInfo = $request->userInfo;
        $params = $request->post();
        $rule = [
            'registrationNumber' => 'require',
            'lastMenstrual' => 'require',
            'births' => 'require',
            'pregnancyWeight' => 'require',
        ];
        $validate = $this->validate($params, $rule);

        if ($validate !== TRUE) self::returnMsg(71001, [], $validate);
        if ($userInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
            self::returnMsg(71001, [], '您当前已经是孕期状态了');
        }

        $params['consumerId'] = $userInfo['id'];
        $params['height'] = $userInfo['height'];
        $result = (new DeliveryService())->pregnancy($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 方法描述 妈妈端干预指导列表查询
     *
     * @param    $request
     * @author   zhd
     * @date     2019-09-26 14:35:30
     */
    public function selectInterventionList(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        $pregnancyState = $request->get('pregnancyState', Constant::PREGNANCY_STATE[1]);

        $intervention = new InterventionModel();
        $interventionList = $intervention->selectInterventionList(
            [
                'consumerId' => $consumerId,
                'birthId' => $userInfo['birthId'],
                'page' => $request->get('page', 1),
                'is_send' => 1,
                'pageSize' => $request->get('pageSize', 15),
                'pregnancyState' => $pregnancyState,
                'extraType' => $request->get('extraType', '')
            ]
        );

        self::returnMsg(200, $interventionList);
    }

    public function myReportState(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $my = new MyModel();
        $result = $my->reportState($consumerId, $userInfo['birthId']);
        
        // 减重报告是非孕期 有时间限制 单独查询
        $pregnancyData = (new BloodSugarService())->getPregnancyDataByDate($userInfo['id'], date('Y-m-d'));
        if ($pregnancyData['isPregnancy']) {
            $result['loseWeight'] = 0;
        } else {
            $where = [['consumer_id', '=', $userInfo['id']], ['is_send', '=', 1], ['is_delete', '=', 0]];
            if (!empty($pregnancyData['preDate'])) {
                $where[] = ['create_time', '>', $pregnancyData['preDate']];
            }
            if (!empty($pregnancyData['nextDate'])) {
                $where[] = ['create_time', '<', $pregnancyData['nextDate']];
            }
            $result[0]['loseWeight'] = (new Weixin())->countCommon('t_lose_weight_report', $where) ? 1 : 0;
        }

        self::returnMsg(200, $result[0]);
    }

    /**
     * 查询报告是否生成
     * @param Request $request
     */
    public function reportIsReady(Request $request)
    {
        $params = $request->get();
        $rule = ['type' => 'require'];
        $validate = $this->validate($params, $rule);
        $typeArr = ["gdm", "ffq", "risk", "accurate"];

        if ($validate !== TRUE || !in_array($params['type'], $typeArr)) {
            self::returnMsg(71001, [], $validate);
        }

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        //判断用户状态(关闭)
        if (isset($userInfo['is_close']) && $userInfo['is_close'] == 1) self::returnMsg(10000, []);

        if (!method_exists((new ScreeningStatistics()), $params['type'])) {
            self::returnMsg(71001, [], $validate);
        }

        $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId'])) ? $params['deliveryId'] : $userInfo['birthId'];

        $att = AttentionModel::where(
            ['attention_user' => $consumerId, 'source_type' => 3])->order('id', 'desc'
        )->find();

        $result = ScreeningStatistics::{$params['type']}($consumerId, $att['attention_source'], $birthId, $userInfo['pregnancy_state']);

        self::returnMsg(200, $result);
    }

    public function saveBaseInfo(Request $request)
    {
        $userInfo = $request->userInfo;
        $params = $request->post();
        $rule = [
//            'lastMenstrual'   => 'require|date',
//            'height'          => 'require',
//            'pregnancyWeight' => 'require',
            'nowWeight' => 'require',
//            'birthDate'       => 'require|date',
//            'husbandBirthday' => 'date'
        ];

        $validate = $this->validate($params, $rule);

        if ($validate !== TRUE) {
            self::returnMsg(71004, [], $validate);
        }

        (new UserService())->saveUserInfo($params, ['id' => $userInfo['id']], $userInfo['birthId']);

        self::returnMsg();
    }

    public function getBaseInfo(Request $request)
    {
        $userInfo = $request->userInfo;

        $consumerId = $userInfo['id'];
        $lastWeight = (new WeightService())->lastWeight($consumerId, $userInfo['birthId']);
        $nowWeight = !is_null($lastWeight) ? $lastWeight->weight : '';

        $baseInfo['height'] = floatval($userInfo['height']);
        $baseInfo['pregnancyWeight'] = !empty($userInfo['pregnancy_weight']) ? floatval($userInfo['pregnancy_weight']) : '';
        $baseInfo['nowWeight'] = $nowWeight ?? '';
        $baseInfo['bornWeight'] = $userInfo['born_weight'] ?? '';
        $baseInfo['householdIncome'] = !empty($userInfo['household_income']) ? floatval($userInfo['household_income']) : '';
        $baseInfo['birthDate'] = strtotime($userInfo['birth_date']) > 0 ? $userInfo['birth_date'] : '';
        $baseInfo['lastMenstrual'] = $userInfo['last_menstrual'] ?? '';
        $baseInfo['profession'] = $userInfo['profession'];
        $baseInfo['educationalLevel'] = $userInfo['educational_level'];
        $baseInfo['age'] = empty($userInfo['birth_date']) ? '' : birthday($userInfo['birth_date']);
        $baseInfo['gestationalWeek'] = empty($userInfo['last_menstrual']) ? '' : gestationalWeek($userInfo['last_menstrual']);
        $baseInfo['outpatientName'] = '';

        $bmi = '';
        if (!empty($userInfo['height']) && !empty($userInfo['pregnancy_weight'])) {
            $bmi = CalculatUtil::bmi($userInfo['height'], $userInfo['pregnancy_weight']);
        }

        $weiXin = new Weixin();

        // 查询患者的科室
        $attentionSource = $weiXin->queryCommonOrder('t_attention',
            [
                'attention_user' => $userInfo['id'],
                'user_type' => 2,
                'source_type' => 3,
                'is_delete' => 0
            ], 'attention_source attentionSource', 'id desc');
        if (!empty($attentionSource)) {
            $outName = $weiXin->selectOutpatientInfo($attentionSource['attentionSource']);
            if (!empty($outName)) {
                $baseInfo['outpatientName'] = $outName['outpatientName'];
            }
        }

        $baseInfo['bmi'] = round($bmi, 2);
        $baseInfo['registrationNumber'] = $userInfo['registration_number'];
        $baseInfo['husbandBirthday'] = strtotime($userInfo['husband_birthday']) > 0 ? $userInfo['husband_birthday'] : '';
        $baseInfo['husbandHeight'] = $userInfo['husband_height'] ?? '';
        $baseInfo['husbandWeight'] = $userInfo['husband_weight'] ?? '';
        $baseInfo['attendingGroup'] = $userInfo['attending_group'] ?? '';
        $baseInfo['realName'] = $userInfo['real_name'];

        self::returnMsg(200, $baseInfo);
    }


    /**
     * 获取推送开关控制
     */
    public function getPushControl(Request $request)
    {
        $userInfo = $request->userInfo;

        $result = (new PushControlService())->getConsumerPushControl($userInfo['id']);

        self::returnMsg(200, $result);
    }

    /**
     * 设置用户推送开关控制
     */
    public function setPushControl(Request $request)
    {
        $userInfo = $request->userInfo;
        $params = $request->post();
        $rule = [
            'controlId' => 'require',
        ];

        $validate = $this->validate($params, $rule);
        if ($validate !== TRUE) {
            self::returnMsg(71004, [], $validate);
        }

        $params['consumerId'] = $userInfo['id'];
        $result = (new PushControlService())->setConsumerPushControl($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}