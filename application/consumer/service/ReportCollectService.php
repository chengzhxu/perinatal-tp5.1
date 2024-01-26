<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use app\common\service\BloodSugarService;
use app\common\service\DeliveryService;
use app\common\service\SignService;
use app\utils\BaseUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use think\Db;
use think\facade\Log;

class ReportCollectService
{
    /**
     * 用户报表汇总
     */
    protected $table = 't_common_consumer_report';

    public function syncReport($consumerId, $reportId, $type, $params = [], $extension = [])
    {
        $this->collectReportByConsumer($consumerId, $type, $reportId, $params, $extension);
    }


    /**
     * 汇总用户报表
     */
    public function collectReportByConsumer($consumerId = 0, $reportType = '', $reportId = 0, $opParams = [], $extensionParams = [])
    {
        try {
            if (!$consumerId) return FALSE;

            $isSend = isset($opParams['isSend']) ? $opParams['isSend'] : -1;
            $isPrint = isset($opParams['isPrint']) ? $opParams['isPrint'] : -1;
            $isDelete = isset($opParams['isDelete']) ? $opParams['isDelete'] : -1;
            $isSave = isset($opParams['isSave']) ? $opParams['isSave'] : -1;
            $sender = isset($opParams['sender']) ? $opParams['sender'] : NULL;

            $model = new Weixin();
            $pregnancy = Constant::PREGNANCY_STATE;
            $field = 'id, consumer_id, is_send, create_time ';
            $whereSql = " where consumer_id = {$consumerId} and is_delete = 0 ";

            $tabArr = [
                [
                    'tab' => 't_weight_report',
                    'col' => ', delivery_id, record_date, is_print, is_save, sender, current_gestational_week, current_group, saver',
                    'type' => 'weight',
                ],
                [
                    'tab' => 't_risk_screening_result',
                    'col' => ', delivery_id, sender, is_save, is_print, group_label, is_audio',
                    'type' => 'risk',
                ],
                [
                    'tab' => 't_ffq_questionnaire_result',
                    'col' => ', delivery_id, is_print, is_save, sender, current_gestational_week, pregnancy_state, operation_token, edition_record, state, saver',
                    'type' => 'ffq',
                ],
                [
                    'tab' => 't_log_intervention',
                    'col' => ', delivery_id, is_print, is_save, doctor_id sender, current_group, current_gestational_week, pregnancy_state, extra_type',
                    'type' => 'gdm',
                ],
                [
                    'tab' => 't_blood_report',
                    'col' => ', delivery_id, record_date, is_print, is_save, sender, pregnancy_state, current_gestational_week',
                    'type' => 'blood',
                ],
                [
                    'tab' => 't_food_accurate',
                    'col' => ', delivery_id, is_print, is_save, sender, current_gestational_week, current_group, channel_type, edition_record, saver',
                    'type' => 'accurate',
                ],
                [
                    'tab' => 't_lose_weight_report',
                    'col' => ', is_print, is_save, doctor_id sender',
                    'type' => 'lose_weight',
                ],
            ];

            foreach ($tabArr as $row) {
                $tabName = $row['tab'];
                $clos = $field . $row['col'];
                $type = $row['type'];

                if ($reportType && $reportType != $type) continue;

                $newWhere = $whereSql;

                if ($reportType && $reportId) {
                    if ($reportType != $type) continue;
                    $newWhere .= " and id = " . $reportId;
                }

                if (!empty($row['where'])) $newWhere .= $row['where'];

                $sql = "select {$clos} from {$tabName} {$newWhere} order by id desc";
                $reportRes = $model->queryBySql($sql);
                foreach ($reportRes as $report) {
                    if ($type == 'gdm') {
                        $type = '';
                        if ($report['pregnancy_state'] == $pregnancy[1]) {
                            if ($report['extra_type'] === 0) $type = 'gdm';
                            if ($report['extra_type'] === 1) $type = 'dietaryGuidanceReport';
                        }
                        if ($report['pregnancy_state'] == $pregnancy[0]) $type = 'pregnancyEvaluation';
                    }
                    if ($type == 'ffq') {
                        $type = '';
                        if ($report['pregnancy_state'] == $pregnancy[0]) $type = 'pregnancyFfq';
                        if ($report['pregnancy_state'] == $pregnancy[1]) $type = 'ffq';
                    }
                    if ($type == 'accurate') {
                        $type = '';
                        if ($report['channel_type'] == 0) $type = 'accurate';
                        if ($report['channel_type'] == 1) $type = 'gdmAccurate';
                    }
                    if (!$type) {
                        $type = $row['type'];
                        continue;
                    }

                    $cpWhere = [
                        'consumer_id' => $consumerId,
                        'report_id' => $report['id'],
                        'type' => $type
                    ];

                    $cpRes = $model->queryCommon($this->table, $cpWhere, '*');
                    if ($cpRes) {
                        $cpSet = [];
                        $cpExtension = !empty($cpRes['extension']) ? json_decode($cpRes['extension'], TRUE) : [];
                        if ($cpRes['delivery_id'] !== $report['delivery_id']) $cpSet['delivery_id'] = $report['delivery_id'];
                        if ($isSend >= 0 && $cpRes['is_send'] !== $isSend) $cpSet['is_send'] = $isSend;
                        if ($isPrint >= 0 && $cpRes['is_print'] !== $isPrint) $cpSet['is_print'] = $isPrint;
                        if ($isDelete >= 0 && $cpRes['is_delete'] !== $isDelete) $cpSet['is_delete'] = $isDelete;
                        if ($isSave >= 0 && $cpRes['is_save'] !== $isSave) $cpSet['is_save'] = $isSave;
                        if (!$cpRes['doctor_id'] && !empty($report['saver'])) $cpSet['doctor_id'] = $report['saver'];
                        if ($sender && $cpRes['doctor_id'] !== $sender) $cpSet['doctor_id'] = $sender;
                        if ($extensionParams) {
                            foreach ($extensionParams as $ek => $ev) {
                                $cpExtension[$ek] = $ev;
                            }
                            $cpSet['extension'] = json_encode($cpExtension, JSON_UNESCAPED_UNICODE);
                        }

                        if ($cpSet) $model->updateCommon($this->table, ['id' => $cpRes['id']], $cpSet);
                    } else {
//                        $ext = [];
//                        if ($extension) {
//                            foreach ($report as $k => $v) {
//                                if (in_array($k, $extension)) $ext[$k] = $v;
//                            }
//                        }

                        $doctorId = !empty($report['sender']) ? $report['sender'] : (!empty($report['saver']) ? $report['saver'] : 0);
                        $cpData = [
                            'consumer_id' => $consumerId,
                            'delivery_id' => empty($report['delivery_id']) ? 0 : $report['delivery_id'],
                            'report_id' => $report['id'],
                            'type' => $type,
                            'report_date' => !empty($report['report_date']) ? $report['report_date'] : date('Y-m-d', strtotime($report['create_time'])),
                            'is_send' => $report['is_send'],
                            'doctor_id' => $doctorId,
                            'is_print' => isset($report['is_print']) ? $report['is_print'] : 0,
                            'is_save' => isset($report['is_save']) ? $report['is_save'] : -1,
                            'is_delete' => !empty($report['is_delete']) ? $report['is_delete'] : 0,
                            'create_time' => $report['create_time'],
                            'extension' => json_encode($report, JSON_UNESCAPED_UNICODE)
                        ];
                        $model->insertCommon($this->table, $cpData);
                    }

                    if ($isSend >= 0) {
                        $logSend = [
                            'report_type' => $type,
                            'consumer_id' => $consumerId,
                            'delivery_id' => empty($report['delivery_id']) ? 0 : $report['delivery_id'],
                            'doctor_id' => $sender,
                            'report_id' => $report['id']
                        ];
                        $model->insertCommon('t_log_send', $logSend);
                    }

                    $type = $row['type'];
                }
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }


    /**
     * 获取指定胎次报告
     */
    public function fetchReportListByDelivery(array $params, $isSend = FALSE)
    {
        try {
            if (empty($params['consumerId'])) return [];

            $deliveryId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
                ? $params['deliveryId'] : findConsumerLastDeliveryId($params['consumerId']);

            $page = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;
            $status = !empty($params['status']) ? $params['status'] : 0;              //0:全部；1：已处理；2：未处理

            list($pregnancyDate, $deliveryDate) = (new DeliveryService())->findDeliveryCycle($deliveryId);

            $field = "report.report_id reportId, report.type reportType, report.report_date reportDate, report.is_send isSend,
                    report.is_print isPrint, outpatient.outpatient_name outpatientName, doctorInfo.real_name doctorName,
                    report.extension, report.is_save isSave, 
                    case report.type 
                    when 'weight' then '孕期体重增长干预指导' 
                    when 'risk' then '营养风险筛查及干预指导' 
                    when 'pregnancyEvaluation' then '孕前营养风险筛查及干预指导' 
                    when 'gdm' then 'GDM风险筛查及干预指导' 
                    when 'ffq' then 'FFQ-营养评估及干预指导' 
                    when 'pregnancyFfq' then '孕前营养评估' 
                    when 'blood' then '血糖预防报告' 
                    when 'accurate' then '24小时膳食回顾法-营养评估及干预指导' 
                    when 'gdmAccurate' then '24小时膳食回顾法-GDM患者营养评估及干预指导' 
                    when 'dietaryGuidanceReport' then '膳食指导报告列表' 
                    when 'loseWeight' then '医学减重食谱' 
                    else '' end as reportTypeName";
            $where = [
                ['report.consumer_id', '=', $params['consumerId']],
                ['report.delivery_id', '=', $deliveryId],
                ['report.is_delete', '=', 0],
            ];
            if ($isSend) {            //妈妈端
                $where[] = ['report.is_send', '=', 1];
            } else {                    //医生端 - 过滤驳回
                $stateSql = "select id from " . $this->table . " where delivery_id = {$deliveryId} 
                and is_delete = 0 and JSON_CONTAINS(extension, '2','$.state')";
                $stateRes = Db::name('config')->query($stateSql);
                $stateIdArr = $stateRes ? array_column($stateRes, 'id') : [];
                if ($stateIdArr) $where[] = ['report.id', 'not in', $stateIdArr];
            }
            if (!empty($params['type'])) $where[] = ['report.type', '=', $params['type']];
            $raw = '1 = 1';
            switch ($status) {
                case 1:             //已处理
                    $raw = 'report.is_send = 1 or report.is_print = 1 or report.is_save = 1';
                    break;
                case 2:             //未处理
                    $raw = 'report.is_send = 0 and report.is_print = 0 and report.is_save = 0';
                    break;
            }

            $result = Db::name($this->table)
                ->alias('report')
                ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = report.doctor_id', 'left')
                ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0', 'left')
                ->where($where)
                ->whereRaw($raw)
                ->field($field)
                ->order('report.report_date desc, report.create_time desc')
                ->paginate($pageSize, FALSE, ['page' => $page]);

            $objRes = $result->toArray();
            if (!$objRes) return [];

            $page = [
                'page' => $objRes['current_page'],
                'pageSize' => $objRes['per_page'],
                'total' => $objRes['total'],
                'totalPage' => $objRes['last_page'],
            ];
            $saverArr = [];
            $saverRes = [];
            foreach ($objRes['data'] as &$row) {
                $extension = !empty($row['extension']) ? json_decode($row['extension'], TRUE) : [];
                if ($row['reportType'] == 'ffq' || $row['reportType'] == 'pregnancyFfq') {
                    $row['state'] = !empty($extension['state']) ? $extension['state'] : 1;
                }
                if (!empty($extension['saver'])) {
                    $row['saver'] = $extension['saver'];
                    if (!in_array($extension['saver'], $saverArr)) $saverArr[] = $extension['saver'];
                }

                $isOver = 0;
                if ($pregnancyDate && $row['reportDate'] < $pregnancyDate) $isOver = 1;
                if ($deliveryDate && $row['reportDate'] > $deliveryDate) $isOver = 1;
                $row['isOver'] = $isOver;
            }
            if ($saverArr) $saverRes = $this->fetchDocOutpatient($saverArr);
            foreach ($objRes['data'] as &$obj) {
                $saverDoctorName = '';
                $saverOutpatientName = '';
                if (!empty($obj['saver'])) {
                    $saverItem = !empty($saverRes[$obj['saver']]) ? $saverRes[$obj['saver']] : [];
                    if ($saverItem) {
                        $saverDoctorName = $saverItem['doctorName'];
                        $saverOutpatientName = $saverItem['outpatientName'];
                    }
                }
                $obj['saverDoctorName'] = $saverDoctorName;
                $obj['saverOutpatientName'] = $saverOutpatientName;
            }

            return ['page' => $page, 'data' => $objRes['data']];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }


    private function fetchDocOutpatient($doctorArr)
    {
        if (!$doctorArr) return [];
        if (is_array($doctorArr)) $doctorArr = implode(',', $doctorArr);

        $docSql = "select doctorInfo.id doctorId, doctorInfo.real_name doctorName, outpatient.outpatient_name outpatientName 
                            from t_wx_doctor_info doctorInfo 
                            left join t_outpatient outpatient on outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0 
                            where doctorInfo.id in ({$doctorArr})";
        $docRes = (new Weixin())->queryBySql($docSql);

        $return = [];
        foreach ($docRes as $row) {
            $return[$row['doctorId']]['doctorName'] = $row['doctorName'];
            $return[$row['doctorId']]['outpatientName'] = $row['outpatientName'];
        }

        return $return;
    }


    /**
     * 打印或发送报告
     */
    public function doReport(array $params, $docInfo = [])
    {
        Db::startTrans();
        try {
            if (!$docInfo) return ['code' => 710001, 'msg' => '医生信息获取失败'];
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户信息传入失败'];
            if (empty($params['reportId']) || empty($params['reportType']) || empty($params['type'])) {
                return ['code' => 710001, 'msg' => '报告参数异常'];
            }

            $deliveryId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
                ? $params['deliveryId'] : findConsumerLastDeliveryId($params['consumerId']);

            $model = new Weixin();

            $cWhere = ['report_id' => $params['reportId'], 'type' => $params['reportType'], 'is_delete' => 0];
            $cReport = $model->queryCommon($this->table, $cWhere, 'id, is_save, extension');
            if (!$cReport) ['code' => 710002, 'msg' => '没有找到对应的报告信息'];

            $sql = "select c.real_name, u.openid, c.pregnancy_state from t_wx_consumer_info c 
                    inner join t_wx_user_info u on c.user_id = u.id 
                    where u.is_delete = 0 and c.id = " . $params['consumerId'];
            $consumer = $model->queryBySql($sql);
            if (!$consumer) return ['code' => 710001, 'msg' => '未找到对应的用户信息'];
            $consumer = $consumer[0];

            $tab = '';
            $sendArr = [];
            $sendUrl = '';
            $template = '';
            $set = [];
            $cSet = [];
            $logPrint = [];
            $logSend = [];
            $sign = 0;
            $signType = '';
            $signIsOnly = 0;
            $extension = !empty($cReport['extension']) ? json_decode($cReport['extension'], TRUE) : [];

            switch ($params['reportType']) {
                case "weight":
                    if (empty($cReport['is_save'])) {
                        $set['is_save'] = $cSet['is_save'] = 1;
                        $extension['saver'] = $set['saver'] = $docInfo['id'];
                    }
                    if ($params['type'] == 1) {              //发送
                        $set['is_send'] = $cSet['is_send'] = 1;
                        $set['sender'] = $cSet['doctor_id'] = $docInfo['id'];
                        $sendArr = [
                            'first' => CommonUtil::hideFirstWord($consumer['real_name']) . "的增重指导报告已生成",
                            'keyword1' => $docInfo['hospitalName'],
                            'keyword2' => '增重指导报告',
                            'keyword3' => $docInfo['outpatientName'] . '医生',
                            'keyword4' => date('Y-m-d H:i', time()),
                        ];
                        $template = Constant::WEIGHT_REPORT_TEMPLATE;
                        $signType = 7;
                        $logSend = ['report_type' => Constant::WEIGHT];
                    } else if ($params['type'] == 2) {             //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                        $logPrint = [
                            'consumer_id' => $params['consumerId'],
                            'delivery_id' => $deliveryId,
                            'doctor_id' => $docInfo['id'],
                            'report_type' => Constant::WEIGHT,
                            'report_id' => $params['reportId'],
                        ];
                    }
                    $tab = 't_weight_report';
                    break;
                case "risk":
                    if ($params['type'] == 1) {              //发送
                        $cSet['is_send'] = $set['is_send'] = 1;
                        $set['sender'] = $cSet['doctor_id'] = $docInfo['id'];
                        $sendArr = [
                            'first' => CommonUtil::hideFirstWord($consumer['real_name']) . "的营养高危因素筛查报告已生成",
                            'keyword1' => $docInfo['hospitalName'],
                            'keyword2' => '营养高危因素筛查报告',
                            'keyword3' => $docInfo['outpatientName'] . '医生',
                            'keyword4' => date('Y-m-d H:i', time()),
                        ];
                        $template = Constant::RISK_SCREENING_TEMPLATE;
                        $signType = 3;
                        $signIsOnly = 1;
                        $logSend = ['report_type' => Constant::RISK];
                    } else if ($params['type'] == 2) {                //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                        $logPrint = [
                            'consumer_id' => $params['consumerId'],
                            'delivery_id' => $deliveryId,
                            'doctor_id' => $docInfo['id'],
                            'report_type' => Constant::RISK,
                            'report_id' => $params['reportId'],
                        ];
                    }
                    $tab = 't_risk_screening_result';
                    break;
                case "ffq":
                case "pregnancyFfq":
                    if (empty($cReport['is_save'])) {
                        $set['is_save'] = $cSet['is_save'] = 1;
                        $extension['saver'] = $set['saver'] = $docInfo['id'];
                    }
                    if ($params['type'] == 1) {              //发送
                        $cSet['is_send'] = $set['is_send'] = 1;
                        $set['sender'] = $cSet['doctor_id'] = $docInfo['id'];
                        $sendArr = [
                            'first' => CommonUtil::hideFirstWord($consumer['real_name']) . "的孕期营养评估报告已生成",
                            'keyword1' => $docInfo['hospitalName'],
                            'keyword2' => '食物频数法调查报告',
                            'keyword3' => $docInfo['outpatientName'] . '医生',
                            'keyword4' => date('Y-m-d H:i', time()),
                        ];
                        $template = Constant::DIETARY_TEMPLATE;
                        $signType = $consumer['pregnancy_state'] == Constant::PREGNANCY_STATE[0] ? 2 : 5;
                        $logSend = ['report_type' => Constant::DIETARY];
                    } else if ($params['type'] == 2) {             //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                        $logPrint = [
                            'consumer_id' => $params['consumerId'],
                            'delivery_id' => $deliveryId,
                            'doctor_id' => $docInfo['id'],
                            'report_type' => Constant::DIETARY,
                            'report_id' => $params['reportId']
                        ];
                    }
                    $tab = 't_ffq_questionnaire_result';
                    break;
                case "gdm":
                case "dietaryGuidanceReport":
                case "pregnancyEvaluation":
                    if ($params['type'] == 1) {              //发送
                        $gdmSendRes = $this->doGdm($params['reportId']);
                        if ($gdmSendRes) {
                            $cSet['is_send'] = $set['is_send'] = 1;
                            $sendArr = [
                                'first' => CommonUtil::hideFirstWord($consumer['real_name']) . "的健康报告已生成",
                                'keyword1' => $docInfo['hospitalName'],
                                'keyword2' => $gdmSendRes['keyword2'],
                                'keyword3' => $docInfo['outpatientName'] . '医生',
                                'keyword4' => date('Y-m-d H:i', time()),
                                'remark' => $gdmSendRes['remark']
                            ];
                            $sendUrl = $gdmSendRes['url'];
                            $template = Constant::HEALTH_TEMPLATE;
                        }
                        $logSend = ['report_type' => Constant::INTERVENTION];
                    } else if ($params['type'] == 2) {             //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                        $logPrint = [
                            'consumer_id' => $params['consumerId'],
                            'delivery_id' => $deliveryId,
                            'doctor_id' => $docInfo['id'],
                            'report_type' => Constant::INTERVENTION,
                            'report_id' => $params['reportId'],
                        ];
                    }
                    $tab = 't_log_intervention';
                    break;
                case "blood":
                    if ($params['type'] == 1) {              //发送
                        $set['is_send'] = $cSet['is_send'] = 1;
                        $set['sender'] = $cSet['doctor_id'] = $docInfo['id'];
                        (new BloodSugarService())->sendBloodReportMessage($consumer['real_name'], $params['reportId'],
                            $params['consumerId'], $consumer['openid']);
                        $signType = 8;
                        $logSend = ['report_type' => Constant::BLOOD];
                    } else if ($params['type'] == 2) {                //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                    }
                    $tab = 't_blood_report';
                    break;
                case "accurate":
                case "gdmAccurate":
                    if (empty($cReport['is_save'])) {
                        $set['is_save'] = $cSet['is_save'] = 1;
                        $extension['saver'] = $set['saver'] = $docInfo['id'];
                    }
                    if ($params['type'] == 1) {              //发送
                        $set['is_send'] = $cSet['is_send'] = 1;
                        $set['sender'] = $cSet['doctor_id'] = $docInfo['id'];
                        $sendArr = [
                            'first' => CommonUtil::hideFirstWord($consumer['real_name']) . "的膳食指导报告已生成",
                            'keyword1' => $docInfo['hospitalName'],
                            'keyword2' => '24小时膳食回顾法调查报告',
                            'keyword3' => $docInfo['outpatientName'] . '医生',
                            'keyword4' => date('Y-m-d H:i', time()),
                        ];
                        $template = Constant::ACCURATE_TEMPLATE;
                        $signType = 6;
                        $logSend = ['report_type' => Constant::ACCURATE];
                    } else if ($params['type'] == 2) {             //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                        $logPrint = [
                            'consumer_id' => $params['consumerId'],
                            'delivery_id' => $deliveryId,
                            'doctor_id' => $docInfo['id'],
                            'report_type' => Constant::ACCURATE,
                            'report_id' => $params['reportId'],
                        ];
                    }
                    $tab = 't_food_accurate';
                    break;
                case "lose_weight":
                    if ($params['type'] == 1) {              //发送
                        $cSet['is_send'] = $set['is_send'] = 1;
                        $sendArr = [
                            'keyword1' => $docInfo['hospitalName'],
                            'keyword2' => '医学减重食谱',
                            'keyword3' => $docInfo['outpatientName'] . '医生',
                            'keyword4' => date('Y-m-d H:i', time()),
                        ];
                        $template = Constant::WEIGHT_REPORT_TEMPLATE;
                        $signType = 9;
                        $logSend = ['report_type' => Constant::LOSE_WEIGHT];
                    } else if ($params['type'] == 2) {             //打印
                        $set['is_print'] = $cSet['is_print'] = 1;
                        $logPrint = [
                            'consumer_id' => $params['consumerId'],
                            'doctor_id' => $docInfo['id'],
                            'report_type' => Constant::LOSE_WEIGHT,
                            'report_id' => $params['reportId'],
                        ];
                    }
                    $tab = 't_lose_weight_report';
                    break;
            }

            if ($tab && $set) $model->updateCommon($tab, ['id' => $params['reportId']], $set);
            if ($cSet) {
                $cSet['extension'] = json_encode($extension, JSON_UNESCAPED_UNICODE);
                $model->updateCommon($this->table, ['id' => $cReport['id']], $cSet);
            }
            if ($logPrint) $model->insertCommon('t_log_print', $logPrint);
            if ($logSend) {
                $logSend['consumer_id'] = $params['consumerId'];
                $logSend['delivery_id'] = $deliveryId;
                $logSend['doctor_id'] = $docInfo['id'];
                $logSend['report_id'] = $params['reportId'];
                $model->insertCommon('t_log_send', $logSend);
            }
            if ($sendArr && $template) {
                $send = BaseUtil::sendInterventionInfo($sendArr, $consumer['openid'], 1, $template, $params['consumerId'], $sendUrl);
                if ($signType && !empty($send) && $send['messageId'] != '') {
                    $signService = new SignService();
                    $signService->operationSign($params['consumerId'], $params['reportId'], $signType, $sign, $send['messageId'], $signIsOnly);
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    private function doGdm($id = 0)
    {
        if (!$id) return FALSE;

        $report = (new Weixin())->queryCommon('t_log_intervention', ['id' => $id], 'consumer_id, current_group, extra_type');
        if (!$report) return FALSE;

        $url = '';
        if ($report['current_group'] == Constant::LOW_RISK_GROUP) {
            $url .= sprintf(Constant::CONSUMER_INTERVENTION_LOWER, $report['consumer_id'], $id);
        } else if ($report['current_group'] == Constant::OTHER_DISEASE_GROUP) {
            $url .= sprintf(Constant::CONSUMER_INTERVENTION_OTHER, $report['consumer_id'], $id);
        } else {
            $url .= sprintf(Constant::CONSUMER_INTERVENTION_HIGH, $report['consumer_id'], $id);
        }
        $keyword2 = 'GDM筛查及管理报告';
        $remark = '医生已为你出具了GDM筛查及管理报告，请点击查看！';
        if ($report['extra_type'] == 1) {
            $url .= '&isBeijinMaternity=1';
            $keyword2 = '膳食指导报告';
            $remark = '医生已为你出具了膳食指导报告，请点击查看！';
        }

        //TODO 发生微信模板消息

        return ['url' => $url, 'remark' => $remark, 'keyword2' => $keyword2];
    }


    public function syncReportAttribute($consumerId = 0)
    {
        try {
            $tabArr = [
                'weight' => 't_weight_report',
                'pregnancyFfq' => 't_ffq_questionnaire_result',
                'ffq' => 't_ffq_questionnaire_result',
//                'blood'    => 't_blood_report',
                'accurate' => 't_food_accurate',
                'gdmAccurate' => 't_food_accurate',
            ];

            $model = new Weixin();

            $sql = "select id, report_id, type, extension from " . $this->table . " 
                where id > 1100 and id < 1300 and type in ('pregnancyFfq', 'weight', 'ffq', 'accurate', 'gdmAccurate')";
            if ($consumerId) $sql .= " and consumer_id = {$consumerId} ";
            $reports = $model->queryBySql($sql);

            foreach ($reports as $report) {
                $reportId = $report['report_id'];

                $tab = !empty($tabArr[$report['type']]) ? $tabArr[$report['type']] : '';
                if (!$tab) continue;

                $item = $model->queryCommon($tab, ['id' => $reportId], 'saver');
                if (!$item) continue;

                $extension = !empty($report['extension']) ? json_decode($report['extension'], TRUE) : [];
                $extension['saver'] = $item['saver'];

                $model->updateCommon($this->table, ['id' => $report['id']], ['extension' => json_encode($extension, JSON_UNESCAPED_UNICODE)]);
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return $e->getMessage();
        }

        return 200;
    }

    public function fetchUnReportCount($consumerId = 0, $birthId = NULL)
    {
        if (!$consumerId) return 0;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $where = [
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId,
            'is_send' => 0,
            'is_print' => 0,
            'is_save' => 0,
            'is_delete' => 0
        ];

        return Db::table($this->table)->where($where)->count();
    }
}