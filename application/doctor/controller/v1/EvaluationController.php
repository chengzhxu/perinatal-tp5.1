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

use app\common\model\ConsumerWeightModel;
use app\common\model\LogGroupModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\LogGroupRepo;
use app\common\service\DoctorOperationService;
use app\common\service\EventService;
use app\common\service\PushService;
use app\common\service\RiskScreeningService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\EvaluationModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\VisitModel;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\QuestionRepo;
use app\doctor\repo\WxConsumerInfoRepo;
use app\doctor\service\EvaluationService;
use app\doctor\validate\ConsumerInfoValidate;
use app\doctor\validate\DoctorInfoValidate;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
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
    use Checkout;

    /**
     * 查看孕妇的测评问卷
     *
     * @author   Dylan
     * @datetime 2019-08-14 14:46
     *
     * @param  Request  $request
     * @param  EvaluationService  $evaluationService
     * @param  WeightService  $weightService
     * @param $consumerId
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function index(Request $request, EvaluationService $evaluationService, WeightService $weightService, $consumerId, RiskScreeningService $riskScreeningService)
    {

        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer)) {
            self::returnMsg(5601);
        }

        if ($consumer->is_evaluation == 0 && $consumer->is_audit == 0) {
            self::returnMsg(5602);
        }

        $userInfo = $this->userInfo;

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark($request->moduleControllerAction)
        );


        $baseInfo = CommonUtil::camelCase($consumer->toArray());
        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId);
        if (!is_null($lastWeight)) {
            $nowWeight = $lastWeight->weight;
        } else {
            $nowWeight = floatval($baseInfo['nowWeight']);
        }

        $baseInfo['height'] = floatval($baseInfo['height']);
        $baseInfo['pregnancyWeight'] = floatval($baseInfo['pregnancyWeight']);
        $baseInfo['nowWeight'] = $nowWeight;
        $baseInfo['bornWeight'] = floatval($baseInfo['bornWeight']);
        $baseInfo['householdIncome'] = floatval($baseInfo['householdIncome']);

        $baseInfo['age'] = birthday($consumer->birth_date);
        $baseInfo['gestationalWeek'] = gestationalWeek($consumer->last_menstrual);
        $bmi = CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);
        $baseInfo['bmi'] = round($bmi, 2);

        $bmiRange = getBmiRangeValue($bmi);
        $baseInfo['bmiRange'] = $bmiRange;
        $baseInfo['registrationNumber'] = $consumer->registration_number;
        // 2.获取答案列表
        $answers = $riskScreeningService->getAnswerList($consumerId);

        $groupLabel = WxConsumerInfoModel::GROUP_LABELS[$consumer->group_label];

        /* @var LogGroupModel $logGroup */
        $logGroup = LogGroupRepo::getLogGroup($consumerId);
        if (empty($logGroup)) {
            $isGroupChange = 0;
        } else {
            $isGroupChange = $logGroup->is_group_change ? 1 : 0;
        }

        $illnessLabelString = '';
        if ($isGroupChange) {
            if ($logGroup->group_label === WxConsumerInfoModel::DISEASE_GROUP
             || ($logGroup->group_label === WxConsumerInfoModel::HIGH_RISK_GROUP && $logGroup->original_group_label !==  WxConsumerInfoModel::DISEASE_GROUP)) {
                $illnessLabelString = '手动转组';
            }
        }

        empty($illnessLabelString) && $illnessLabelString = $evaluationService->getIllnessLabelString($consumer);

        $data = [
            'baseInfo' => $baseInfo,
            'group_label_key' => $consumer->group_label,
            'group_label' => $groupLabel,
            'illness_labels_string' => $illnessLabelString,
            'questionList' => $answers,
            'isAudit' => $consumer['is_audit'],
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

        $userInfo = $this->userInfo;

//        /** 校验签名 */
//        self::checkSign(
//            $userInfo['unionid'],
//            $userInfo['openid'],
//            __METHOD__,
//            WxUserInfoModel::USER_TYPE_DOCTOR,
//            RemarkUtil::remark($request->moduleControllerAction)
//        );

        $oldConsumer = clone $consumer;

        $bmi = CalculatUtil::bmi($baseInfo['height'] / 100, $baseInfo['pregnancyWeight']);
        $bmi = round($bmi, 2);

        $age = birthday($baseInfo['birthDate']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses) = $evaluationService->getGroupLabel($consumer, $questions, $bmi, $age);

        // 3. 更新孕妇端基本数据
        $consumer->last_menstrual = $baseInfo['lastMenstrual'];
        $consumer->due_date = dueDate($baseInfo['lastMenstrual']);
        $consumer->birth_date = $baseInfo['birthDate'];
        $consumer->height = $baseInfo['height'];
        $consumer->pregnancy_weight = $baseInfo['pregnancyWeight'];
        $consumer->born_weight = $baseInfo['bornWeight'];
        $consumer->group_label = $groupItem;
        $consumer->profession = $baseInfo['profession'];
        $consumer->educational_level = $baseInfo['educationalLevel'];
        $consumer->household_income = $baseInfo['householdIncome'];
        $consumer->registration_number = $baseInfo['registrationNumber'];

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId],
            [
                'last_menstrual' => $baseInfo['lastMenstrual'],
                'due_date' => dueDate($baseInfo['lastMenstrual']),
                'birth_date' => $baseInfo['birthDate'],
                'height' => $baseInfo['height'],
                'pregnancy_weight' => $baseInfo['pregnancyWeight'],
                'born_weight' => $baseInfo['bornWeight'],
                'group_label' => $groupItem,
                'profession' => $baseInfo['profession'],
                'educational_level' => $baseInfo['educationalLevel'],
                'household_income' => $baseInfo['householdIncome'],
                'registration_number' => $baseInfo['registrationNumber']
            ]);

        // 判断是否发生ogtt模板消息
        (new EventService())->sendEvent('check_ogtt',
            ['consumerId' => $consumerId, 'isSendOgtt' => $consumer['is_send_ogtt'], 'lastMenstrual' => $baseInfo['lastMenstrual']]);

        // 4.更新答案\更新答案日志
        $evaluationService->updateAnswers($consumer, $this->userInfo['id'], $questions);

        // 5.更新疾病标签
        $evaluationService->doIllness($consumer, $illnesses);

        // 6.如果转组
        // 6.1孕妇端转组日志
        $evaluationService->changeGroupLabel($consumer->id, $consumer->group_label, $oldConsumer->group_label, $userInfo['id'], 0);
        // 6.2健康指导建议
        list($txt, $keyword)  = $evaluationService->getSuggestion($consumer, false);
        $evaluationService->addResult($consumer, $txt, $keyword);

        // 7 重置体重数据

        // 7.2重置孕妇体重数据
        if ($oldConsumer->pregnancy_weight != $consumer->pregnancy_weight
            || intval($oldConsumer->height * 100) !== intval($consumer->height * 100)) {
            $weightService->resetCurve($consumer, $bmi, true);
        }

        // 7.3.生理周期导致孕周变化
        if ($oldConsumer->last_menstrual !== $consumer->last_menstrual
            || intval($oldConsumer->pregnancy_weight * 100) !== intval($consumer->pregnancy_weight * 100)) {
            $weightService->resetWeight($consumer);
        }

        // 7.1 如果变化，问卷中的当前体重当作当天记体重的值
        /* @var ConsumerWeightModel $consumerWeight */
        $weightService->day($consumer, date('Y-m-d'), $baseInfo['nowWeight']);

        // 8.推送数据
        if ($oldConsumer->last_menstrual !== $consumer->last_menstrual) {
            $pushService->clearWeightTemplate($consumer);
            $pushService->addWeightTemplate($consumer);
        }

        self::returnMsg(200);
    }

    /**
     * 方法描述 : 妈妈体重曲线
     *
     * @author   rule
     * @datetime 2019/8/2 17:19
     * @param  Request  $request
     * @param  WeightService  $weightService
     * @param $consumerId  : 妈妈id
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function weightCurve(Request $request, WeightService $weightService, $consumerId)
    {
        $userInfo = $this->userInfo;

        $date = $request->get("date", date('Y-m-d', time()));

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $data = $weightService->weightCurves('doctor', $consumer, $date);

        // 计算bmi
        $bmi = round(CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight), 2);

        // 加入体重预警标识
        $weiXIn = new Weixin();
        $warning = $weiXIn->queryCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0], 'ifnull(weight_warning, 0) weightWarning, operation_type operationType');

        $data['weightWarning'] = empty($warning) ? 0 : $warning['weightWarning'];
        // 检查是否体重异常
        $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumerId, 'bmi' => $bmi]);
        $data['weightException'] = $exception['warningFlag'];
        $data['weightFlag'] = $exception['type'];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 体重预警处理
     *
     * @author   zhd
     * @date     2020-06-03 13:45:30
     * @param
     */
    public function weightWarningConfirm(Request $request)
    {

        $consumerId = $request->put('consumerId', '');
        $consumerArray = $request->put('consumerArray', []);
        $operationType = $request->put('type', '');
        if (($consumerId == '' && $consumerArray == '') || $operationType == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $data = [];
        ($consumerArray != [] && $data = $consumerArray);
        ($consumerId != '' && array_push($data, $consumerId));

        $weiXin = new Weixin();

        foreach ($data as $index => $consumerId) {
            // operationType == 1 未处理
            $res = $weiXin->queryCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0], 'weight_warning weightWarning');

            if (empty($res)) {
                self::returnMsg(444);
            }

            // 查询预警推送表
            $consumerInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');

            if (empty($consumerInfo)) {
                self::returnMsg(5601);
            }

            $week = week($consumerInfo['last_menstrual'], '', 1);

            $warningPush = $weiXin->queryCommon('t_log_warning_push', ['consumer_id' =>$consumerId, 'gestational_week' => $week, 'is_delete' => 0], '*');

            if ($operationType == 1) {

                if ($res['weightWarning'] != 0) {
                    $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 0, 'remark' => '增重合理', 'operation_type' => $operationType, 'doctor_id' => $this->userInfo['id']]);

                    if (empty($warningPush)) {
                        $weiXin->insertCommon('t_log_warning_push', ['consumer_id' =>$consumerId, 'gestational_week' => $week, 'is_push' => 1]);
                    } else {
                        $weiXin->updateCommon('t_log_warning_push', ['consumer_id' => $consumerId, 'gestational_week' => $week, 'is_push' => 0], ['is_push' => 1]);
                    }
                }
            } else {
                // operationType == 2 已处理

                // 若从已处理回到未处理 则检查体重状态
                $bmi = $bmi = $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancy_weight']), 2);
                $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumerId, 'bmi' => $bmi]);
                $remark = switchWeightException($exception['type']);

                $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 1, 'remark' => $remark, 'operation_type' => $operationType, 'doctor_id' => $this->userInfo['id']]);

                if (empty($warningPush)) {
                    $weiXin->insertCommon('t_log_warning_push', ['consumer_id' =>$consumerId, 'gestational_week' => $week]);
                } else {
                    $weiXin->updateCommon('t_log_warning_push', ['consumer_id' => $consumerId, 'gestational_week' => $week, 'is_push' => 1], ['is_push' => 0]);
                }

            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 审核问卷
     *
     * @author   zhd
     * @date 2021-01-04 14:08:30
     * @param Request
     * @name time
     */
    public function audit(Request $request)
    {

        $consumerId = $request->put('consumerId', '');
        $pushText = $request->put('pushText', '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(5601);
        }

        if ($pushText == '') {

            if ($consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP) {
                $push = $weiXin->queryCommon('t_evaluation_push_template',
                    [
                        'group_label' => Constant::LOW_RISK_GROUP,
                        'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                        'is_delete' => 0
                    ], 'id, push_text pushText');

                if (empty($push)) {
                    self::returnMsg(4400, [], '未设置低危组审核推送文案，请先设置文案');
                } else {
                    $pushText = $push['pushText'];
                }
            } else {
                self::returnMsg(4400);
            }
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        // 修改审核状态
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], ['is_audit' => 1, 'audit_time' => date('Y-m-d H:i:s', time())]);

        // 发送客服消息
        // subSendCustomMsg($consumerInfo['openid'], $pushText, 1);

        // 推送驳回模板消息到用户端
        $array = [
            'keyword3' => date('Y-m-d H:i:s', time()),
            'remark' => $pushText
        ];
        BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::AUDIT_TEMPLATE, $consumerId);

        $weiXin->insertCommon('t_log_message',
            [
                'doctor_id' => $this->userInfo['id'],
                'consumer_id' => $consumerId,
                'type' => 1,
                'message_type' => 1,
                'reason' => $pushText
            ]);

        DoctorOperationService::doctorOperation(
            $consumerInfo,
            $this->userInfo['id'],
            'audit',
            'GDM筛查及管理/其他高危孕妇的干预指导',
            $this->userInfo['relOutpatientId'],
            3);

        self::returnMsg();
    }

    /**
     * 方法描述 获取审核时间
     *
     * @author   zhd
     * @date 2021-01-14 14:44:30
     * @name time
     * @param Request $request
     */
    public function getAuditNum(Request $request)
    {

        $startDate = $request->get('startDate', '');
        $endDate = $request->get('endDate', '');
        if ($startDate == '' || $endDate == '') {
            self::returnMsg(4400);
        }

        $evaluationModel = new EvaluationModel();
        $result = $evaluationModel->getAuditNum($this->userInfo['relOutpatientId'], $startDate . ' 00:00:00', $endDate . ' 23:59:59');

        self::returnMsg(200, ['auditNum' => $result['num']]);
    }

    /**
     * 方法描述 保存推送模板
     *
     * @author   zhd
     * @date 2021-01-05 11::32:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function savePushTemplate(Request $request)
    {

        $param = $request->post();

        $validate = new DoctorInfoValidate();
        if (!$validate->scene('savePushTemplate')->check($param)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weiXin = new Weixin();
        if ($param['groupLabel'] == Constant::LOW_RISK_GROUP) {
            $count = $weiXin->countCommon('t_evaluation_push_template', ['rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0, 'group_label' => Constant::LOW_RISK_GROUP]);

            if ($count > 0) {
                self::returnMsg(4400, [], '已存在低危组文案，低危组文案只能添加一个');
            }
        }

        $weiXin->insertCommon('t_evaluation_push_template',
            [
                'doctor_id' => $this->userInfo['id'],
                'push_title' => $param['pushTitle'],
                'push_text' => $param['pushText'],
                'group_label' => $param['groupLabel'],
                'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
            ]
        );

        self::returnMsg();
    }

    /**
     * 方法描述 操作推送模板
     *
     * @author   zhd
     * @date 2021-01-05 11::32:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function operationPushTemplate(Request $request)
    {

        $param = $request->put();

        $validate = new DoctorInfoValidate();
        if (!$validate->scene('operationPushTemplate')->check($param)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_evaluation_push_template', ['id' => $param['templateId'], 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述 获取推送模板列表
     *
     * @author   zhd
     * @date 2021-01-05 11::32:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function getPushTemplate(Request $request)
    {

        $groupLabel = $request->get('groupLabel', '');
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $where = [
            ['rel_outpatient_id', '=', $this->userInfo['relOutpatientId']],
            ['is_delete', '=', 0]
        ];

        if ($groupLabel != '') {
            $where[] = ['group_label', '=', $groupLabel];
        }

        // 查询自定义推送模板
        $bloodSugarModel = new BloodSugarModel();
        $template = $bloodSugarModel->selectCommon('t_evaluation_push_template',
            $where, 'id templateId, push_title pushTitle, push_text pushText, group_label groupLabel', 'id desc');

        self::returnMsg(200, $template);
    }

}
