<?php

namespace app\consumer\service;

use app\common\model\Weixin;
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
            if ( !$consumerId) return FALSE;

            $isSend   = isset($opParams['isSend']) ? $opParams['isSend'] : -1;
            $isPrint  = isset($opParams['isPrint']) ? $opParams['isPrint'] : -1;
            $isDelete = isset($opParams['isDelete']) ? $opParams['isDelete'] : -1;
            $isSave   = isset($opParams['isSave']) ? $opParams['isSave'] : -1;
            $sender   = isset($opParams['sender']) ? $opParams['sender'] : NULL;

            $model     = new Weixin();
            $pregnancy = Constant::PREGNANCY_STATE;
            $field     = 'id, consumer_id, delivery_id, is_send, create_time ';
            $whereSql  = " where consumer_id = {$consumerId} and is_delete = 0 ";

            $tabArr = [
                [
                    'tab'  => 't_weight_report',
                    'col'  => ', record_date, is_print, is_save, sender, current_gestational_week, current_group',
                    'type' => 'weight',
//                    'extension' => ['current_group', 'current_gestational_week']
                ],
                [
                    'tab'  => 't_risk_screening_result',
                    'col'  => ', sender, group_label, is_audio',
                    'type' => 'risk',
//                    'extension' => ['group_label']
                ],
                [
                    'tab'  => 't_ffq_questionnaire_result',
                    'col'  => ', is_print, is_save, sender, current_gestational_week, pregnancy_state, operation_token, edition_record, state',
                    'type' => 'ffq',
//                    'extension' => ['current_gestational_week', 'pregnancy_state', 'operation_token']
                ],
                [
                    'tab'  => 't_log_intervention',
                    'col'  => ', is_print, doctor_id sender, current_group, current_gestational_week, pregnancy_state, extra_type',
                    'type' => 'gdm',
//                    'where'     => " and pregnancy_state = '" . $pregnancy[1] . "' and extra_type = 0 ",
//                    'extension' => ['current_group', 'current_gestational_week', 'pregnancy_state', 'extra_type']
                ],
                [
                    'tab'  => 't_blood_report',
                    'col'  => ', record_date, is_print, is_save, sender, pregnancy_state, current_gestational_week',
                    'type' => 'blood',
//                    'extension' => ['current_gestational_week', 'pregnancy_state']
                ],
                [
                    'tab'  => 't_food_accurate',
                    'col'  => ', is_print, is_save, sender, current_gestational_week, current_group, channel_type, edition_record',
                    'type' => 'accurate',
//                    'extension' => ['current_gestational_week', 'current_group', 'channel_type']
                ],
            ];

            foreach ($tabArr as $row) {
                $tabName = $row['tab'];
                $clos    = $field . $row['col'];
                $type    = $row['type'];

                if ($reportType && $reportType != $type) continue;

                $newWhere = $whereSql;

                if ($reportType && $reportId) {
                    if ($reportType != $type) continue;
                    $newWhere .= " and id = " . $reportId;
                }

                if ( !empty($row['where'])) $newWhere .= $row['where'];

                $sql       = "select {$clos} from {$tabName} {$newWhere} order by id desc";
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
                    if ( !$type) {
                        $type = $row['type'];
                        continue;
                    }

                    $cpWhere = [
                        'consumer_id' => $consumerId,
                        'report_id'   => $report['id'],
                        'type'        => $type
                    ];

                    $cpRes = $model->queryCommon($this->table, $cpWhere, '*');
                    if ($cpRes) {
                        $cpSet       = [];
                        $cpExtension = !empty($cpRes['extension']) ? json_decode($cpRes['extension'], TRUE) : [];
                        if ($cpRes['delivery_id'] !== $report['delivery_id']) $cpSet['delivery_id'] = $report['delivery_id'];
                        if ($isSend >= 0 && $cpRes['is_send'] !== $isSend) $cpSet['is_send'] = $isSend;
                        if ($isPrint >= 0 && $cpRes['is_print'] !== $isPrint) $cpSet['is_print'] = $isPrint;
                        if ($isDelete >= 0 && $cpRes['is_delete'] !== $isDelete) $cpSet['is_delete'] = $isDelete;
                        if ($isSave >= 0 && $cpRes['is_save'] !== $isSave) $cpSet['is_save'] = $isSave;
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

                        $cpData = [
                            'consumer_id' => $consumerId,
                            'delivery_id' => $report['delivery_id'],
                            'report_id'   => $report['id'],
                            'type'        => $type,
                            'report_date' => !empty($report['report_date']) ? $report['report_date'] : date('Y-m-d', strtotime($report['create_time'])),
                            'is_send'     => $report['is_send'],
                            'doctor_id'   => $report['sender'],
                            'is_print'    => isset($report['is_print']) ? $report['is_print'] : 0,
                            'is_save'     => isset($report['is_save']) ? $report['is_save'] : -1,
                            'is_delete'   => !empty($report['is_delete']) ? $report['is_delete'] : 0,
                            'create_time' => $report['create_time'],
                            'extension'   => json_encode($report, JSON_UNESCAPED_UNICODE)
                        ];
                        $model->insertCommon($this->table, $cpData);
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
    public function fetchReportListByDelivery(array $params, $isSend = TRUE)
    {
        try {
            if (empty($params['consumerId'])) return [];

            $deliveryId = !empty($params['deliveryId']) ? $params['deliveryId'] : findConsumerLastDeliveryId($params['consumerId']);
            $page       = !empty($params['page']) ? $params['page'] : 1;
            $pageSize   = !empty($params['pageSize']) ? $params['pageSize'] : 20;

            $field = "report.report_id reportId, report.type reportType, report.report_date reportDate, report.is_send isSend,
                    report.is_print isPrint, outpatient.outpatient_name outpatientName, doctorInfo.real_name doctorName,
                    report.extension, report.is_save isSave, 
                    case report.type 
                    when 'weight' then '孕期体重增长干预报告' 
                    when 'risk' then '营养高危因素筛查报告' 
                    when 'pregnancyEvaluation' then '孕前营养高危因素筛查' 
                    when 'gdm' then 'GDM筛查及管理报告' 
                    when 'ffq' then '孕期营养及生活方式快速评估（FFQ等）报告' 
                    when 'pregnancyFfq' then '孕前营养评估' 
                    when 'blood' then '血糖预防报告' 
                    when 'accurate' then '孕期营养及生活方式评估（24小时膳食回顾法等）报告' 
                    when 'gdmAccurate' then 'GDM孕期营养评估报告（24小时膳食回顾法）' 
                    when 'dietaryGuidanceReport' then '膳食指导报告列表' 
                    else '' end as reportTypeName";
            $where = [
                'report.consumer_id' => $params['consumerId'],
                'report.delivery_id' => $deliveryId,
                'report.is_delete'   => 0,
            ];
            if ( !$isSend) $where['report.is_send'] = 0;
            if ( !empty($params['type'])) $where['report.type'] = $params['type'];

            $result = Db::name('t_common_consumer_report')
                ->alias('report')
                ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = report.doctor_id', 'left')
                ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0', 'left')
                ->where($where)
                ->field($field)
                ->order('report.report_date desc, report.create_time desc')
                ->paginate($pageSize, FALSE, ['page' => $page]);

            $objRes = $result->toArray();
            if ( !$objRes) return [];

            $page = [
                'page'      => $objRes['current_page'],
                'pageSize'  => $objRes['per_page'],
                'total'     => $objRes['total'],
                'totalPage' => $objRes['last_page'],
            ];
            foreach ($objRes['data'] as &$row) {
                if ($row['reportType'] == 'ffq' || $row['reportType'] == 'pregnancyFfq') {
                    $extension    = !empty($row['extension']) ? json_decode($row['extension'], TRUE) : [];
                    $row['state'] = !empty($extension['state']) ? $extension['state'] : 1;
                }
            }

            return ['page' => $page, 'data' => $objRes['data']];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }


    public function syncReportAttribute($consumerId = 0)
    {
        try {
            $tabArr = [
//                'weight'   => 't_weight_report',
//                'pregnancyFfq' => 't_ffq_questionnaire_result',
//                'blood'    => 't_blood_report',
//                'accurate' => 't_food_accurate',
            ];

            $model = new Weixin();

            $sql = "select id, report_id, type, extension from " . $this->table . " where type = 'pregnancyFfq'";
            if ($consumerId) $sql .= " and consumer_id = {$consumerId} ";
            $reports = $model->queryBySql($sql);

            foreach ($reports as $report) {
                $reportId = $report['report_id'];

                $tab = !empty($tabArr[$report['type']]) ? $tabArr[$report['type']] : '';
                if ( !$tab) continue;

                $item = $model->queryCommon($tab, ['id' => $reportId], 'state');
                if ( !$item) continue;

                $extension          = !empty($report['extension']) ? json_decode($report['extension'], TRUE) : [];
                $extension['state'] = $item['state'];

                $model->updateCommon($this->table, ['id' => $report['id']], ['extension' => json_encode($extension, JSON_UNESCAPED_UNICODE)]);
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return $e->getMessage();
        }
    }
}