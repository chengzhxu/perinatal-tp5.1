<?php

namespace app\consumer\model;

use think\Db;

class ConsumerPayLogModel
{
    protected $table = 't_consumer_pay_log';

    public function fetchHospitalVip($hospitalId = 0, $consumerId = 0)
    {
        if ( !$hospitalId) return [];

        $where = [
            ['hospital_id', '=', $hospitalId],
            ['service_time', '>=', date('Y-m-d H:i:s')]
        ];
        if ($consumerId) $where[] = ['consumer_id', '=', $consumerId];

        $res = Db::name($this->table)
            ->where($where)
            ->field('consumer_id')
            ->order('service_time desc')
            ->select();

        return $res ? array_column($res, 'consumer_id') : [];
    }

    public function fetchConsumerServiceTime($hospitalId = 0, $consumerId = 0)
    {
        if ( !$hospitalId || !$consumerId) return [];

        $where = [
            ['hospital_id', '=', $hospitalId],
            ['consumer_id', '=', $consumerId],
            ['service_time', '>=', date('Y-m-d H:i:s')]
        ];

        $res = Db::name($this->table)
            ->where($where)
            ->field('service_time')
            ->order('service_time desc')
            ->find();

        return $res ? $res['service_time'] : '';
    }
}