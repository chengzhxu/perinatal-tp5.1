<?php

namespace app\common\model;

use think\Db;
use think\Model;

class LogHandleModel extends Model
{

    public static function logView($type = '', $id = 0, $doctorId = 0, $consumerId = 0, $deliveryId = NULL)
    {
        if ( !$type || !$id || !$doctorId || !$consumerId) return FALSE;

        if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);

        $data = [
            'report_type' => $type,
            'report_id'   => $id,
            'consumer_id' => $consumerId,
            'delivery_id' => $deliveryId,
            'doctor_id'   => $doctorId
        ];

        return Db::table('t_log_view')->insertGetId($data);
    }

    public static function weight($warningId = 0, $gestationalWeek = '', $doctorId = 0, $consumerId = 0, $deliveryId = NULL)
    {
        if ( !$warningId || !$gestationalWeek || !$doctorId || !$consumerId) return FALSE;

        if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);

        $data = [
            'warning_id'       => $warningId,
            'gestational_week' => $gestationalWeek,
            'consumer_id'      => $consumerId,
            'delivery_id'      => $deliveryId,
            'doctor_id'        => $doctorId,
            'handle_date'      => date('Y-m-d')
        ];

        return Db::table('t_log_weight_handle')->insertGetId($data);
    }
}