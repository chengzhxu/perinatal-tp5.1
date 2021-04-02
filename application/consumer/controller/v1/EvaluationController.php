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


use app\common\model\ConsumerWeightModel;
use app\common\model\LogGroupModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\LogGroupRepo;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\PushService;
use app\common\service\WeightService;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\validate\ConsumerInfoValidate;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\QuestionRepo;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Controller;
use think\facade\Debug;
use think\Request;
use app\consumer\model\EvaluationModel;

class EvaluationController extends Controller
{

    use Send;
    use Checkout;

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
    public function index(Request $request, EvaluationService $evaluationService, WeightService $weightService, PushService $pushService)
    {
        Debug::remark('begin');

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
        if (empty($consumer) || $consumer->is_evaluation == 1) {
            self::returnMsg(6131);
        }

        $oldConsumer = clone $consumer;

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        // 删除相关表信息
        $this->deleteEvaluationInfo($consumerId);

        $bmi = CalculatUtil::bmi($baseInfo['height']  / 100, $baseInfo['pregnancyWeight']);
        $bmi = round($bmi, 2);

        $age = birthday($baseInfo['birthDate']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses) = $evaluationService->getGroupLabel($consumer, $questions, $bmi, $age);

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
        $consumer->household_income = $baseInfo['householdIncome'];
        $consumer->registration_number = $baseInfo['registrationNumber'];
        $consumer->is_audit = 0;

        $consumer->save();

        // 判断是否发生ogtt模板消息
        (new EventService())->sendEvent('check_ogtt',
            ['consumerId' => $consumerId, 'isSendOgtt' => $consumer['is_send_ogtt'], 'lastMenstrual' => $baseInfo['lastMenstrual']]);

        // 4.插入测评答案数据
        $evaluationService->answer($consumerId, $questions);

        // 5.更新疾病标签
        $evaluationService->doIllness($consumer, $illnesses);

        // 6.记录测评结果
        list($txt, $keyword)  = $evaluationService->getSuggestion($consumer);
        $evaluationService->addResult($consumer, $txt, $keyword);

        // 7 重置体重数据
        // 7.1.初始化孕期体重表
        $weightService->resetCurve($consumer, $bmi, true);

        if ($oldConsumer->last_menstrual !== $consumer->last_menstrual
            || intval($oldConsumer->pregnancy_weight * 100) !== intval($consumer->pregnancy_weight * 100)) {
            $weightService->resetWeight($consumer);
        }
        
        // 7.2问卷中的当前体重当作当天记体重的值
        $weightService->day($consumer, date('Y-m-d'), $consumer->now_weight);

        // 8.推送记体重数据
        $pushService->addWeightTemplate($consumer);

        (new EventService())->sendEvent('send_custom_message', ['consumerId' => $userInfo['id'], 'openId' => $userInfo['openid'], 'event' => 'gdm']);

        self::returnMsg(200, [], '测评成功');
    }

    public function getEvaluationInfo(Request $request, EvaluationService $evaluationService, WeightService $weightService)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId);
        if (!is_null($lastWeight)) {
            $nowWeight = $lastWeight->weight;
        } else {
            $nowWeight = floatval($userInfo['now_weight']);
        }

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
        // 2.获取答案列表
        $answers = AnswerRepo::getConsumerAnswers($consumerId, ['question_code' => 'questionCode', 'answer']);

        $questionCodes = QuestionRepo::getQuestionCodes();

        $answers = array_filter($answers, function ($item) use($questionCodes){
            return in_array($item['questionCode'], $questionCodes);
        });
        $answers = array_values($answers);

        $data = [
            'baseInfo' => $baseInfo,
            'questionList' => $answers,
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 测评结果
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
    public function indexResult(Request $request, EvaluationService $evaluationService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $txt = '';
        $keyword = [];
        $evaluationResult  = $evaluationService->getResult($consumer);
        if (!empty($evaluationResult)) {
            $txt = $evaluationResult->evaluation_txt;
            $keyword = $evaluationResult->evaluation_keyword;
        }

        $data['evaluation'] = [
            'txt' => $txt,
            'keyword' => $keyword,
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 查询测评拒绝缘由
     *
     * @author   zhd
     * @date     2020-1-14 13:37:30
     * @param $request
     * @name time
     */
    public function queryRejectedReason(Request $request)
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

        $evaluationModel = new EvaluationModel();
        $rejectedReason = $evaluationModel->queryRejectedReason($userInfo);

        self::returnMsg(200, $rejectedReason);
    }

    /**
     * 方法描述 删除用户相关的测评信息
     *
     * @author   zhd
     * @date     2020-1-13 16:29:30
     * @param
     * @name time
     */
    private function deleteEvaluationInfo($consumerId)
    {
        $weiXin = new Weixin();
        $count = $weiXin->countCommon('t_answer', ['consumer_id' => $consumerId, 'is_delete' => 0]);
        if ($count > 0) {
            // 删除 t_answer 问卷答案表数据
            $weiXin->updateCommon('t_answer', ['consumer_id' => $consumerId, 'is_delete' => 0], ['is_delete' => 1]);

            // 删除 t_consumer_illness 测评问卷结论表
            $weiXin->updateCommon(
                't_consumer_illness',
                ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0],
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

