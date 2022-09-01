<?php

namespace app\doctor\model;

use think\Db;

class MedicalCommunityRecordModel
{
    /**
     * 医院医共体信息
     */
    protected $table = 't_hospital_medical_community_record';

    //医共体状态
    const MEDICAL_COMMUNITY_STATUS_CLOSE = 0;           //关闭
    const MEDICAL_COMMUNITY_STATUS_OPEN = 1;            //开启

    /**
     * 医共体列表
     */
    public function getCommunityRecord(array $where, $field = '*', $page = 1, $pageSize = 10, $orderBy = 'create_time desc')
    {
        $counts = Db::table($this->table)->where($where)->count();

        $list = Db::table($this->table)->where($where)->field($field)->order($orderBy)->page($page, $pageSize)->select();

        return ['list' => $list, 'counts' => $counts];
    }
}