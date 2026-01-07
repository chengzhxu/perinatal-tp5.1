<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

class VisitGroupHospitalModel extends Model
{
    protected $table = 't_group_visit_hospital';

    const STATUS_ON = 1;
    const STATUS_OFF = 0;

    public function getSurplusCount($hospitalId = 0)
    {
        if ( !$hospitalId) return 0;

        $where = ['hospital_id' => $hospitalId];

        $row = Db::name($this->table)
            ->where($where)
            ->field('total_count, use_count, is_enable')
            ->find();

        if ($row) {
            if ($row['is_enable'] == self::STATUS_OFF) return 0;

            return $row['total_count'] > $row['use_count'] ? $row['total_count'] - $row['use_count'] : 0;
        }

        $totalCount = config('app.hospital_group_visit_total_count');
        $data       = [
            'hospital_id' => $hospitalId,
            'total_count' => $totalCount,
            'is_enable'   => 1
        ];
        Db::name($this->table)->insertGetId($data);

        return $totalCount;
    }

    public function subSurplusCount($hospitalId = 0)
    {
        if ( !$hospitalId) return FALSE;

        $where = ['hospital_id' => $hospitalId, 'is_enable' => self::STATUS_ON];
        $row   = Db::name($this->table)
            ->where($where)
            ->field('id, use_count')
            ->find();

        if ($row) {
            $set = ['use_count' => $row['use_count'] + 1];

            return Db::name($this->table)->where(['id' => $row['id']])->update($set);
        }

        return TRUE;
    }
}