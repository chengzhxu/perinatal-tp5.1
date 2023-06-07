<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

class VisitGroupModel extends Model
{
    protected $table = 't_group_visit_record';

    public function addData($data)
    {
        if ( !$data) return FALSE;

        return Db::name($this->table)->insertGetId($data);
    }


    public function getSurplusDayNum($hospitalId = 0)
    {
        if ( !$hospitalId) return 0;

        $where = ['hospital_id' => $hospitalId];

        $sendNum = Db::name($this->table)->where($where)->sum('send_count');

        $maxCount = config('app.hospital_group_visit_day_num');

        return $maxCount - $sendNum;
    }

}