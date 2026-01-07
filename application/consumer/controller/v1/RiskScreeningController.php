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
use app\consumer\service\ReportCollectService;
use app\consumer\validate\ConsumerInfoValidate;
use app\consumer\repo\WxConsumerInfoRepo;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\QuestionRepo;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\facade\Cache;
use think\Request;

class RiskScreeningController
{

    use Send;
    use Checkout;

    /**
     * 获取高危筛查问题信息
     */
    public function getRiskQuestionList(Request $request)
    {
        $params = $request->param();

        $result = (new EvaluationService())->getRiskQuestionList($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 方法描述 保存高危因素筛查信息
     *
     * @param * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param PushService $pushService
     * @name time
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param PushService $pushService
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function saveRiskScreening(Request $request, EvaluationService $evaluationService, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];
        $birthId    = $userInfo['birthId'];

        $data = $request->param();

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        // 1.获取孕妇基本信息
        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $bmi = CalculatUtil::bmi($userInfo['height'], $userInfo['pregnancy_weight']);
        $age = birthday($userInfo['birth_date']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses, $feature) = $evaluationService->getRiskScreeningIllness($consumer, $questions, $bmi, $age);

        $weiXin = new Weixin();

        // 4.插入测评答案数据
        $answerCount = $weiXin->countCommon('t_risk_screening_answer',
            ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0]);
        if ($answerCount == 0) {
            $evaluationService->answer($consumerId, $questions, 1, $birthId);
        } else {
            $weiXin->updateCommon('t_risk_screening_answer',
                ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0], ['is_delete' => 1]);
            $evaluationService->answer($consumerId, $questions, 1, $birthId);
        }

        // 5.筛查结果
        $risk = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0], 'id');
        if (empty($risk)) {
            $reportId = $weiXin->insertCommon('t_risk_screening_result',
                [
                    'consumer_id'  => $userInfo['id'],
                    'delivery_id'  => $birthId,
                    'group_label'  => $groupItem,
                    'illness_list' => json_encode($illnesses, JSON_UNESCAPED_UNICODE)
                ]
            );
            (new ReportCollectService())->syncReport($userInfo['id'], $reportId, 'risk');
        } else {
            $reportId = $risk['id'];
            $weiXin->updateCommon('t_risk_screening_result',
                [
                    'consumer_id' => $userInfo['id'],
                    'delivery_id' => $birthId,
                    'is_delete'   => 0
                ],
                [
                    'consumer_id'  => $userInfo['id'],
                    'group_label'  => $groupItem,
                    'illness_list' => json_encode($illnesses, JSON_UNESCAPED_UNICODE),
                    'is_audio'     => 0
                ]
            );
            (new ReportCollectService())->syncReport($userInfo['id'], $reportId, 'risk');
        }

        (new SendService())->message($userInfo['id'], 'risk', Constant::PREGNANCY_STATE[1], $feature, $groupItem);

        $redisMsgKey = sprintf(Constant::SCREENING_REPORT_TEMPLATE_MESSAGE, $consumerId);
        $message     = Cache::store('redis')->get($redisMsgKey) ? Cache::store('redis')->get($redisMsgKey) : '请耐心等待，医生将根据具体情况进行下一步指导。';

        //模板消息
        $keyword2 = $groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP ? '高危' : '低危';
        $array    = [
            'keyword1' => date('Y-m-d H:i'),
            'keyword2' => '营养高危 - 【' . $keyword2 . '】',
            'keyword3' => $message,
//            'keyword4' => '待出报告',
//            'remark'   => $message
        ];
        $url      = Constant::SCREENING_HIGH_REPORT_URL;
        BaseUtil::sendInterventionInfo($array, $userInfo['openid'], 1, Constant::SCREENING_REPORT_TEMPLATE, $consumerId, $url);

        if (isset($data['standardList'])) {
            $standard = [];
            foreach ($data['standardList'] as $item => $value) {
                $standard[] = [
                    'consumer_id'   => $userInfo['id'],
                    'delivery_id'   => $birthId,
                    'report_id'     => $reportId,
                    'question_code' => $value['code'],
                    'answer'        => $value['answer'],
                    'value_1'       => isset($value['brand']) ? $value['brand'] : NULL,
                    'value_2'       => isset($value['timeLong']) ? $value['timeLong'] : NULL,
                    'value_3'       => isset($value['dose']) ? $value['dose'] : NULL,
                ];

            }
            $weiXin->updateCommon('t_screening_standard_record',
                ['report_id' => $reportId, 'is_delete' => 0], ['is_delete' => 1]);
            $weiXin->insertAllCommon('t_screening_standard_record', $standard);
        }

        (new ReportAnalyzeService())->cancel($userInfo['id'], $consumer['pregnancy_state'], 'risk', NULL, $birthId);
        (new ReportAnalyzeService())->handle($userInfo['id'], $consumer['pregnancy_state'], 'risk', NULL, $birthId);

        $isEarlyOverWeight = $riskScreeningService->earlyOverWeight($userInfo['last_menstrual'], $userInfo['now_weight'], $userInfo['pregnancy_weight']);
        if ($isEarlyOverWeight == 1) {
            array_push($feature, 'early_over_weight');
        }

        $riskScreeningService->insertRiskIllness($userInfo['id'], $feature, $birthId);

        WxConsumerInfoModel::where(['id' => $userInfo['id']])->update(
            [
                'perfect_time'   => date("Y-m-d H:i:s"),
                'perfect_status' => 1,
            ]
        );

        self::returnMsg(200, ['groupLabel' => $groupItem, 'illnessList' => $illnesses], '测评成功');
    }

    /**
     * 方法描述 查询高危因素筛查信息
     *
     * @param Request $request
     * @param WeightService $weightService
     * @param WeightService $weightService
     * @author   zhd
     * @date 2021-04-03 14:53:30
     */
    public function getRiskScreeningInfo(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];
        $birthId    = $request->get('deliveryId', '');
        if(!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId, $birthId);

        $nowWeight = !is_null($lastWeight) ? $lastWeight->weight : '';

        // 查询患者的科室
        $weiXin = new Weixin();

        // 2.获取答案列表
        $flagArr = [1, 2, 0];
        foreach ($flagArr as $flag) {
            $answers = $riskScreeningService->getAnswerList($consumerId, $flag, $birthId);
            if ($answers) break;
        }

        $bloodSugarModel = new BloodSugarModel();
        $standard        = $bloodSugarModel->selectCommon(
            't_screening_standard_record',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0],
            'question_code code, answer, value_1 brand, value_2 timeLong, value_3 dose'
        );

        $standardList = [];
        if ( !empty($standard)) {
            foreach ($standard as $item => $value) {
                $standardList[$value['code']] = $value;
            }
            unset($standard);
        }

        // 查询报告结果信息
        $res                = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0],
            'group_label groupLabel, illness_list illnessList, is_send isSend');
        $res['illnessList'] = json_decode($res['illnessList'], TRUE);

        $isEarlyOverWeight        = $riskScreeningService->earlyOverWeight($userInfo['last_menstrual'], $nowWeight, $userInfo['pregnancy_weight']);
        $res['isEarlyOverWeight'] = $isEarlyOverWeight;

        $redSign       = $weiXin->queryCommon('t_sign_center', ['consumer_id' => $consumerId, 'sign_type' => 3, 'is_delete' => 0], 'is_sign isSign, id signId');
        $res['isSign'] = !empty($redSign) && $redSign['isSign'] === 0 ? 0 : 1;
        $res['signId'] = !empty($redSign) ? $redSign['signId'] : NULL;

        //妊娠胎数
        $questionCodeArr    = array_column($answers, 'questionCode');
        $birthsQuestionCode = [4101, 4102, 4103];
        if ( !array_intersect($questionCodeArr, $birthsQuestionCode) && $userInfo['births']) {
            $answers[] = [
                'questionCode' => 4100 + $userInfo['births'],
                'answer'       => "1"
            ];
        }

        $data = [
            'questionList' => $answers,
            'standardList' => $standardList,
            'result'       => $res,
        ];

        self::returnMsg(200, $data);
    }

    public function getRiskScreeningResult(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {
        $userInfo = $request->userInfo;

        $weiXin = new Weixin();
        $risk   = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $userInfo['id'], 'delivery_id' => $userInfo['birthId'], 'is_delete' => 0],
            'group_label groupLabel, illness_list illnessList, is_send isSend');

        $result = [
            'groupLabel'     => '',
            'illnessList'    => [],
            'isSend'         => 0,
            'outpatientName' => '',
        ];

        // 查询患者的科室
        $attentionSource = $weiXin->queryCommonOrder('t_attention',
            [
                'attention_user' => $userInfo['id'],
                'user_type'      => 2,
                'source_type'    => 3,
                'is_delete'      => 0
            ], 'attention_source attentionSource', 'id desc');
        if ( !empty($attentionSource)) {
            $outName = $weiXin->selectOutpatientInfo($attentionSource['attentionSource']);
            if ( !empty($outName)) {
                $result['outpatientName'] = $outName['outpatientName'];
            }
        }

        if ( !empty($risk)) {
            $result['groupLabel']  = $risk['groupLabel'];
            $result['illnessList'] = json_decode($risk['illnessList'], TRUE);
            $result['isSend']      = $risk['isSend'];
        }

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($userInfo['id'], $userInfo['birthId']);
        $nowWeight  = !is_null($lastWeight) ? $lastWeight->weight : '';

        $isEarlyOverWeight           = $riskScreeningService->earlyOverWeight($userInfo['last_menstrual'], $nowWeight, $userInfo['pregnancy_weight']);
        $result['isEarlyOverWeight'] = $isEarlyOverWeight;

        self::returnMsg(200, $result);
    }
}