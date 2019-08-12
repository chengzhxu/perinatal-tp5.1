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
use app\consumer\validate\ConsumerInfoValidate;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Send;
use app\utils\SendSmsUtil;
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
     * @return \think\response\Json
     * @throws FailureException
     */
    public function sendsms(Request $request)
    {
        $data = $request->param();

        // 1.参数验证
        $validate = new Validate;
        $validate->rule(
            [
                'mobile|手机号' => 'require|regex:1[3-8]{1}[0-9]{9}'
            ]
        );

        if (!$validate->check($data)) {
            $result = ['msg' => $validate->getError(), 'code' => 100001, 'code' => 422];
            throw new FailureException($result);
        }

        // 2.发送验证码
        $randnum = randomkeys(4, true);
        $content = (new SendSmsUtil)->sendSms($data['mobile'], Constant::TEMPLATE_ID, ['code' => $randnum]);
        model("Weixin")->insertCommon(
            't_log_sms',
            [
                'mobile'         => $data['mobile'],
                'validate_code'  => $randnum,
                'sms_type'       => 0,
                'result_content' => json_encode($content),
                'ip'             => request()->ip(),
                'openid'         => '',
                'user_type'      => 0,
            ]
        );

        return json(['code' => 200, 'msg' => '发送成功']);
    }

    /**
     * 注册第一步
     *
     * @author   Dylan
     * @datetime 2019-07-31 10:53
     *
     * @param  Request  $request
     * @return Json
     * @throws FailureException
     */
    public function register(Request $request)
    {
        $data = $request->param();

        // 1.参数验证
        $validate = new ConsumerInfoValidate;
        if (!$validate->check($data)) {
            $result = ['msg' => $validate->getError(), 'code' => 100001, 'code' => 422];
            throw new FailureException($result);
        }

        // 2.验证码校验
        /** 检验验证码是否正确 */
        $sms = model("Weixin")->queryCommon(
            't_log_sms',
            ['mobile' => $data['mobile'], 'validate_code' => $data['validate_code']],
            '*'
        );

        if (is_null($sms)) {
            $result = ['msg' => '短信验证码错误', 'code' => 4402, 'code' => 422];
            throw new FailureException($result);
        } else {
            $timestamp = time() - strtotime($sms['create_time']);
            if (($timestamp - 300) > 0) {
                $result = ['msg' => '短信验证码过期，请重新获取', 'code' => 4403, 'code' => 422];
                throw new FailureException($result);
            }
        }

        // 3.插入
        $model = new WxConsumerInfoModel();
        $model->mobile = $data['mobile'];
        $model->real_name = $data['real_name'];
        $model->registration_number = $data['registration_number'];
        $model->reg_time = date("Y-m-d H:i:s");
        $model->register_status = 1;

        $model->save();

        if ($model->id) {
            $result = ['msg' => '注册失败', 'errorC ode' => 1005000, 'code' => 500];
            throw new FailureException($result);
        }

        return json(['msg' => '注册成功', 'code' => 200]);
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
            'subscribe_status'  => $userInfo['subscribe_status'], //是否订阅
            'evaluation_status' => empty($evaluationStatus) ? 0 : 1 //是否测评
        ];

        return json(['msg' => '注册成功', 'code' => 200, 'content' => $data]);
    }

    /**
     * 测评问卷
     *
     * @author   Dylan
     * @datetime 2019-07-31 10:53
     *
     * @param  Request  $request
     * @param  RegisterLogic  $registerLogic
     * @return Json
     * @throws FailureException
     */
    public function evaluation(Request $request, RegisterLogic $registerLogic)
    {
        $data = $request->param();

        $baseInfo = isset($data['baseInfo']) ? $data['baseInfo'] : [];

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        if (empty($baseInfo)) {
            throw new FailureException(['errorCode' => 6001, 'msg' => '请输入测评信息']);
        }

        // 1.参数验证
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            throw new FailureException(['errorCode' => 6001, 'msg' => $validate->getError()]);
        }

        $consumerId = 3;
        $bmi = CalculatUtil::bmi($baseInfo['height'], $baseInfo['pregnancy_weight']);

        // 4.孕妇端归组 低危组、高危组、疾病组（提示）
        $groupLabels = [
            'low_risk_group'  => '低危组',
            'high_risk_group' => '高危组',
            'disease_group'   => '疾病组',
        ];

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

        // 2.插入数据
        /* @var WxConsumerInfoModel $model */
        $model = WxConsumerInfoModel::get($consumerId);
        //        $model->gestational_week = $baseInfo['gestational_week']; // 孕周通过计算获得
        $model->last_menstrual = $baseInfo['last_menstrual'];
        $model->height = $baseInfo['height'];
        $model->pregnancy_weight = $baseInfo['pregnancy_weight'];
        $model->now_weight = $baseInfo['now_weight'];
        $model->group_label = $groupItem;
        $model->save();


        // 3.插入测评答案数据
        $registerLogic->answer($consumerId, $questions);


        // 5.初始化孕期体重表
        $weights = CalculatUtil::curve($bmi);
        $registerLogic->initConsumerPregnancyWeight($consumerId, $weights);

        return json(['msg' => '测评成功', 'errorCode' => 0]);
    }
}
