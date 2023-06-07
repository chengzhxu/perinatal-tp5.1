<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 10:48
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;

use app\common\model\LogHandleModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\PushService;
use app\common\service\ReportAnalyzeService;
use app\common\service\RiskScreeningService;
use app\common\service\SendService;
use app\common\service\WeightService;
use app\consumer\repo\WxConsumerInfoRepo;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\Send;
use think\Controller;
use think\facade\Cache;
use think\Request;
use app\consumer\model\EvaluationModel;

class EvaluationController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 测评问卷
     *
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param PushService $pushService
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-07-31 10:53
     *
     */
    public function index(Request $request, EvaluationService $evaluationService, WeightService $weightService, PushService $pushService)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $data      = $request->param();
        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        // 1.获取孕妇基本信息
        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || $consumer->is_evaluation == 1) {
            self::returnMsg(6131);
        }

        //记录用时
        if ( !empty($data['beginTime'])) {
            $endTime = !empty($data['endTime']) ? $data['endTime'] : date('Y-m-d H:i:s');
            LogHandleModel::evaluationTime('gdm', $data['beginTime'], $consumerId, $endTime, $userInfo['birthId'], 1);
        }

        // 删除相关表信息
        $this->deleteEvaluationInfo($consumerId, $userInfo['birthId']);

        $bmi = CalculatUtil::bmi($consumer->height, $consumer->pregnancy_weight);
        $bmi = round($bmi, 2);

        $age = birthday($consumer->birth_date);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses, $feature, $births) = $evaluationService->getGroupLabel($consumer, $questions, $bmi, $age);

        //更新胎次组别
        $deliverySet = ['group_label' => $groupItem];
        if ($births) {
            $consumer->births      = $births;
            $deliverySet['births'] = $births;
        }

        // 3.更新数据
        $consumer->group_label   = $groupItem;
        $consumer->is_evaluation = 1;
        $consumer->is_audit      = 0;
        $consumer->save();

        (new Weixin())->updateCommon('t_delivery_result', ['id' => $userInfo['birthId']], $deliverySet);

        // 判断是否发生ogtt模板消息
        (new EventService())->sendEvent('check_ogtt',
            ['consumerId'    => $consumerId, 'isSendOgtt' => $consumer->is_send_ogtt,
             'lastMenstrual' => $consumer->last_menstrual
            ], $userInfo['birthId']
        );

        // 4.插入测评答案数据
        $evaluationService->answer($consumerId, $questions, 0, $userInfo['birthId']);

        // 5.更新疾病标签
        $evaluationService->doIllness($consumer, $illnesses, $userInfo['birthId']);

        // 6.记录测评结果
        list($txt, $keyword) = $evaluationService->getSuggestion($consumer);
        $evaluationService->addResult($consumer, $txt, $keyword);

        // 8.推送记体重数据
        $pushService->addWeightTemplate($consumer);

        /** 发送自定义消息 */
        // TODO
        (new SendService())->message($consumerId, 'gdm', Constant::PREGNANCY_STATE[1], $feature, $groupItem);

        // 发送模板消息
        $colorArr = [];
        $keyword2 = $groupItem ? WxConsumerInfoModel::GROUP_LABELS[$groupItem] : '低危组';
        switch ($groupItem) {
            case WxConsumerInfoModel::HIGH_RISK_GROUP:      //高危 - 红色
                $keyword2             = '妊娠期糖尿病高危人群';
                $colorArr['keyword2'] = '#d71345';
                break;
            case WxConsumerInfoModel::LOW_RISK_GROUP:      //低危 - 绿色
                $keyword2             = '妊娠期糖尿病低危人群';
                $colorArr['keyword2'] = '#45b97c';
                break;
            case WxConsumerInfoModel::DISEASE_GROUP:      //疾病组 - 黄色
                $keyword2             = '妊娠期糖尿病疾病组';
                $colorArr['keyword2'] = '#ffd400';
                break;
            case WxConsumerInfoModel::OTHER_DISEASE_GROUP:      //疾病组 - 黄色
                $keyword2 = '其他疾病组';
                break;
        }
        $redisMsgKey = sprintf(Constant::SCREENING_REPORT_TEMPLATE_MESSAGE, $consumerId);
        $message     = Cache::store('redis')->get($redisMsgKey) ? Cache::store('redis')->get($redisMsgKey) : '请耐心等待，医生将根据具体情况进行下一步指导。';
        $array       = [
            'keyword1' => date('Y-m-d H:i'),
            'keyword2' => 'GDM - 【' . $keyword2 . '】',
            'keyword3' => $message,
//            'keyword4' => '待出报告',
//            'remark'   => $message
        ];
        $url         = Constant::CONSUMER_MY_REPORT_URL;
        BaseUtil::sendInterventionInfo($array, $userInfo['openid'], 1, Constant::SCREENING_REPORT_TEMPLATE, $consumerId, $url, $colorArr);
        Cache::store('redis')->rm($redisMsgKey);

        (new ReportAnalyzeService())->handle($consumerId, $consumer->pregnancy_state, 'gdm');

        self::returnMsg(200, [], '测评成功');
    }

    /**
     * 查询GDM测评信息
     */
    public function getEvaluationInfo(Request $request, RiskScreeningService $riskScreeningService)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];
        $birthId    = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        // 2.获取答案列表
        $flagArr = [0, 1, 2];
        foreach ($flagArr as $flag) {
            $answers = $riskScreeningService->getAnswerList($consumerId, $flag, $birthId);
            if ($answers) break;
        }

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
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 测评结果
     *
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-16 19:42
     *
     */
    public function indexResult(Request $request, EvaluationService $evaluationService)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        $txt              = '';
        $keyword          = [];
        $evaluationResult = $evaluationService->getResult($consumer);
        if ( !empty($evaluationResult)) {
            $txt     = $evaluationResult->evaluation_txt;
            $keyword = $evaluationResult->evaluation_keyword;
        }

        $data['evaluation'] = [
            'txt'     => $txt,
            'keyword' => $keyword,
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 查询测评拒绝缘由
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date     2020-1-14 13:37:30
     */
    public function queryRejectedReason(Request $request)
    {

        $userInfo = $request->userInfo;

        $evaluationModel = new EvaluationModel();
        $rejectedReason  = $evaluationModel->queryRejectedReason($userInfo, 1);

        self::returnMsg(200, $rejectedReason);
    }

    /**
     * 方法描述 删除用户相关的测评信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-1-13 16:29:30
     */
    private function deleteEvaluationInfo($consumerId, $birthId)
    {
        $weiXin = new Weixin();
        $count  = $weiXin->countCommon('t_answer', ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0]);
        if ($count > 0) {
            // 删除 t_answer 问卷答案表数据
            $weiXin->updateCommon('t_answer', ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], ['is_delete' => 1]);

            // 删除 t_consumer_illness 测评问卷结论表
            $weiXin->updateCommon(
                't_consumer_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                ['op_status' => 1]
            );

            // 删除 t_consumer_pregnancy_weight 删除孕周为空
            // update 需求改动 体重曲线生成规则前置 驳回问卷时不再删除体重曲线 2021-01-20
            /*$weiXin->updateCommon(
                't_consumer_pregnancy_weight',
                ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0],
                ['op_status' => 1, 'is_delete' => 1]
            );*/
        }

    }
}