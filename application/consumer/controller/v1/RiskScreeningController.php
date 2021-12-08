<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/2 14:25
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
use app\common\service\EvaluationService;
use app\common\service\PushService;
use app\common\service\ReportAnalyzeService;
use app\common\service\RiskScreeningService;
use app\common\service\SendService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\consumer\validate\ConsumerInfoValidate;
use app\consumer\repo\WxConsumerInfoRepo;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\QuestionRepo;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class RiskScreeningController
{

    use Send;
    use Checkout;


    /**
     * 方法描述 保存高危因素筛查信息
     *
     * @author   zhd
     * @date ${DATE} ${TIME}
     * @param * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param PushService $pushService
     * @name time
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param PushService $pushService
     */
    public function saveRiskScreening(Request $request, EvaluationService $evaluationService, WeightService $weightService, RiskScreeningService $riskScreeningService)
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

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__)
        );

        // 删除相关表信息
        // $this->deleteEvaluationInfo($consumerId);

        $bmi = CalculatUtil::bmi($baseInfo['height']  / 100, $baseInfo['pregnancyWeight']);
        $bmi = round($bmi, 2);

        $age = birthday($baseInfo['birthDate']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses, $feature) = $evaluationService->getRiskScreeningIllness($consumer, $questions, $bmi, $age);

        // 3.更新数据
        $consumerInfo = [
            'last_menstrual' => $baseInfo['lastMenstrual'],
            'due_date' => dueDate($baseInfo['lastMenstrual']),
            'birth_date' => $baseInfo['birthDate'],
            'height' => $baseInfo['height'],
            'pregnancy_weight' => $baseInfo['pregnancyWeight'],
            'now_weight' => $baseInfo['nowWeight'],
            'born_weight' => $baseInfo['bornWeight'],
            'profession' => $baseInfo['profession'],
            'educational_level' => $baseInfo['educationalLevel'],
            'household_income' => isset($baseInfo['householdIncome']) ? $baseInfo['householdIncome'] : 0,
            'registration_number' => $baseInfo['registrationNumber'],
            'husband_birthday' => $baseInfo['husbandBirthday'],
            'husband_height' => $baseInfo['husbandHeight'],
            'husband_weight' => $baseInfo['husbandWeight'],
            'attending_group' => $baseInfo['attendingGroup']
        ];

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $userInfo['id']], $consumerInfo);

        // 4.插入测评答案数据
        $answerCount = $weiXin->countCommon('t_risk_screening_answer', ['consumer_id' => $userInfo['id'], 'is_delete' => 0]);
        if ($answerCount == 0) {
            $evaluationService->answer($consumerId, $questions, 1);
        } else {
            $weiXin->updateCommon('t_risk_screening_answer', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], ['is_delete' => 1]);
            $evaluationService->answer($consumerId, $questions, 1);
        }


        // 5.筛查结果
        $risk = $weiXin->queryCommon('t_risk_screening_result', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], 'id');
        if (empty($risk)) {
            $reportId = $weiXin->insertCommon('t_risk_screening_result',
                [
                    'consumer_id' => $userInfo['id'],
                    'group_label' => $groupItem,
                    'illness_list' => json_encode($illnesses, JSON_UNESCAPED_UNICODE)
                ]
            );
        } else {
            $reportId = $risk['id'];
            $weiXin->updateCommon('t_risk_screening_result',
                [
                    'consumer_id' => $userInfo['id'],
                    'is_delete' => 0
                ],
                [
                    'consumer_id' => $userInfo['id'],
                    'group_label' => $groupItem,
                    'illness_list' => json_encode($illnesses, JSON_UNESCAPED_UNICODE),
                    'is_audio' => 0
                ]
            );
        }

        if (isset($data['standardList'])) {
            $standard = [];
            foreach ($data['standardList'] as $item => $value) {
                $standard[] = [
                    'consumer_id' => $userInfo['id'],
                    'report_id' => $reportId,
                    'question_code' => $value['code'],
                    'answer' => $value['answer'],
                    'value_1' =>  isset($value['brand']) ? $value['brand'] : NULL,
                    'value_2' => isset($value['timeLong']) ? $value['timeLong'] : NULL,
                    'value_3' => isset($value['dose']) ? $value['dose'] : NULL,
                ];

            }
            $weiXin->insertAllCommon('t_screening_standard_record', $standard);
        }

        // 7 重置体重数据
        // 7.1.初始化孕期体重表
        // 7.2重置孕妇体重数据
        $localPregnancyWeight = $consumer->pregnancy_weight;
        $localHeight = $consumer->height;
        $localLastMenstrual = $consumer->last_menstrual;
        if ($localPregnancyWeight != $baseInfo['pregnancyWeight']
            || intval($localHeight * 100) !== intval($baseInfo['height'] * 100)) {
            $weightService->resetCurve($consumer, $bmi, true);
        }

        // 7.3.生理周期导致孕周变化
        if ($localLastMenstrual !== $baseInfo['lastMenstrual']
            || intval($localPregnancyWeight * 100) !== intval($baseInfo['pregnancyWeight'] * 100)) {
            $weightService->resetWeight($consumer);
        }

        // 7.2问卷中的当前体重当作当天记体重的值
        $consumer->last_menstrual = $baseInfo['lastMenstrual'];
        $consumer->pregnancy_weight = $baseInfo['pregnancyWeight'];

        $weightService->day($consumer, date('Y-m-d'), $baseInfo['nowWeight']);

        (new ReportAnalyzeService())->cancel($userInfo['id'], $consumer['pregnancy_state'], 'risk');
        (new ReportAnalyzeService())->handle($userInfo['id'], $consumer['pregnancy_state'], 'risk');

        $isEarlyOverWeight = $riskScreeningService->earlyOverWeight($baseInfo['lastMenstrual'], $baseInfo['nowWeight'], $baseInfo['pregnancyWeight']);
        if ($isEarlyOverWeight == 1) {
            array_push($feature, 'early_over_weight');
        }
        (new SendService())->message($userInfo['id'], 'risk', Constant::PREGNANCY_STATE[1], $feature, $groupItem);
        $riskScreeningService->insertRiskIllness($userInfo['id'], $feature);

        $weiXin->updateCommon('t_wx_consumer_info',
            [
                'id' => $userInfo['id'],
                'is_delete'   => 0
            ],
            [
                'perfect_time'    => date("Y-m-d H:i:s"),
                'perfect_status'  => 1,
            ]
        );

        if ($consumer['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
            $iscompletion = $weiXin->queryCommon('t_consumer_pregnancy_weight',
                ['consumer_id' => $userInfo['id']],'id');

            $isUpdate     = !empty($iscompletion) ? TRUE : FALSE;
            $consumer     = new WxConsumerInfoModel();
            $consumer->id = $userInfo['id'];

            $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancy_weight']), 2);

            $weightService = new WeightService();
            $weightService->resetCurve($consumer, $bmi,$isUpdate);
        }

        self::returnMsg(200, ['groupLabel' => $groupItem, 'illnessList' => $illnesses], '测评成功');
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
    public function getRiskScreeningInfo(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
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
        $baseInfo['bornWeight'] = $userInfo['born_weight'];
        $baseInfo['householdIncome'] = floatval($userInfo['household_income']);
        $baseInfo['birthDate'] = $userInfo['birth_date'];
        $baseInfo['lastMenstrual'] = $userInfo['last_menstrual'];
        $baseInfo['profession'] = $userInfo['profession'];
        $baseInfo['educationalLevel'] = $userInfo['educational_level'];

        $baseInfo['age'] = empty($userInfo['birth_date']) ? '' : birthday($userInfo['birth_date']);
        $baseInfo['gestationalWeek'] = empty($userInfo['last_menstrual']) ? '' : gestationalWeek($userInfo['last_menstrual']);

        $bmi = '';
        if ( !empty($userInfo['height']) && !empty($userInfo['pregnancy_weight'])) {
            $bmi = CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancy_weight']);
        }

        $baseInfo['bmi'] = round($bmi, 2);
        $baseInfo['registrationNumber'] = $userInfo['registration_number'];
        $baseInfo['husbandBirthday'] = $userInfo['husband_birthday'];
        $baseInfo['husbandHeight'] = $userInfo['husband_height'];
        $baseInfo['husbandWeight'] = $userInfo['husband_weight'];
        $baseInfo['attendingGroup'] = $userInfo['attending_group'];
        $baseInfo['realName'] = $userInfo['real_name'];

        // 查询患者的科室
        $weiXin = new Weixin();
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

        // 2.获取答案列表
        $answers = $riskScreeningService->getAnswerList($userInfo['id'], 1);

        $bloodSugarModel = new BloodSugarModel();
        $standard = $bloodSugarModel->selectCommon('t_screening_standard_record', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], 'question_code code, answer, value_1 brand, value_2 timeLong, value_3 dose');
        $standardList = [];
        if (!empty($standard)) {
            foreach ($standard as $item => $value) {
                $standardList[$value['code']] = $value;
            }
            unset($standard);
        }

        // 查询报告结果信息
        $res = $weiXin->queryCommon('t_risk_screening_result', ['consumer_id' => $consumerId, 'is_delete' => 0], 'group_label groupLabel, illness_list illnessList, is_send isSend');
        $res['illnessList'] = json_decode($res['illnessList'], TRUE);

        $isEarlyOverWeight = $riskScreeningService->earlyOverWeight($baseInfo['lastMenstrual'], $nowWeight, $baseInfo['pregnancyWeight']);
        $res['isEarlyOverWeight'] = $isEarlyOverWeight;

        $redSign = $weiXin->queryCommon('t_sign_center', ['consumer_id' => $consumerId, 'sign_type' => 3, 'is_delete' => 0], 'is_sign isSign, id signId');
        $res['isSign'] = !empty($redSign) && $redSign['isSign'] === 0 ? 0 : 1;
        $res['signId'] = !empty($redSign) ? $redSign['signId'] : null;

        $data = [
            'baseInfo' => $baseInfo,
            'questionList' => $answers,
            'standardList' => $standardList,
            'result' => $res,
        ];

        self::returnMsg(200, $data);
    }

    public function getRiskScreeningResult(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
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

        $weiXin = new Weixin();
        $risk = $weiXin->queryCommon('t_risk_screening_result', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], 'group_label groupLabel, illness_list illnessList, is_send isSend');

        $result = [
            'groupLabel' => '',
            'illnessList' => [],
            'isSend' => 0,
            'outpatientName' => '',
        ];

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
                $result['outpatientName'] = $outName['outpatientName'];
            }
        }

        if (!empty($risk)) {
            $result['groupLabel'] = $risk['groupLabel'];
            $result['illnessList'] = json_decode($risk['illnessList'], true);
            $result['isSend'] = $risk['isSend'];
        }

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($userInfo['id']);
        $nowWeight = !is_null($lastWeight) ? $lastWeight->weight : '';

        $isEarlyOverWeight = $riskScreeningService->earlyOverWeight($userInfo['last_menstrual'], $nowWeight, $userInfo['pregnancy_weight']);
        $result['isEarlyOverWeight'] = $isEarlyOverWeight;

        self::returnMsg(200, $result);
    }
}