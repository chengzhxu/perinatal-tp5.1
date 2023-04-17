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

    public static function evaluationTime($type, $startTime, $consumerId, $endTime = NULL, $deliveryId = NULL, $opStatus = 0)
    {
        if ( !$type || !$startTime || !$consumerId) return FALSE;

        if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);
        if ( !$endTime) $endTime = date('Y-m-d H:i:s');

        $filter = [
            'consumer_id' => $consumerId,
            'delivery_id' => $deliveryId,
            'type'        => $type,
            'op_status'   => 0
        ];
        if ($opStatus) {
            Db::table('t_log_evaluation_time')->where($filter)->update(['op_status' => 1]);
        }

        $filter['begin_time'] = $startTime;
        $filter['end_time']   = $endTime;

        return Db::table('t_log_evaluation_time')->insertGetId($filter);
    }

    public static function his($hospitalId = 0, $channel = NULL, $page = NULL, $params = NULL)
    {
        if ( !$hospitalId) return FALSE;

        $data = [
            'hospital_id' => $hospitalId,
            'channel'     => $channel,
            'page'        => $page,
            'params'      => $params ? json_encode($params, JSON_UNESCAPED_UNICODE) : NULL
        ];

        return Db::table('t_his_log')->insertGetId($data);
    }

    public static function consumerUpdate($consumerId = 0, $func = NULL, $deliveryId = 0, $bConsumerInfo = NULL, $cConsumerInfo = NULL, $doctorId = 0)
    {
        if ( !$consumerId) return FALSE;

        $data = [
            'consumer_id'      => $consumerId,
            'delivery_id'      => $deliveryId,
            'doctor_id'        => $doctorId,
            'before_consumer'  => $bConsumerInfo ? json_encode($bConsumerInfo, JSON_UNESCAPED_UNICODE) : NULL,
            'current_consumer' => $cConsumerInfo ? json_encode($cConsumerInfo, JSON_UNESCAPED_UNICODE) : NULL,
            'func'             => $func
        ];

        return Db::table('t_consumer_update_log')->insertGetId($data);
    }
}