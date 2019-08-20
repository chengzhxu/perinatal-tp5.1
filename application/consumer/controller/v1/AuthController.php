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
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\service\EvaluationService;
use app\common\service\PushService;
use app\common\service\WeightService;
use app\consumer\repo\AttentionRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\validate\ConsumerInfoValidate;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Send;
use app\utils\SendSmsUtil;
use think\Controller;
use think\facade\Cache;
use think\Request;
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
            self::returnMsg(6110, [], $validate->getError());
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
            self::returnMsg(6120, [], $validate->getError());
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
     */
    public function status(Request $request)
    {
        $userInfo = $request->userInfo;

        $data = [
            'register_status'   => $userInfo['register_status'] == 1 ? 1 : 0, //是否注册
            //'subscribe_status'  => $userInfo['subscribe_status'], //是否订阅
            'evaluation_status' => $userInfo['is_evaluation'] == 1 ? 1 : 0 //是否测评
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
     * @param  EvaluationService  $evaluationService
     * @param  WeightService  $weightService
     * @param  PushService  $pushService
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function evaluation(Request $request, EvaluationService $evaluationService, WeightService $weightService, PushService $pushService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $data = $request->param();

        $baseInfo = isset($data['baseInfo']) ? $data['baseInfo'] : [];

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        if (empty($baseInfo)) {
            self::returnMsg(6130, [], '请输入测评信息');
        }

        // 1.参数验证
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            self::returnMsg(6131, [], $validate->getError());
        }

        // 1.获取孕妇基本信息
        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
//        if (empty($consumer) || $consumer->is_evaluation == 1) {
//            self::returnMsg(6131);
//        }


        $bmi = CalculatUtil::bmi($baseInfo['height']  / 100, $baseInfo['pregnancyWeight']);

        $age = birthday($baseInfo['birthDate']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses) = $evaluationService->getGroupLabel($consumer, $questions, $bmi, $age);
        // 更新疾病标签
        $evaluationService->doIllness($consumer, $illnesses);



        // 3.更新数据

        $consumer->last_menstrual = $baseInfo['lastMenstrual'];
        $consumer->due_date = dueDate($baseInfo['lastMenstrual']);
        $consumer->birth_date = $baseInfo['birthDate'];
        $consumer->height = $baseInfo['height'];
        $consumer->pregnancy_weight = $baseInfo['pregnancyWeight'];
        $consumer->now_weight = $baseInfo['nowWeight'];
        $consumer->born_weight = $baseInfo['bornWeight'];
        $consumer->group_label = $groupItem;
        $consumer->profession = $baseInfo['profession'];
        $consumer->educational_level = $baseInfo['educationalLevel'];
        $consumer->is_evaluation = 1;

        $consumer->save();


        // 4.插入测评答案数据
        $evaluationService->answer($consumerId, $questions);
        // 记录测评结果
        list($txt, $keyword)  = $evaluationService->getSuggestion($consumer);

        $evaluationService->addResult($consumer, $txt, $keyword);

        // 5.初始化孕期体重表
        $weightService->resetCurve($consumer, $bmi);

        // 6.推送数据
        $pushService->addWeight($consumer);



        self::returnMsg(200, [], '测评成功');
    }


    /**
     * 方法描述
     *
     * @author   Dylan
     * @datetime 2019-08-16 19:42
     *
     * @param  Request  $request
     * @param  EvaluationService  $evaluationService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function evaluationResult(Request $request, EvaluationService $evaluationService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        $txt = '';
        $evaluationResult  = $evaluationService->getResult($consumer);;
        if (!empty($evaluationResult)) {
            $txt = $evaluationResult->evaluation_txt;
        }

        $data = ['txt' => $txt];

        self::returnMsg(200, $data);
    }
}
