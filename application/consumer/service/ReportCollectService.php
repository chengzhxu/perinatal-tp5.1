<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use app\utils\Constant;
use think\facade\Log;

class ReportCollectService
{
    /**
     * 用户报表汇总
     */
    protected $table = 't_common_consumer_report';

    public function syncReport($consumerId, $birthId, $reportId, $type, $isSend = 0, $isPrint = 0, $isDelete = 0, $reportDate = NULL)
    {
        if ( !$consumerId || !$reportId || !$type) return FALSE;
        if ( !$reportDate) $reportDate = date('Y-m-d');
        if ( !$birthId) $birthId = findConsumerLastDeliveryId($consumerId);

        $model = new Weixin();

        $where = [
            'consumer_id' => $consumerId,
            'report_id'   => $reportId,
            'type'        => $type
        ];
        $rep   = $model->queryCommon($this->table, $where, 'id, delivery_id');
        if ($rep) {
            $set = [];

            if ($isSend) $set['is_send'] = $isSend;
            if ($isPrint) $set['is_print'] = $isPrint;
            if ($isDelete) $set['is_delete'] = $isDelete;
            if ($birthId !== $rep['delivery_id']) $set['delivery_id'] = $birthId;

            return $set ? $model->updateCommon($this->table, ['id' => $rep['id']], $set) : FALSE;
        }

        $data = [
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId,
            'report_id'   => $reportId,
            'type'        => $type,
            'report_date' => $reportDate,
            'is_send'     => $isSend,
            'is_print'    => $isPrint,
            'is_delete'   => $isDelete
        ];

        return $model->insertCommon($this->table, $data);
    }


    /**
     * 汇总用户报表
     */
    public function collectReportByConsumer($consumerId = 0)
    {
        try {
            if ( !$consumerId) return FALSE;

            $model  = new Weixin();
            $field  = 'id, consumer_id, delivery_id, is_send, create_time ';
            $tabArr = [
                ['tab' => 't_weight_report', 'col' => ', record_date, is_print', 'type' => 'weight'],
                ['tab' => 't_risk_screening_result', 'col' => '', 'type' => 'risk'],
                ['tab' => 't_ffq_questionnaire_result', 'col' => ', is_print', 'type' => 'ffq'],
                ['tab' => 't_log_intervention', 'col' => ', is_print', 'type' => 'gdm'],
                ['tab' => 't_blood_report', 'col' => ', record_date, is_print', 'type' => 'blood'],
                ['tab' => 't_food_accurate', 'col' => ', is_print', 'type' => 'accurate'],
            ];

            foreach ($tabArr as $row) {
                $tabName = $row['tab'];
                $clos    = $field . $row['col'];
                $type    = $row['type'];

                $reportWhere = [
                    'consumer_id' => $consumerId,
                    'is_delete'   => 0
                ];
                $reportRes   = $model->queryCommonsOrder($tabName, $reportWhere, $clos, 'id asc');
                foreach ($reportRes as $report) {
                    $cpWhere = [
                        'consumer_id' => $consumerId,
                        'report_id'   => $report['id'],
                        'type'        => $type
                    ];
                    $cpRes   = $model->queryCommon($this->table, $cpWhere, 'id, delivery_id');
                    if ($cpRes && $cpRes['delivery_id'] !== $report['delivery_id']) {
                        $model->updateCommon($this->table, ['id' => $cpRes['id']], ['delivery_id' => $report['delivery_id']]);
                    } else {
                        $cpData = [
                            'consumer_id' => $consumerId,
                            'delivery_id' => $report['delivery_id'],
                            'report_id'   => $report['id'],
                            'type'        => $type,
                            'report_date' => !empty($report['report_date']) ? $report['report_date'] : date('Y-m-d', strtotime($report['create_time'])),
                            'is_send'     => $report['is_send'],
                            'is_print'    => isset($report['is_print']) ? $report['is_print'] : 0,
                            'is_delete'   => !empty($report['is_delete']) ? $report['is_delete'] : 0,
                            'create_time' => $report['create_time']
                        ];
                        $model->insertCommon($this->table, $cpData);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }
}