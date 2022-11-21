<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/3 14:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\admin\model\HospitalModel;
use app\common\logic\redis\RedisManager;
use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\BloodSugarService;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\WeightService;
use app\consumer\command\WeightPushDataCommand;
use app\consumer\model\BloodSugarModel;
use app\consumer\service\PushControlService;
use app\doctor\command\SendWxTemplateMsg;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\Send;
use Firebase\JWT\JWT;
use think\Db;
use think\facade\Log;
use think\Request;

ini_set('memory_limit', '8192M');

class JobController
{

    use Send;

    /**
     * 方法描述 体重预警模板发送
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-06-03 14::27:30
     */
    public function weightWarningTemplate()
    {

        $jObModel      = new JobModel();
        $weightWarning = $jObModel->selectWeightWarningList();
        if (empty($weightWarning)) {
            trace('未查找到预警人群，任务结束');
            self::returnMsg(200, [], '未查找到预警人群，任务结束');
        }

        $outpatient = [];
        foreach ($weightWarning as $item => $value) {
            $outpatient[$value['attention_source']] = $value['countNum'];
        }

        $doctor = $jObModel->selectOutpatientDoctor(array_keys($outpatient));
        if (empty($doctor)) {
            trace('门诊医生为空，任务结束');
            self::returnMsg(200, [], '门诊医生为空，任务结束');
        }

        foreach ($doctor as $item => $value) {
            $array = [
                'keyword2' => sprintf(Constant::INDICATORS_EXCEPTION_INFO, $outpatient[$value['id']]),
            ];
            BaseUtil::sendInterventionInfo($array, $value['openid'], 0, Constant::INDICATORS_EXCEPTION);
        }

        self::returnMsg();
    }

    public function sendSendOgtt()
    {
        $content = BaseUtil::querySendMsg(8, 0, 2);
        if ($content != '') {
            $jobModel = new JobModel();
            $ogttList = $jobModel->getSendOgttList();
            if ( !empty($ogttList)) {
                //关闭推送用户
                $controlKey         = 'ogtt';
                $controlRes         = (new PushControlService())->getControlConsumer($controlKey);
                $controlConsumerRes = !empty($controlRes[$controlKey]) ? $controlRes[$controlKey] : [];

                $weiXin = new Weixin();
                foreach ($ogttList as $i => $v) {
                    if (in_array($v['consumerId'], $controlConsumerRes)) continue;

                    //subSendCustomMsg($v['openid'], $content, 1);
                    BaseUtil::sendInterventionInfo([], $v['openid'], 1, 'detection_start_reminder', $v['consumerId']);

                    $weiXin->updateCommon('t_wx_consumer_info', ['id' => $v['consumerId']], ['is_send_ogtt' => 1]);
                }
            }
        }

        self::returnMsg();
    }

    public function fixDueDate()
    {

        $result = Db::table('t_wx_consumer_info')
            ->whereRaw("last_menstrual IS NOT NULL AND due_date IS NULL")
            ->field('id, last_menstrual')
            ->select();

        if ( !empty($result)) {
            $weiXin = new Weixin();
            foreach ($result as $item => $value) {
                $weiXin->updateCommon('t_wx_consumer_info', ['id' => $value['id']], ['due_date' => dueDate($value['last_menstrual'])]);
            }
        }

        return count($result);
    }

    /**
     * 处理已完善完信息但未作过GDM的患者 及 未生成体重曲线的患者
     */
    public function createWeightCurve()
    {
        $bloodSugarModel = new BloodSugarModel();
        $result          = $bloodSugarModel->selectCommon('t_wx_consumer_info', ['is_evaluation' => 0, 'perfect_status' => 1], 'id, height, pregnancy_weight pregnancyWeight');

        if ( !empty($result)) {
            $weightService = new WeightService();

            foreach ($result as $item => $value) {
                $bmi = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);

                $weightService->resetCurve($value['id'], $bmi);
            }
        }
    }

    /**
     * 方法描述 修改其他疾病组的测评结果
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-11-25 10:46:30
     */
    public function fixOtherGroupResult()
    {

        $jobModel = new JobModel();
        $res      = $jobModel->getOtherGroupList();

        $evaluationService = new EvaluationService();
        if ( !empty($res)) {
            foreach ($res as $i => $v) {

                $consumer     = new WxConsumerInfoModel();
                $consumer->id = $v['consumerId'];
                // 当前组是转组
                $evaluation = json_decode($v['evaluationKeyword'], TRUE);

                if (count($evaluation) === 2) {
                    $keyword = ['高血压', '高脂血症'];
                    $txt     = '亲爱的孕妈妈，您患有高血压和高脂血症，亟需引起重视。
妊娠期高血压疾病严重威胁母婴健康，可出现抽搐、水肿、心肾功能衰竭、胎儿生长受限、胎盘早剥等情况。
而妊娠期高脂血症可增加母体发生妊娠期糖尿病、子痫前期、妊娠期高脂性胰腺炎的危险，且产后发生心血管疾病的危险亦显著增高。同时也会增加了早产、巨大儿及小于胎龄儿等风险。
因此，建议孕妈妈及时向医生咨询，并关注日常的饮食与运动管理，定期复诊。
';
                    $txt     = str_replace("\n", "<br />", $txt);
                    $evaluationService->addResult($consumer, $txt, $keyword);

                }

                if (in_array('高血压', $evaluation)) {
                    $keyword = ['高血压'];
                    $txt     = '亲爱的孕妈妈，您患有高血压，亟需引起重视。
妊娠期高血压疾病严重威胁母婴健康，可出现抽搐、水肿、心肾功能衰竭、胎儿生长受限、胎盘早剥等情况。妊娠期高血压与膳食有着密不可分的联系。
因此建议孕妈妈及时向医生咨询，并关注日常的饮食，定期复诊
';
                    $txt     = str_replace("\n", "<br />", $txt);
                    $evaluationService->addResult($consumer, $txt, $keyword);
                }

                if (in_array('高脂血症', $evaluation)) {
                    $keyword = ['高脂血症'];
                    $txt     = '亲爱的孕妈妈，您患有高脂血症，亟需引起重视，妊娠期高脂血症可增加母体发生妊娠期糖尿病、子痫前期、妊娠期高脂性胰腺炎的危险，且产后发生心血管疾病的危险亦显著增高。同时也会增加了早产、巨大儿及小于胎龄儿等风险。
因此，建议孕妈妈及时向医生咨询，并关注日常的饮食与运动管理，定期复诊。
';
                    $txt     = str_replace("\n", "<br />", $txt);
                    $evaluationService->addResult($consumer, $txt, $keyword);
                }
            }
        }
    }

    /**
     * 方法描述 定时处理30天未记录体重的体重预警状态的患者
     *
     * 11点半执行
     * @param
     * @name time\
     * @author   zhd
     */
    public function warningTimingDispose()
    {

        $jobModel      = new JobModel();
        $weiXin        = new Weixin();
        $data          = $jobModel->warningDisposeList();
        $operationType = 1;

        if ( !empty($data)) {
            foreach ($data as $datum => $value) {
                $week = week($value['lastMenstrual'], '', 1);

                $warningPush = $weiXin->queryCommon('t_log_warning_push', ['consumer_id' => $value['consumerId'], 'gestational_week' => $week, 'is_delete' => 0], 'id');

                $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $value['consumerId'], 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 0, 'remark' => '增重合理', 'operation_type' => $operationType]);

                if (empty($warningPush)) {
                    $weiXin->insertCommon('t_log_warning_push', ['consumer_id' => $value['consumerId'], 'gestational_week' => $week, 'is_push' => 1]);
                } else {
                    $weiXin->updateCommon('t_log_warning_push', ['consumer_id' => $value['consumerId'], 'gestational_week' => $week, 'is_push' => 0], ['is_push' => 1]);
                }
            }
        }

        self::returnMsg();
    }

    public function sendWxTemplateMsg()
    {

        (new SendWxTemplateMsg())->send(1);
        self::returnMsg();
    }

    public function weightPushDataCommand()
    {

        (new WeightPushDataCommand())->execute();
        self::returnMsg();
    }

    public function bloodSugarMonitor()
    {

        $jobModel = new JobModel();
        $list     = $jobModel->selectMonitorHospitalList('create_blood_sugar_report');
        if ( !empty($list)) {
            foreach ($list as $item => $hospital) {
                $hospitalId = $hospital['hospitalId'];
                $this->composeAndSend($hospitalId, $jobModel);

            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 高血糖检测随访模板
     *
     * @param
     * @name time
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function highBloodVisitTemp()
    {

        $jobModel = new JobModel();
        $list     = $jobModel->highBloodVisitTemp();

        if ( !empty($list)) {
            foreach ($list as $item => $value) {
                $hospital = (new HospitalModel())->findConsumerHospitalIfo($value['consumerId'], 'hospital.name');

                $array = [
                    'first'    => $value['realName'],
                    'keyword1' => $hospital ? $hospital['name'] : '围产营养',
                    'keyword2' => $value['realName'],
                    'keyword3' => '健康宣教',
                ];
                BaseUtil::sendInterventionInfo($array, $value['openid'], 1, 'blood_sugar_high', $value['consumerId']);
            }
        }

        self::returnMsg();
    }

    public function createBloodSugarReport(Request $request)
    {
        $jobModel = new JobModel();
        // 1、 检查具有权限的用户群体
        $hospitalList = $jobModel->selectMonitorHospitalList('create_blood_sugar_report');
        if ( !empty($hospitalList)) {
            $bloodSugarModel   = new BloodSugarModel();
            $interventionModel = new InterventionModel();
            $bloodSugarService = new BloodSugarService();

            $key  = 0;
            $dict = (new InterventionModel())->queryDataDict('auto_blood_send');
            foreach ($dict as $i => $v) {
                if ($v['item_key'] == 'key') {
                    $key = $v['item_value'];
                }
            }
            $date = date('Y-m-d', time());

            foreach ($hospitalList as $item => $value) {
                $page     = 1;
                $pageSize = 500;
                $flag     = TRUE;
                while ($flag) {
                    $list = $jobModel->selectConsumerBloodList($value['hospitalId'], $date, $page, $pageSize);
                    if (count($list) != 0) {
                        foreach ($list as $i => $v) {
                            $intervention = $interventionModel->getDistributionList($v['consumerId']);
                            if ( !empty($intervention)) {
                                if ($intervention['distributionList'] != '' && $intervention['distributionList'] != 'null') {
                                    $context = $bloodSugarService->checkBloodAndMeal($v['consumerId'], $date, $intervention['totalHeat'], $bloodSugarModel);

                                    if ( !empty($context)) {
                                        $bloodSugarService->createBloodReport($v, $context, $intervention['distributionList'], $date, $key);
                                    }
                                }
                            }
                        }
                    } else {
                        $flag = FALSE;
                    }
                    $page++;
                }
            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 运动、膳食、血糖
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function variousMonitor(Request $request)
    {

        $lapse = $request->get('lapse', '');
        $extra = $request->get('extra', '');
        if ($lapse == '' || $extra == '') {
            self::returnMsg(4400);
        }

        $jobModel = new JobModel();
        $list     = $jobModel->selectMonitorHospitalList($extra);
        if ( !empty($list)) {
            $bloodSugarModel   = new BloodSugarModel();
            $date              = date('Y-m-d', time());
            $sendConsumerIdArr = [];            //防止用户属于多个医院，重复推送
            foreach ($list as $item => $value) {
                switch ($extra) {
                    case 'blood_incomplete_recode' :

                        $dataLatest = $jobModel->selectIncompletePeople($value['hospitalId'], $date);
                        if ( !empty($dataLatest)) {
                            $controlKey         = 'dietary';
                            $controlRes         = (new PushControlService())->getControlConsumer($controlKey);    //关闭用户
                            $controlConsumerRes = !empty($controlRes[$controlKey]) ? $controlRes[$controlKey] : [];
                            foreach ($dataLatest as $i => $v) {
                                //已推送 or 关闭推送
                                if (in_array($v['consumerId'], $sendConsumerIdArr) || in_array($v['consumerId'], $controlConsumerRes)) {
                                    continue;
                                }

                                $sendConsumerIdArr[] = $v['consumerId'];

                                $dueDate = !empty($v['dueDate']) ? $v['dueDate'] : '';
                                //判断是否在孕期内
                                if ( !$this->checkPregnancyByDueDate($dueDate)) {
                                    Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "extra:" . $extra . ";consumerId:" . $v['consumerId'] . ";dueDate:" . $dueDate . ";message:不在孕期内", 'log');
                                    continue;
                                }

                                $meal   = $bloodSugarModel->getMealType($v['consumerId'], $date);
                                $recode = explode(',', $v['recordType']);
                                $flag   = empty($meal) ? TRUE : $this->trailInComplete($meal, $recode, Constant::BLOOD_MEAL_MAPPER);
                                if ( !$flag && (array_search(1001, $recode) !== FALSE || array_search(1002, $recode) !== FALSE)) {
                                    $yesterday     = date("Y-m-d", strtotime("-1 day"));
                                    $mealYesterday = $bloodSugarModel->getMealType($v['consumerId'], $yesterday);
                                    $flag          = empty($mealYesterday) ? TRUE : $this->trailInComplete($mealYesterday, $recode, Constant::SPECIAL_BLOOD_MEAL_MAPPER);
                                }

                                if ($flag) {
                                    $array = [
                                        'first'    => $v['realName'],
                                        'keyword2' => date('Y-m-d H:i', time()),
                                        'keyword3' => $v['realName'],
                                    ];
                                    BaseUtil::sendInterventionInfo($array, $v['openid'], 1, $extra, $v['consumerId']);
                                }
                            }
                        }

                        break;
                    case 'motion_record_monitor' :
                        $extra = 'motion_record';

                    default :
                        $controlKey = '';
                        if ($extra == Constant::WEIGHT_RECORD_TEMPLATE) {             //体重
                            $controlKey = 'weight';
                            $dataLatest = $jobModel->selectWeightPeople($value['hospitalId'], $lapse);
                        } else {
                            switch ($extra) {
                                case "motion_record":
                                    $controlKey = 'sports';
                                    break;
                                case "meals_record_plus":
                                    $controlKey = 'dietary';
                                    break;
                                case "blood_sugar_record":
                                    $controlKey = 'blood_sugar';
                                    break;
                            }
                            $dataLatest = $jobModel->selectMonitorPeople($value['hospitalId'], $extra, $lapse);
                        }

                        if ( !empty($dataLatest)) {
                            $sendMsg = !empty(Constant::VARIOUS_MONITOR_MSG_ARR[$extra]) ? Constant::VARIOUS_MONITOR_MSG_ARR[$extra] : '';
                            if ( !$sendMsg) $sendMsg = '你好，医生监测到你已经连续%s天没有记录数据了，请配合进行健康管理，减少孕产期不良后果。';

                            $controlRes         = $controlKey ? (new PushControlService())->getControlConsumer($controlKey) : [];    //关闭用户
                            $controlConsumerRes = !empty($controlRes[$controlKey]) ? $controlRes[$controlKey] : [];

                            foreach ($dataLatest as $i => $v) {
                                //已推送 or 关闭推送
                                if (in_array($v['consumerId'], $sendConsumerIdArr) || in_array($v['consumerId'], $controlConsumerRes)) {
                                    continue;
                                }
                                $sendConsumerIdArr[] = $v['consumerId'];

                                $dueDate = !empty($v['dueDate']) ? $v['dueDate'] : '';
                                //判断是否在孕期内
                                if ( !$this->checkPregnancyByDueDate($dueDate)) {
                                    Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "extra:" . $extra . ";consumerId:" . $v['consumerId'] . ";dueDate:" . $dueDate . ";message:不在孕期内", 'log');
                                    continue;
                                }

                                $date     = date('Y-m-d');
                                $diffDays = DateUtil::strDateDiff($date, $v['lapseDate']);

                                if ($diffDays <= 0) continue;

                                $remark = sprintf($sendMsg, $diffDays);

                                $array = [
                                    'keyword2' => $diffDays . '天',
                                    'keyword3' => $date,
                                    'remark'   => $remark
                                ];
                                BaseUtil::sendInterventionInfo($array, $v['openid'], 1, $extra, $v['consumerId']);
                            }
                        }
                        break;
                }
            }
        }

        self::returnMsg();
    }

    //判断是否在孕期内
    private function checkPregnancyByDueDate($dueDate)
    {
        if ( !$dueDate) return FALSE;

        $maxDiffTimes = time() + 294 * 24 * 3600;        //42周
        $minDiffTimes = time() - 14 * 24 * 3600;            //延长2周
        if (strtotime($dueDate) < $minDiffTimes || strtotime($dueDate) > $maxDiffTimes) return FALSE;

        return TRUE;
    }


    /**
     * 医院服务到期提醒
     */
    public function hospitalServiceExpireRemind(Request $request)
    {
        $targetType = $request->get('targetType', '');              //目标类型
        $targetVal  = $request->get('targetVal', '');                //目标值

        if ($targetType == '' || $targetVal == '') self::returnMsg(4400);

        $targetArr = explode(',', $targetVal);
        if ( !$targetArr) self::returnMsg(4400);

        $dictKey      = 'hospital_service_expire_remind';
        $mobileSize   = 50;
        $hospitalSize = 30;

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "targetType:" . $targetType . ";targetVal:" . $targetVal, 'log');

        $sql = "";
        switch ($targetType) {
            case "mobile":                      //手机号
                if (count($targetArr) > $mobileSize) self::returnMsg(4400, [], '接收用户不能超过' . $mobileSize . '个');

                $sql = "select  doctor.mobile, wx.openid, hospital.name hospitalName, hospital.service_expire_time expireTime 
                        from 
                          t_wx_doctor_info doctor 
                          inner join t_wx_user_info wx ON doctor.user_id = wx.id 
                          inner join t_outpatient outpatient on outpatient.id = doctor.department_id and outpatient.is_delete = 0
                          inner join t_hospital_outpatient  houtpatient on doctor.hospital_id = houtpatient.hospital_id and 
                                doctor.department_id = houtpatient.outpatient_id  
                            inner join t_hospital hospital on  hospital.id = houtpatient.hospital_id 
                        where doctor.is_delete = 0 
                          and wx.is_delete = 0 
                          and wx.user_type = 0 
                            and houtpatient.is_delete = 0 
                            and doctor.mobile in ( " . implode(',', $targetArr) . " )";
                break;
            case "hospitalId":
                if (count($targetArr) > $hospitalSize) self::returnMsg(4400, [], '接收医院不能超过' . $hospitalSize . '个');

                $sql = "select doctor.mobile, wx.openid, hospital.name hospitalName, hospital.service_expire_time expireTime  
                        from 
                          t_wx_doctor_info doctor 
                          inner join t_wx_user_info wx ON doctor.user_id = wx.id 
                          inner join t_outpatient outpatient on outpatient.id = doctor.department_id and outpatient.is_delete = 0
                          inner join t_hospital_outpatient  houtpatient on doctor.hospital_id = houtpatient.hospital_id and 
                                doctor.department_id = houtpatient.outpatient_id  
                            inner join t_hospital hospital on  hospital.id = houtpatient.hospital_id 
                        where doctor.is_delete = 0 
                          and wx.is_delete = 0 
                          and wx.user_type = 0 
                            and houtpatient.is_delete = 0 
                            and hospital.id in (" . implode(',', $targetArr) . ")";
                break;
        }

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "Sql:" . $sql, 'log');

        if ($sql) {
            $result = (new Weixin())->queryBySql($sql);
            if ( !empty($result)) {
                $pushedArr = [];
                foreach ($result as $row) {
                    $expireTimes = strtotime($row['expireTime']);
                    if ( !empty($row['mobile']) && $expireTimes > time() && !in_array($row['openid'], $pushedArr)) {
                        $pushedArr[] = $row['openid'];
                        $array       = [
                            'keyword1' => $row['hospitalName'],
                            'keyword2' => date('Y年m月d日', $expireTimes),
                        ];
                        BaseUtil::sendInterventionInfo($array, $row['openid'], 0, $dictKey);
                    }
                }
            }
        }

        self::returnMsg();
    }


    /**
     * 方法描述 记录不完整
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function recodeIncomplete(Request $request)
    {
        $extra = $request->get('extra', '');
        if ($extra == '') {
            self::returnMsg(4400);
        }

        $jobModel = new JobModel();
        $list     = $jobModel->selectMonitorHospitalList($extra);
        if ( !empty($list)) {

        }
    }

    private function trailInComplete($meal, $recode, $proportion)
    {
        $mealList = [];
        foreach ($meal as $item => $value) {
            $mealList[$value['recordType']] = $value;
        }

        $flag = FALSE;

        foreach ($recode as $item => $value) {
            if (isset($proportion[$value])) {
                $local = $proportion[$value];
                foreach ($local as $i => $v) {
                    if ( !isset($mealList[$v])) {

                        return TRUE;
                    }
                }
            }
        }

        return $flag;
    }


    /**
     * 用户报告汇总
     */
    public function collectConsumerReport(Request $request)
    {
        try {
            $consumerId = $request->get('consumerId', 0);
            $type       = $request->get('type', '');
            if ( !$type) {
                print_r('type is empty!');
                exit();
            }

            $model    = new Weixin();
            $limit    = 500;
            $tSql     = " is_delete = 0 ";
            $repTab   = 't_common_consumer_report';
            $repWhere = ['type' => $type];
            if ($consumerId) {
                $repWhere['consumer_id'] = $consumerId;
                $tSql                    .= " and consumer_id = " . $consumerId;
            }
            $repRow = $model->queryCommonOrder($repTab, $repWhere, 'report_id', 'report_id desc');
            $lastId = $repRow ? $repRow['report_id'] : 0;

            $isMore = TRUE;
            $table  = '';
            $field  = 'id, consumer_id, is_send, create_time';
            switch ($type) {
                case "weight":          //体重
                    $table = 't_weight_report';
                    $field .= ', record_date, is_print ';
                    break;
                case "risk":
                    $table = 't_risk_screening_result';
                    break;
                case "ffq":
                    $table = 't_ffq_questionnaire_result';
                    $field .= ', pregnancy_state, is_print';
                    break;
                case "gdm":
                    $table = 't_log_intervention';
                    $field .= ', pregnancy_state, extra_type, is_print';
                    break;
                case "blood":
                    $table = 't_blood_report';
                    $field .= ', record_date, is_print';
                    break;
                case "accurate":
                    $table = 't_food_accurate';
                    $field .= ', channel_type, is_print';
                    break;
            }

            if ( !$table) {
                print_r('type is invalid!');
                exit();
            }

            while ($isMore) {
                $sql = "select " . $field . " from " . $table . " 
                where id > " . $lastId . " and " . $tSql . " order by id limit " . $limit;
                $res = $model->queryBySql($sql);
                if (count($res) < $limit) $isMore = FALSE;

                foreach ($res as $r) {
                    if ( !empty($r['pregnancy_state'])) {
                        if (isset($r['extra_type'])) {
                            if ($r['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
                                if ($r['extra_type'] == 0) {
                                    $type = 'gdm';
                                } else {
                                    $type = 'dietary';
                                }
                            } else {
                                $type = 'pregnancy_evaluation';
                            }
                        } else {
                            if ($r['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
                                $type = 'ffq';
                            } else {
                                $type = 'pregnancy_ffq';
                            }
                        }
                    }
                    if (isset($r['channel_type']) && $r['channel_type'] == 1) $type = 'gdm_accurate';

                    $item       = [
                        'consumer_id' => $r['consumer_id'],
                        'report_id'   => $r['id'],
                        'report_date' => !empty($r['report_date']) ? $r['report_date'] : date('Y-m-d', strtotime($r['create_time'])),
                        'type'        => $type,
                        'is_send'     => $r['is_send'],
                        'is_print'    => isset($r['is_print']) ? $r['is_print'] : 0,
                        'is_delete'   => !empty($r['is_delete']) ? $r['is_delete'] : 0,
                        'create_time' => $r['create_time']
                    ];
                    $existWhere = [
                        'consumer_id' => $r['consumer_id'],
                        'report_id'   => $r['id'],
                        'type'        => $type
                    ];
                    if ($model->queryCommon($repTab, $existWhere, 'id')) {
                        continue;
                    }

                    $model->insertCommon($repTab, $item);
                    $lastId = $r['id'];
                }
                sleep(3);
            }

            print_r('success: ' . $lastId);
            exit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }


    /**
     * 初始化用户胎次数据
     */
    public function initConsumerBirth(Request $request)
    {
        try {
            $consumerId = $request->get('consumerId', 0);

            $model         = new Weixin();
            $consumerTable = 't_wx_consumer_info';
            $deliveryTable = 't_delivery_result';
            $babyTable     = 't_delivery_baby_info';
            $limit         = 500;

            //REDIS记录上次更新位置，增量更新
            $redis    = RedisManager::getRedisConn();
            $redisKey = 'consumer:init:birth:index';
            $gapId    = $redis->get($redisKey) ? $redis->get($redisKey) : 0;

            $isMore        = TRUE;
            $consumerField = 'id, last_menstrual, pregnancy_state';
            while ($isMore) {
                $sql = "select {$consumerField} from {$consumerTable} where is_delete = 0 ";
                if ($consumerId) {
                    $sql .= " and id = {$consumerId} ";
                } else {
                    $sql .= " and id > {$gapId} order by id limit {$limit} ";
                }

                $consumerArr = $model->queryBySql($sql);

                foreach ($consumerArr as $row) {
                    Db::startTrans();
                    $deliveryWhere    = [
                        'consumer_id' => $row['id'],
                        'is_delete'   => 0
                    ];
                    $lastDeliveryDate = '';
                    $lastDeliveryId   = 0;
                    $deliveryRes      = $model->queryCommonsOrder($deliveryTable, $deliveryWhere, 'id, delivery_time', 'delivery_time desc');
                    foreach ($deliveryRes as $d) {
                        $this->rewriteConsumerData($row['id'], $d['id'], $d['delivery_time']);

                        if ( !$lastDeliveryDate) {
                            $lastDeliveryId   = $d['id'];
                            $lastDeliveryDate = $d['delivery_time'];
                        }
                    }

                    if ($row['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {              //孕期
                        if ( !$lastDeliveryDate || $lastDeliveryDate < $row['last_menstrual']) {             //添加新的胎次记录
                            $deItem     = [
                                'consumer_id'    => $row['id'],
                                'is_born'        => 0,
                                'pregnancy_date' => $row['last_menstrual'],
                                'delivery_total' => 1
                            ];
                            $deliveryId = $model->insertCommon($deliveryTable, $deItem);
                            if ($deliveryId) $this->rewriteConsumerData($row['id'], $deliveryId, date('Y-m-d'), TRUE);
                        } else if ($lastDeliveryId) {                          //拆分胎次记录
                            $this->rewriteConsumerData($row['id'], $lastDeliveryId, date('Y-m-d'), TRUE);
                        }
                    }
                    Db::commit();
                    if ( !$consumerId) $redis->set($redisKey, $row['id']);
                    print_r($row['id'] . "\n");
                }
                sleep(3);
                if (count($consumerArr) < $limit) $isMore = FALSE;
            }

            print_r('success');
            exit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();
            print_r($e->getMessage());
        }
    }

    /**
     * 更新用户数据表（按胎次）
     */
    private function rewriteConsumerData($consumerId = 0, $birthId = 0, $gapDate = '', $isZero = FALSE)
    {
        try {
            if ( !$consumerId || !$birthId || !$gapDate) return FALSE;

            $tabArr = [
                ['tab' => 't_answer', 'gapCol' => ''],
                ['tab' => 't_answer_log', 'gapCol' => ''],
                ['tab' => 't_biochemical_results', 'gapCol' => ''],
                ['tab' => 't_blood_report', 'gapCol' => ''],
                ['tab' => 't_blood_report_detail', 'gapCol' => ''],
                ['tab' => 't_blood_sugar_statistic', 'gapCol' => ''],
                ['tab' => 't_clinical_diagnose', 'gapCol' => ''],
                ['tab' => 't_consumer_blood_pressure_record', 'gapCol' => ''],
                ['tab' => 't_consumer_evaluation_result', 'gapCol' => ''],
                ['tab' => 't_consumer_illness', 'gapCol' => ''],
                ['tab' => 't_consumer_pregnancy_weight', 'gapCol' => ''],
                ['tab' => 't_consumer_report_analyze', 'gapCol' => ''],
                ['tab' => 't_consumer_report_record', 'gapCol' => ''],
                ['tab' => 't_consumer_warning', 'gapCol' => ''],
                ['tab' => 't_consumer_weight', 'gapCol' => ''],
                ['tab' => 't_doctor_operation_record', 'gapCol' => ''],
                ['tab' => 't_ffq_questionnaire_answer', 'gapCol' => ''],
                ['tab' => 't_ffq_questionnaire_result', 'gapCol' => ''],
                ['tab' => 't_food_accurate', 'gapCol' => ''],
                ['tab' => 't_hospital_store_click_log', 'gapCol' => ''],
                ['tab' => 't_log_accurate', 'gapCol' => ''],
                ['tab' => 't_log_blood_sugar', 'gapCol' => ''],
                ['tab' => 't_log_choose_food', 'gapCol' => ''],
                ['tab' => 't_log_choose_medicine', 'gapCol' => ''],
                ['tab' => 't_log_consumer_warning', 'gapCol' => ''],
                ['tab' => 't_log_evaluation_reject', 'gapCol' => ''],
                ['tab' => 't_log_group', 'gapCol' => ''],
                ['tab' => 't_log_intervention', 'gapCol' => ''],
                ['tab' => 't_log_print', 'gapCol' => ''],
                ['tab' => 't_log_warning_push', 'gapCol' => ''],
                ['tab' => 't_log_weight_doctor_operate', 'gapCol' => ''],
                ['tab' => 't_log_weight_method', 'gapCol' => ''],
                ['tab' => 't_message_center', 'gapCol' => ''],
                ['tab' => 't_pregnancy_screening_result', 'gapCol' => ''],
                ['tab' => 't_record_category_time', 'gapCol' => ''],
                ['tab' => 't_risk_screening_answer', 'gapCol' => ''],
                ['tab' => 't_risk_screening_illness', 'gapCol' => ''],
                ['tab' => 't_risk_screening_result', 'gapCol' => ''],
                ['tab' => 't_screening_standard_record', 'gapCol' => ''],
                ['tab' => 't_standard_record', 'gapCol' => ''],
                ['tab' => 't_standard_record_info', 'gapCol' => ''],
                ['tab' => 't_user_kcal_summary', 'gapCol' => ''],
                ['tab' => 't_user_record_result', 'gapCol' => ''],
                ['tab' => 't_weight_report', 'gapCol' => ''],
                ['tab' => 't_consumer_visit', 'gapCol' => ''],
                ['tab' => 't_consumer_visit_record', 'gapCol' => ''],
            ];

            $model = new Weixin();
            $where = [
                ['consumer_id', '=', $consumerId],
                ['create_time', '<=', $gapDate]
            ];
            if ($isZero) $where[] = ['delivery_id', '=', 0];
            $set = ['delivery_id' => $birthId];
            foreach ($tabArr as $row) {
                $model->updateCommon($row['tab'], $where, $set);
            }

            print_r('success');
            exit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }
}