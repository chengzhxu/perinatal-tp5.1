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
use app\consumer\validate\ConsumerInfoValidate;
use app\consumer\logic\RegisterLogic;
use app\consumer\model\WxConsumerInfoModel;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\SendSmsUtil;
use think\Controller;
use think\Request;
use think\response\Json;
use think\Validate;

class AuthController extends Controller
{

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
        $data = $request->request();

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

        return json(['code' => 0, 'msg' => '发送成功']);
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
        $data = $request->request();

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
            $result = ['msg' => '注册失败', 'code' => 1005000, 'code' => 500];
            throw new FailureException($result);
        }

        return json(['msg' => '注册成功', 'code' => 0]);
    }


    /**
     * 注册第二步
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
        $data = $request->only(['baseInfo', 'questions']);

        $baseInfo = isset($data['baseInfo']) ? \GuzzleHttp\json_decode($data['baseInfo'], true) : [];

        $questions = isset($data['questions']) ? \GuzzleHttp\json_decode($data['questions'], true) : [];

        // 1.参数验证
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            $result = ['msg' => $validate->getError(), 'errorCode' => 100001, 'code' => 422];
            throw new FailureException($result);
        }



        $bmi = CalculatUtil::bmi($data['height'], $data['pregnancy_weight']);
        $weights = CalculatUtil::curve($bmi);


        //        $anamnesis = $data['anamnesis'];
        //        $genetic = $data['genetic'];
        //        $pregnancy = $data['pregnancy'];


        // 2.查询第一步注册的用户
        $id = 3;

        /* @var WxConsumerInfoModel $model */
        $model = WxConsumerInfoModel::get($id);

        $registerLogic->initConsumerPregnancyWeight($id, $weights);

        // 3.插入

        $model->gestational_week = $data['gestational_week'];
        $model->last_menstrual = $data['last_menstrual'];
        $model->height = $data['height'];
        $model->pregnancy_weight = $data['pregnancy_weight'];
        $model->now_weight = $data['now_weight'];
        $model->fetus_number = $data['fetus_number'];
        $model->save();


        // 1.微信跳转，获取openid

        // 2.校验参数

        // 3.测评数据处理

        // 4.插入数据

        // 5.初始化孕期体重表

        // 7.孕妇端归组 低危组、高危组、疾病组（提示）


        return json(['msg' => '测评成功', 'code' => 0]);
    }
}
