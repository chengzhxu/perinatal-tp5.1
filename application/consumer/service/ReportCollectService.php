<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use app\utils\Constant;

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
}