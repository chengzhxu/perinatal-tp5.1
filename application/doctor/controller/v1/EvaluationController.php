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
use app\common\model\EvalPushTemplateModel;
use app\common\model\LogGroupModel;
use app\common\model\LogHandleModel;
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
use think\facade\Log;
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
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param $consumerId
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @author   Dylan
     * @datetime 2019-08-14 14:46
     *
     */
    public function index(Request $request, EvaluationService $evaluationService, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {
        $consumerId = $request->get('consumerId');
        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer)) {
            self::returnMsg(5601);
        }

        if ($consumer->is_evaluation == 0 && $consumer->is_audit == 0) {
            self::returnMsg(5602);
        }
        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $userInfo = $this->userInfo;

        $baseInfo = CommonUtil::camelCase($consumer->toArray());
        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId, $birthId);
        if ( !is_null($lastWeight)) {
            $nowWeight = $lastWeight->weight;
        } else {
            $nowWeight = floatval($baseInfo['nowWeight']);
        }

        $baseInfo['height']          = floatval($baseInfo['height']);
        $baseInfo['pregnancyWeight'] = floatval($baseInfo['pregnancyWeight']);
        $baseInfo['nowWeight']       = $nowWeight;
        $baseInfo['bornWeight']      = floatval($baseInfo['bornWeight']);
        $baseInfo['householdIncome'] = floatval($baseInfo['householdIncome']);

        $baseInfo['age']             = birthday($consumer->birth_date);
        $baseInfo['gestationalWeek'] = gestationalWeek($consumer->last_menstrual);
        $bmi                         = CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);
        $baseInfo['bmi']             = round($bmi, 2);

        $bmiRange                       = getBmiRangeValue($bmi);
        $baseInfo['bmiRange']           = $bmiRange;
        $baseInfo['registrationNumber'] = $consumer->registration_number;
        // 2.获取答案列表
        $answers = $riskScreeningService->getAnswerList($consumerId, 0, $birthId);

        $groupLabel = !empty($consumer->group_label) ? WxConsumerInfoModel::GROUP_LABELS[$consumer->group_label] : '';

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
                || ($logGroup->group_label === WxConsumerInfoModel::HIGH_RISK_GROUP && $logGroup->original_group_label !== WxConsumerInfoModel::DISEASE_GROUP)) {
                $illnessLabelString = '手动转组';
            }
        }

        empty($illnessLabelString) && $illnessLabelString = $evaluationService->getIllnessLabelString($consumer, TRUE, $birthId);

        $data = [
            'baseInfo'              => $baseInfo,
            'group_label_key'       => $consumer->group_label,
            'group_label'           => $groupLabel,
            'illness_labels_string' => $illnessLabelString,
            'questionList'          => $answers,
            'isAudit'               => $consumer['is_audit'],
        ];

        self::returnMsg(200, $data);
    }


    /**
     * 修改孕妇的测评问卷
     *
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @param PushService $pushService
     * @param $consumerId
     * @throws DbException
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-08-14 15:37
     *
     */
    public function form(Request $request, EvaluationService $evaluationService, WeightService $weightService, PushService $pushService)
    {
        $params = $request->param();

        $consumerId = $params['consumerId'];
        $baseInfo   = $params['baseInfo'];
        $questions  = $params['questionList'];

        // 1.参数校验
        $validate = new ConsumerInfoValidate();
        if ( !$validate->scene('evaluation')->check($baseInfo)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        // 获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
            ? $params['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        $userInfo = $this->userInfo;

        $oldConsumer = clone $consumer;

        $bmi = CalculatUtil::bmi($baseInfo['height'] / 100, $baseInfo['pregnancyWeight']);
        $bmi = round($bmi, 2);

        $age = birthday($baseInfo['birthDate']);

        // 2.孕妇端归组 低危组、高危组、疾病组（提示）
        list($groupItem, $illnesses, $feature, $births) = $evaluationService->getGroupLabel($consumer, $questions, $bmi, $age);

        //更新胎次组别
        $deliverySet = [
            'group_label'      => $groupItem,
            'pregnancy_weight' => $baseInfo['pregnancyWeight'],
            'pregnancy_date'   => $baseInfo['lastMenstrual']
        ];
        $consumerSet = [
            'last_menstrual'      => $baseInfo['lastMenstrual'],
            'due_date'            => dueDate($baseInfo['lastMenstrual']),
            'birth_date'          => $baseInfo['birthDate'],
            'height'              => $baseInfo['height'],
            'pregnancy_weight'    => $baseInfo['pregnancyWeight'],
            'born_weight'         => $baseInfo['bornWeight'],
            'group_label'         => $groupItem,
            'profession'          => $baseInfo['profession'],
            'educational_level'   => $baseInfo['educationalLevel'],
            'household_income'    => $baseInfo['householdIncome'],
            'registration_number' => $baseInfo['registrationNumber'],
        ];
        if ($births) {
            $deliverySet['births'] = $births;
            $consumer->births      = $births;
            $consumerSet['births'] = $births;
        }

        // 3. 更新孕妇端基本数据
        $consumer->last_menstrual      = $baseInfo['lastMenstrual'];
        $consumer->due_date            = dueDate($baseInfo['lastMenstrual']);
        $consumer->birth_date          = $baseInfo['birthDate'];
        $consumer->height              = $baseInfo['height'];
        $consumer->pregnancy_weight    = $baseInfo['pregnancyWeight'];
        $consumer->born_weight         = $baseInfo['bornWeight'];
        $consumer->group_label         = $groupItem;
        $consumer->profession          = $baseInfo['profession'];
        $consumer->educational_level   = $baseInfo['educationalLevel'];
        $consumer->household_income    = $baseInfo['householdIncome'];
        $consumer->registration_number = $baseInfo['registrationNumber'];

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerSet);
        LogHandleModel::consumerUpdate($consumerId, __METHOD__, $birthId, $oldConsumer, $consumerSet, $this->userInfo['id']);
        $weiXin->updateCommon('t_delivery_result', ['id' => $birthId], $deliverySet);

        // 判断是否发生ogtt模板消息
        (new EventService())->sendEvent('check_ogtt',
            ['consumerId' => $consumerId, 'isSendOgtt' => $consumer['is_send_ogtt'], 'lastMenstrual' => $baseInfo['lastMenstrual']], $birthId);

        // 4.更新答案\更新答案日志
        $evaluationService->updateAnswers($consumer, $this->userInfo['id'], $questions, $birthId);

        // 5.更新疾病标签
        $evaluationService->doIllness($consumer, $illnesses, $birthId);

        // 6.如果转组
        // 6.1孕妇端转组日志
        $evaluationService->changeGroupLabel($consumer->id, $consumer->group_label, $oldConsumer->group_label, $userInfo['id'], 0);
        // 6.2健康指导建议
        list($txt, $keyword) = $evaluationService->getSuggestion($consumer, FALSE);
        $evaluationService->addResult($consumer, $txt, $keyword);

        // 7 重置体重数据

        // 7.2重置孕妇体重数据
        if ($oldConsumer->pregnancy_weight != $consumer->pregnancy_weight
            || intval($oldConsumer->height * 100) !== intval($consumer->height * 100)) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "resetCurveConsumerId:" . $consumer->id . ";BMI:" . $bmi, 'log');
            $weightService->resetCurve($consumerId, $bmi, TRUE, $birthId);
        }

        // 7.3.生理周期导致孕周变化
        if ($oldConsumer->last_menstrual !== $consumer->last_menstrual
            || intval($oldConsumer->pregnancy_weight * 100) !== intval($consumer->pregnancy_weight * 100)) {
            $weightService->resetWeight($consumer, $birthId);
        }

        // 7.1 如果变化，问卷中的当前体重当作当天记体重的值
        /* @var ConsumerWeightModel $consumerWeight */
        $weightService->day($consumer, date('Y-m-d'), $baseInfo['nowWeight'], '', $birthId);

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
     * @param Request $request
     * @param WeightService $weightService
     * @param $consumerId : 妈妈id
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @author   rule
     * @datetime 2019/8/2 17:19
     */
    public function weightCurve(Request $request)
    {
        $userInfo = $this->userInfo;

        $consumerId = $request->get('consumerId');
        if ( !$consumerId) self::returnMsg(5601);

        $date    = $request->get("date", date('Y-m-d', time()));
        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $weightService = new WeightService();
        $data          = $weightService->weightCurves('doctor', $consumer, $date, '', $birthId);

        // 计算bmi
        $bmi = round(CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight), 2);

        // 加入体重预警标识
        $weiXIn  = new Weixin();
        $warning = $weiXIn->queryCommon('t_consumer_warning',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
            'ifnull(weight_warning, 0) weightWarning, operation_type operationType');

        $data['weightWarning'] = empty($warning) ? 0 : $warning['weightWarning'];
        // 检查是否体重异常
        $exception               = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumerId, 'bmi' => $bmi], $birthId);
        $data['weightException'] = $exception['warningFlag'];
        $data['weightFlag']      = $exception['type'];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 体重预警处理
     *
     * @param
     * @author   zhd
     * @date     2020-06-03 13:45:30
     */
    public function weightWarningConfirm(Request $request)
    {

        $consumerId    = $request->put('consumerId', '');
        $consumerArray = $request->put('consumerArray', []);
        $operationType = $request->put('type', '');
        if (($consumerId == '' && $consumerArray == '') || $operationType == '') {
            self::returnMsg(4400);
        }

        $data = [];
        ($consumerArray != [] && $data = $consumerArray);
        ($consumerId != '' && array_push($data, $consumerId));

        $weiXin = new Weixin();

        foreach ($data as $index => $consumerId) {
            $birthId = $request->put('deliveryId', '');
            if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

            // operationType == 1 未处理
            $res = $weiXin->queryCommon('t_consumer_warning',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                'id, weight_warning weightWarning');

            if (empty($res)) {
                self::returnMsg(444);
            }

            // 查询预警推送表
            $consumerInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');

            if (empty($consumerInfo)) {
                self::returnMsg(5601);
            }

            $week = week($consumerInfo['last_menstrual'], '', 1);

            $warningPush = $weiXin->queryCommon('t_log_warning_push',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_delete' => 0], '*');

            if ($operationType == 1) {

                if ($res['weightWarning'] != 0) {
                    $weiXin->updateCommon('t_consumer_warning',
                        ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                        ['weight_warning' => 0, 'remark' => '增重合理', 'operation_type' => $operationType, 'doctor_id' => $this->userInfo['id']]);

                    if (empty($warningPush)) {
                        $weiXin->insertCommon('t_log_warning_push',
                            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_push' => 1]);
                    } else {
                        $weiXin->updateCommon('t_log_warning_push',
                            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_push' => 0], ['is_push' => 1]);
                    }
                }

                LogHandleModel::weight($res['id'], $week, $this->userInfo['id'], $consumerId, $birthId);
            } else {
                // operationType == 2 已处理

                // 若从已处理回到未处理 则检查体重状态
                $bmi       = $bmi = $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancy_weight']), 2);
                $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumerId, 'bmi' => $bmi], $birthId);
                $remark    = switchWeightException($exception['type']);

                $weiXin->updateCommon('t_consumer_warning',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                    ['weight_warning' => 1, 'remark' => $remark, 'operation_type' => $operationType, 'doctor_id' => $this->userInfo['id']]);

                if (empty($warningPush)) {
                    $weiXin->insertCommon('t_log_warning_push',
                        ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $week]);
                } else {
                    $weiXin->updateCommon('t_log_warning_push',
                        ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_push' => 1], ['is_push' => 0]);
                }

            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 审核问卷
     *
     * @param Request
     * @name time
     * @author   zhd
     * @date 2021-01-04 14:08:30
     */
    public function audit(Request $request)
    {

        $consumerId = $request->put('consumerId', '');
        $pushText   = $request->put('pushText', '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(5601);
        }

        if ($pushText == '') {

            if ($consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP) {
                $push = $weiXin->queryCommon('t_evaluation_push_template',
                    [
                        'group_label'       => Constant::LOW_RISK_GROUP,
                        'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                        'is_delete'         => 0,
                        'is_open'           => 1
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

        // 修改审核状态
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], ['is_audit' => 1, 'audit_time' => date('Y-m-d H:i:s', time())]);

        // 发送客服消息
        // subSendCustomMsg($consumerInfo['openid'], $pushText, 1);

        // 推送驳回模板消息到用户端
        $array = [
            'keyword3' => date('Y-m-d H:i:s', time()),
            'remark'   => $pushText
        ];
        BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::AUDIT_TEMPLATE, $consumerId);

        $weiXin->insertCommon('t_log_message',
            [
                'doctor_id'    => $this->userInfo['id'],
                'consumer_id'  => $consumerId,
                'type'         => 1,
                'message_type' => 1,
                'reason'       => $pushText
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
     * @param Request $request
     * @author   zhd
     * @date 2021-01-14 14:44:30
     * @name time
     */
    public function getAuditNum(Request $request)
    {

        $startDate = $request->get('startDate', '');
        $endDate   = $request->get('endDate', '');
        if ($startDate == '' || $endDate == '') {
            self::returnMsg(4400);
        }

        $evaluationModel = new EvaluationModel();
        $result          = $evaluationModel->getAuditNum($this->userInfo['relOutpatientId'], $startDate . ' 00:00:00', $endDate . ' 23:59:59');

        self::returnMsg(200, ['auditNum' => $result['num']]);
    }

    /**
     * 方法描述 保存推送模板
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2021-01-05 11::32:30
     */
    public function savePushTemplate(Request $request)
    {
        $param = $request->post();

        $validate = new DoctorInfoValidate();
        if ( !$validate->scene('savePushTemplate')->check($param)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        $id   = !empty($param['templateId']) ? $param['templateId'] : 0;
        $type = !empty($param['type']) ? $param['type'] : 1;
//        $filter = [
//            'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
//            'is_delete'         => 0,
//            'type'              => $type,
//            'group_label'       => $param['groupLabel']//Constant::LOW_RISK_GROUP
//        ];

        $data = [
            'doctor_id'         => $this->userInfo['id'],
            'type'              => $type,
            'push_title'        => $param['pushTitle'],
            'push_text'         => $param['pushText'],
            'group_label'       => $param['groupLabel'],
            'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
        ];

//        $item = EvalPushTemplateModel::where($filter)->find();

        $model = new Weixin();
        if ( !$id) {
            $id = $model->insertCommon('t_evaluation_push_template', $data);
        } else {
            $item = $model->queryCommon('t_evaluation_push_template', ['id' => $id], 'is_open');
            if ( !$item) self::returnMsg(4400, [], '未找到对应的数据信息');
            if ($item['is_open'] == 1) {      //check 是否有已开启相同分组的数据
                $cWhere = [
                    ['group_label', '=', $param['groupLabel']],
                    ['rel_outpatient_id', '=', $this->userInfo['relOutpatientId']],
                    ['id', '<>', $id],
                    ['is_open', '=', 1],
                    ['is_delete', '=', 0],
                ];
                $row    = $model->queryCommon('t_evaluation_push_template', $cWhere, 'id');
                if ($row) self::returnMsg(831001, [], '此分组已使用其他审核文案，保存前请先将其关闭');
            }

            EvalPushTemplateModel::update($data, ['id' => $id]);
        }

        self::returnMsg(200, ['id' => $id]);
    }

    /**
     * 方法描述 操作推送模板
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2021-01-05 11::32:30
     */
    public function operationPushTemplate(Request $request)
    {

        $param = $request->put();

        $validate = new DoctorInfoValidate();
        if ( !$validate->scene('operationPushTemplate')->check($param)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_evaluation_push_template', ['id' => $param['templateId'], 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述 获取推送模板列表
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2021-01-05 11::32:30
     */
    public function getPushTemplate(Request $request)
    {

        $groupLabel = $request->get('groupLabel', '');
        $status     = $request->get('isOpen', NULL);
        $page       = $request->get('page', 1);
        $pageSize   = $request->get('pageSize', 20);

        $where = [
            ['rel_outpatient_id', '=', $this->userInfo['relOutpatientId']],
            ['is_delete', '=', 0]
        ];
        if ($groupLabel) $where[] = ['group_label', '=', $groupLabel];
        if (is_numeric($status)) $where[] = ['is_open', '=', $status];
        $field = 'id templateId, push_title pushTitle, push_text pushText, group_label groupLabel, is_open isOpen';

        // 查询自定义推送模板
        $res = (new Weixin())->selectCommon('t_evaluation_push_template',
            $where, $field, $page, $pageSize, 'is_open desc, id desc');

        self::returnMsg(200, $res);
    }


    /**
     * 设置推送模板状态
     */
    public function setPushTemplateStatus(Request $request)
    {
        $id     = $request->post('templateId', 0);
        $status = $request->post('isOpen', 0);

        if ( !$id) self::returnMsg(4400, [], '模板ID不能为空');

        $table = 't_evaluation_push_template';
        $model = new Weixin();
        if ($status == 0) {
            $model->updateCommon($table, ['id' => $id], ['is_open' => $status]);
        } else {
            $template = $model->queryCommon($table, ['id' => $id], 'rel_outpatient_id, group_label');
            if ( !$template) self::returnMsg(4400, [], '模板获取失败');

            //判断该门诊下是否有开启相同分组的模板信息
            $cWhere = [
                ['group_label', '=', $template['group_label']],
                ['rel_outpatient_id', '=', $template['rel_outpatient_id']],
                ['id', '<>', $id],
                ['is_open', '=', 1],
                ['is_delete', '=', 0],
            ];
            $row    = $model->queryCommon($table, $cWhere, 'id');
            if ($row) self::returnMsg(831001, [], '此分组已使用其他审核文案，开启前请先将其关闭');

            $model->updateCommon($table, ['id' => $id], ['is_open' => 1]);
        }

        self::returnMsg();
    }

    /**
     * 获取指定模板消息内容
     */
    public function findPushTemplate(Request $request)
    {
        $id = $request->get('id', 0);

        if ( !$id) self::returnMsg(4400, [], '模板ID不能为空');

        $field = 'id templateId, push_title pushTitle, push_text pushText, group_label groupLabel';
        $item  = (new Weixin())->queryCommon('t_evaluation_push_template', ['id' => $id], $field);

        self::returnMsg(200, $item);
    }

}
