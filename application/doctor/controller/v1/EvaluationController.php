<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/24 17:05
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\controller\v1;

use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\service\PushService;
use app\common\service\WeightService;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\WxConsumerInfoRepo;
use app\doctor\service\EvaluationService;
use app\doctor\validate\ConsumerInfoValidate;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Send;
use think\exception\DbException;
use think\Request;

/**
 * Class EvaluationController
 *
 * @datetime    2019/7/24 17:05
 * @description : 测评记录
 * @package     app\v1\controller
 */
class EvaluationController extends UserInfoController
{

    use Send;

    /**
     * 查看孕妇的测评问卷
     *
     * @author   Dylan
     * @datetime 2019-08-14 14:46
     *
     * @param $consumerId
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function index($consumerId)
    {

        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }


        $baseInfo = CommonUtil::camelCase($consumer->toArray());

        $baseInfo['height'] = floatval($baseInfo['height']);
        $baseInfo['pregnancyWeight'] = floatval($baseInfo['pregnancyWeight']);
        $baseInfo['nowWeight'] = floatval($baseInfo['nowWeight']);
        $baseInfo['bornWeight'] = floatval($baseInfo['bornWeight']);

        $baseInfo['age'] = birthday($consumer->birth_date);
        $baseInfo['gestationalWeek'] = gestationalWeek($consumer->last_menstrual);
        $baseInfo['bmi'] = (int)CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);

        // 2.获取答案列表
        $questions = AnswerRepo::getConsumerAnswers($consumerId);

        $data = [
            'baseInfo' => $baseInfo,
            'questionList' => $questions
        ];

        self::returnMsg(200, $data);
    }


    /**
     * 修改孕妇的测评问卷
     *
     * @author   Dylan
     * @datetime 2019-08-14 15:37
     *
     * @param  Request  $request
     * @param  EvaluationService  $evaluationService
     * @param  WeightService  $weightService
     * @param  PushService  $pushService
     * @param $consumerId
     * @throws DbException
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\PDOException
     */
    public function form(Request $request, EvaluationService $evaluationService, WeightService $weightService, PushService $pushService, $consumerId)
    {
        $params = $request->param();

        $baseInfo = $params['baseInfo'];
        $questions = $params['questionList'];

        // 1.参数校验
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        // 获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        $oldConsumer = clone $consumer;

        $bmi = CalculatUtil::bmi($baseInfo['height'] / 100, $baseInfo['pregnancyWeight']);

        $age = birthday($baseInfo['birthDate']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses) = $evaluationService->init(WxUserInfoModel::USER_TYPE_DOCTOR)->getGroupLabel($consumer, $questions, $bmi, $age);
        // 更新疾病标签
        $evaluationService->doIllness($consumer, $illnesses);


        // 3. 更新孕妇端数据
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
        $consumer->save();


        // 4.更新答案\更新答案日志
        $evaluationService->updateAnswers($consumer, $this->userInfo['id'], $questions);
        // 记录测评结果
        list($txt, $keyword)  = $evaluationService->getSuggestion($consumer);
        $evaluationService->addResult($consumer, $txt, $keyword);

        // 5.重置孕妇体重数据
        if ($oldConsumer->pregnancy_weight != $consumer->pregnancy_weight
            || $oldConsumer->height != $consumer->height) {

            $weightService->resetCurve($consumer, $bmi, true);
        }

        // 6.生理周期修改
        if ($oldConsumer->last_menstrual != $consumer->last_menstrual) {
            $weightService->resetWeight($consumer);
        }

        // 6.推送数据
        $pushService->addWeight($consumer);

        self::returnMsg(200);
    }

    /**
     * 方法描述 检查分组
     * -- 高危险组
     * 肥胖        bmi > 28
     * 多囊卵巢综合症    19
     * 前次GDM史         31
     * 高脂血症          13
     * 高血压            12
     * 多胎              39
     * 妊娠 糖尿病       31
     * -- 疾病组
     * 糖尿病            11   如果含有11 疾病组

     *  [19, 31,13,12,39]
     *  [11] 疾病组
     * @author   rule
     * @datetime 2019/8/6 11:48
     *
     */
    private function checkGroup() {

    }

    /**
     * 方法描述 : 妈妈体重曲线
     *
     * @author   rule
     * @datetime 2019/8/2 17:19
     * @param $consumerId  : 妈妈id
     * @param  WeightService  $weightService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function weightCurve(WeightService $weightService, $consumerId)
    {
        $map = [];

        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $curves = $weightService->getCurves($consumerId);

        $curveWeight = $weightService->lastCurveWight($consumerId);
        $bmi = (int)CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);

        $msg = $weightService->dealWeightCurve(
            $bmi,
            $curveWeight['gestationAge'],
            $curveWeight['weightChange']
        );

        $map['message'] = join(";", $msg);
        $map['weightCurve'] = $curves;

        self::returnMsg(200, $map);
    }

}