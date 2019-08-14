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


use app\common\exception\FailureException;
use app\consumer\logic\RegisterLogic;
use app\consumer\model\AnswerModel;
use app\consumer\model\WxConsumerInfoModel;
use app\consumer\repo\AttentionRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\validate\ConsumerInfoValidate;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Send;
use app\utils\SendSmsUtil;
use think\facade\Cache;
use think\Controller;
use think\Request;
use think\response\Json;
use think\Validate;

class AuthController extends Controller
{

    use Send;

    // 验证失败是否抛出异常
    protected $failException = true;


    /**
     * 发送短信验证码
     *
     * @author   Dylan
     * @datetime 2019-07-31 14:19
     *
     * @param  Request  $request
     */
    public function sendsms(Request $request)
    {
        $userInfo = $request->userInfo;

        $data = $request->param();

        // 1.参数验证
        $validate = new Validate;
        $validate->rule(
            [
                'mobile|手机号' => 'require|regex:1[3-8]{1}[0-9]{9}'
            ]
        );

        if (!$validate->check($data)) {
            self::returnMsg(6110,[], $validate->getError());
        }

        // 2.发送验证码
        $randNum = randomkeys(4, true);
        $content = (new SendSmsUtil)->sendSms($data['mobile'], Constant::TEMPLATE_ID, ['code' => $randNum]);
        $redis = Cache::store('redis');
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
     * @author   Dylan
     * @datetime 2019-07-31 10:53
     *
     * @param  Request  $request
     * @throws FailureException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function register(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();

        if ($request->isGet()) {

            $data = AttentionRepo::getRegisterDoctorInfo($consumerId);

            self::returnMsg(200, $data);
        }

        // 1.参数验证
        $validate = new ConsumerInfoValidate;
        if (!$validate->scene('register')->check($params)) {
            self::returnMsg(6120,[], $validate->getError());
        }

        // 2.验证码校验
        /** 检验验证码是否正确 */
        $obj = model('Weixin')->queryDataDict('msg_code');
        $objArray = $obj->toArray();
        $redis = Cache::store('redis');
        if ($objArray['data'][0]['item_value'] != $params['validate_code']) {
            $code = $redis->get(sprintf(Constant::REDIS_MOBILE_PREFIX, $params['mobile'], $userInfo['openid']));
            if ($code == null) {
                self::returnMsg(4402);
            }
            if ($code != $params['validate_code']) {
                self::returnMsg(4403);
            }
        }

        //  更新
        $model = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);
        $model->mobile = $params['mobile'];
        $model->real_name = $params['real_name'];
        $model->registration_number = $params['registration_number'];
        $model->reg_time = date("Y-m-d H:i:s");
        $model->register_status = 1;

        $model->save();

        self::returnMsg(200, [], '注册成功');
    }

    /**
     * 判断用户状态
     *
     * @author   Dylan
     * @datetime 2019-08-10 14:30
     *
     * @param  Request  $request
     * @return Json
     */
    public function status(Request $request)
    {
        $userInfo = $request->userInfo;

        $evaluationStatus = AnswerModel::where('consumer_id', $userInfo['id'])
            ->where('is_delete', '=', 0)
            ->value('1');

        $data = [
            'register_status'   => $userInfo['register_status'], //是否注册
            //'subscribe_status'  => $userInfo['subscribe_status'], //是否订阅
            'evaluation_status' => empty($evaluationStatus) ? 0 : 1 //是否测评
        ];

        self::returnMsg(200, $data, '');
    }

    /**
     * 测评问卷
     *
     * @author   Dylan
     * @datetime 2019-07-31 10:53
     *
     * @param  Request  $request
     * @param  RegisterLogic  $registerLogic
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function evaluation(Request $request, RegisterLogic $registerLogic)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $data = $request->param();

        $baseInfo = isset($data['baseInfo']) ? $data['baseInfo'] : [];

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        if (empty($baseInfo)) {
            self::returnMsg(6130,[], '请输入测评信息');
        }

        // 1.参数验证
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            self::returnMsg(6131,[], $validate->getError());
        }

        $bmi = CalculatUtil::bmi($baseInfo['height'], $baseInfo['pregnancyWeight']);

        // 4.孕妇端归组 低危组、高危组、疾病组（提示）
        $groupItem = 'low_risk_group';
        foreach ($questions as $question) {
            if ($question['code'] == 11) {
                $groupItem = 'disease_group';
                break;
            }

            if ($groupItem) {
                break;
            }

            if (in_array($question['code'], [19, 31, 12, 13, 24])) {
                $groupItem = 'high_risk_group';
            }
        }

        if ($groupItem == 'low_risk_group') {
            if ($bmi > 28) {
                $groupItem = 'high_risk_group';
            }
        }

        // 2.更新数据
        /* @var WxConsumerInfoModel $model */
        $model = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if ($model->is_evaluation == 1) {
            self::returnMsg(6131);
        }

        //        $model->gestational_week = $baseInfo['gestational_week']; // 孕周通过计算获得
        $model->last_menstrual = $baseInfo['lastMenstrual'];
        $model->height = $baseInfo['height'];
        $model->pregnancy_weight = $baseInfo['pregnancyWeight'];
        $model->now_weight = $baseInfo['nowWeight'];
        $model->group_label = $groupItem;
        $model->is_evaluation = 1;
        $model->save();


        // 3.插入测评答案数据
        $registerLogic->answer($consumerId, $questions);


        // 5.初始化孕期体重表
        $weights = CalculatUtil::curve($bmi);
        $registerLogic->initConsumerPregnancyWeight($consumerId, $weights);

        self::returnMsg(200, [], '测评成功');
    }
}
