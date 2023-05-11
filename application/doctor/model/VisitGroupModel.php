<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

class VisitGroupModel extends Model
{
    protected $table = 't_group_visit_record';

    public function fetchList($hospitalId = 0, $doctorId = 0, $pageSi)
    {
        if ( !$doctorId) return [];

        $where = [
            'hospital_id' => $hospitalId,
            'doctor_id' => $doctorId
        ];

        $res = Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('create_time desc')
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $res;
    }
}