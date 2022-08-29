<?php

namespace app\doctor\model;

use think\Db;

class MedicalCommunityRecordModel
{
    /**
     * 医院医共体信息
     */
    protected $table = 't_hospital_medical_community_record';

    /**
     * 医共体列表
     */
    public function getCommunityRecord(array $where, $field = '*', $page = 1, $pageSize = 10, $orderBy = 'create_time desc')
    {
        $db = Db::name($this->table)->where($where);

        $counts = $db->count();

        $list = $db->field($field)->order($orderBy)->paginate($pageSize, FALSE, ['page' => $page]);

        return ['list' => $list, 'counts' => $counts];
    }
}