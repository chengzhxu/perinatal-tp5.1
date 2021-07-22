<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/11 10:44
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\ConsumerWeightModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\EvaluationService;
use app\common\service\PermissionsService;
use app\common\service\ReportAnalyzeService;
use app\common\service\RiskScreeningService;
use app\common\service\SendService;
use app\common\service\WeightService;
use app\consumer\validate\ConsumerInfoValidate;
use app\consumer\validate\PregnancyValidate;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class PregnancyController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 保存孕前测评信息
     *
     * @author   zhd
     * @date 2021-05-11 15:56:30
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @name time
     * @param Request $request
     */
    public function savePregnancyScreening(Request $request, EvaluationService $evaluationService, WeightService $weightService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $data = $request->param();

        $baseInfo = isset($data['baseInfo']) ? $data['baseInfo'] : [];

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        if (empty($baseInfo)) {
            self::returnMsg(6130, [], '请输入测评信息');
        }

        // 1.获取孕妇基本信息
        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__)
        );

        // 3.更新数据
        $consumerInfo = [
            'birth_date' => $baseInfo['birthDate'],
            'height' => $baseInfo['height'],
            'now_weight' => $baseInfo['nowWeight'],
            'born_weight' => $baseInfo['bornWeight'],
            'profession' => $baseInfo['profession'],
            'educational_level' => $baseInfo['educationalLevel'],
            'registration_number' => $baseInfo['registrationNumber'],
            'husband_birthday' => $baseInfo['husbandBirthday'],
            'husband_height' => $baseInfo['husbandHeight'],
            'husband_weight' => $baseInfo['husbandWeight'],
            'attending_group' => $baseInfo['attendingGroup'],
            'pregnancy_evaluation' => 1
        ];

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $userInfo['id']], $consumerInfo);

        // 插入测评答案数据
        $answerCount = $weiXin->countCommon('t_pregnancy_screening_result', ['consumer_id' => $userInfo['id'], 'is_delete' => 0]);
        if ($answerCount == 0) {
            $evaluationService->answer($consumerId, $questions, 2);
        } else {
            $weiXin->updateCommon('t_pregnancy_screening_result', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], ['is_delete' => 1]);
            $evaluationService->answer($consumerId, $questions, 2);
        }

        // 问卷中的当前体重当作当天记体重的值
        $weightService->day($consumer, date('Y-m-d'), $baseInfo['nowWeight']);

        (new ReportAnalyzeService())->handle($userInfo['id'], $consumer['pregnancy_state'], 'gdm');

        // 发送自定义的消息
        (new SendService())->message($userInfo['id'], 'gdm', Constant::PREGNANCY_STATE[0], []);

        self::returnMsg(200, [], '测评成功');
    }

    /**
     * 方法描述 获取孕期选择
     *
     * @author   zhd
     * @date 2021-05-11 16:52:30
     * @name time
     * @param Request $request
     */
    public function getPregnancyChooseList(Request $request)
    {

        $userInfo = $request->userInfo;
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__)
        );

        $interventionModel = new InterventionModel();
        $results = $interventionModel->queryDataDict('pregnant_state');
        if (empty($results)) {
            self::returnMsg();
        }

        $result = [];
        $permissions = (new PermissionsService())->getUserPermissions(['consumerInfo.id' => $userInfo['id']]);
        foreach ($results as $item => $value) {
            if ($permissions[$value['item_key']] == 1) {
                array_push($result, $value);
            }
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 更新孕期
     *
     * @author   zhd
     * @date 2021-05-11 16:22:30
     * @name time
     * @param Request $request
     */
    public function updatePregnancy(Request $request)
    {

        $userInfo = $request->userInfo;
        $param = $request->post();

        $validate = new PregnancyValidate();
        if (!$validate->scene('updatePregnancy')->check($param)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $userInfo['id']],
            [
                'pregnancy_state' => $param['pregnancyState'],
                'last_menstrual' => $param['lastMenstrual'],
                'pregnancy_weight' => $param['pregnancyWeight'],
                'births' => $param['births']
            ]);

        // 重置曲线
        $bmi = round(CalculatUtil::bmi($userInfo['height']  / 100, $param['pregnancyWeight']), 2);
        $weightService = new WeightService();
        $consumer = new WxConsumerInfoModel();
        $consumer->id = $userInfo['id'];

        $count = $weiXin->countCommon('t_consumer_pregnancy_weight', ['consumer_id' => $userInfo['id'], 'is_delete' => 0, 'op_status' => 0]);

        if ($count == 0) {
            $weightService->resetCurve($consumer, $bmi);
        } else {
            $weightService->resetCurve($consumer, $bmi, true);
        }

        // 重置每周体重
        $consumer->last_menstrual = $param['lastMenstrual'];
        $consumer->pregnancy_weight = $param['pregnancyWeight'];

        $weightService->resetWeight($consumer);

        self::returnMsg();
    }

    /**
     * 方法描述 查询高危因素筛查信息
     *
     * @author   zhd
     * @date 2021-04-03 14:53:30
     * @param Request $request
     * @param WeightService $weightService
     * @param WeightService $weightService
     */
    public function getPregnancyScreeningInfo(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__)
        );

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId);

        $nowWeight = !is_null($lastWeight) ? $lastWeight->weight : '';

        $baseInfo['height'] = floatval($userInfo['height']);
        $baseInfo['pregnancyWeight'] = floatval($userInfo['pregnancy_weight']);
        $baseInfo['nowWeight'] = $nowWeight;
        $baseInfo['bornWeight'] = floatval($userInfo['born_weight']);
        $baseInfo['householdIncome'] = floatval($userInfo['household_income']);
        $baseInfo['birthDate'] = $userInfo['birth_date'];
        $baseInfo['lastMenstrual'] = $userInfo['last_menstrual'];
        $baseInfo['profession'] = $userInfo['profession'];
        $baseInfo['educationalLevel'] = $userInfo['educational_level'];

        $baseInfo['age'] = birthday($userInfo['birth_date']);
        $baseInfo['gestationalWeek'] = gestationalWeek($userInfo['last_menstrual']);
        $bmi = CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancy_weight']);
        $baseInfo['bmi'] = round($bmi, 2);
        $baseInfo['registrationNumber'] = $userInfo['registration_number'];
        $baseInfo['husbandBirthday'] = $userInfo['husband_birthday'];
        $baseInfo['husbandHeight'] = $userInfo['husband_height'];
        $baseInfo['husbandWeight'] = $userInfo['husband_weight'];
        $baseInfo['attendingGroup'] = $userInfo['attending_group'];
        $baseInfo['realName'] = $userInfo['real_name'];

        // 2.获取答案列表
        $answers = $riskScreeningService->getAnswerList($userInfo['id'], 2);

        $data = [
            'baseInfo' => $baseInfo,
            'questionList' => $answers,
        ];

        self::returnMsg(200, $data);
    }
}