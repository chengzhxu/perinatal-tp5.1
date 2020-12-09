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


use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\PushService;
use app\common\service\WeightService;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\validate\ConsumerInfoValidate;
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

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );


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
        
        // 7.2问卷中的当前体重当作当天记体重的值
        $weightService->day($consumer, date('Y-m-d'), $consumer->now_weight);

        // 8.推送记体重数据
        $pushService->addWeightTemplate($consumer);

        // 直接推送消息
        if ($pushTitle = $pushService->getEvaluationResultPushTitle(7)) {
            trace('consumer_id='.$consumerId . ', openid=' . $userInfo['openid'] .', push_title=' . $pushTitle);
            subSendCustomMsg($userInfo['openid'], $pushTitle, WxUserInfoModel::USER_TYPE_CONSUMER);
        }

        self::returnMsg(200, [], '测评成功');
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

}

