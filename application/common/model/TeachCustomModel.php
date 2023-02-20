<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachCustomModel extends Model
{
    protected $table = 't_pregnant_teach_consumer_custom';

    public function item($where, $field = '*')
    {
        if ( !$where) return [];

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->find();
    }

    public function lists($where, $field = '*')
    {
        if ( !$where) return [];

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->select();
    }

    public function findCurrentSchema($hospitalId, $consumerId, $birthId = NULL, $date = NULL)
    {
        if ( !$hospitalId || !$consumerId) return 0;

        if ( !$date) $date = date('Y-m-d');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $sql = "select schema_id from {$this->table} 
                where status = 0 and consumer_id = {$consumerId} and delivery_id = {$birthId} and hospital_id = {$hospitalId} 
                and (date >= '{$date}' or date <= '{$date}') order by create_time desc limit 1";

        $res = $this->query($sql);

        return $res ? $res[0]['schema_id'] : 0;
    }
}