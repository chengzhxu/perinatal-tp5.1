<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachHospitalModel extends Model
{
    protected $table = 't_pregnant_teach_hospital';

    public function checkHospitalFlag($hospitalId = 0)
    {
        if ( !$hospitalId) return FALSE;

        $where = [
            ['hospital_id', '=', $hospitalId],
            ['status', '=', 1],
            ['cutoff_time', '>=', date('Y-m-d H:i:s')]
        ];
        if (Db::name($this->table)->where($where)->field('id')->find()) return TRUE;

        return FALSE;
    }
}