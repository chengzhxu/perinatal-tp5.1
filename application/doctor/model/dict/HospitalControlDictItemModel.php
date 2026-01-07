<?php

namespace app\doctor\model\dict;

use think\Db;

class HospitalControlDictItemModel
{
    /**
     * 医院筛查/工具关闭项
     */

    protected $table = 't_hospital_control_dict_item';

    /**
     * 新增控制项
     */
    public function addData(array $data)
    {
        if ( !$data) return FALSE;

        return Db::name($this->table)->insertGetId($data);
    }

    /**
     * 获取指定控制项
     */
    public function fetchRow(array $where, $field = '*')
    {
        if ( !$where) return [];

        return Db::name($this->table)->where($where)->field($field)->find();
    }

    /**
     * 获取指定医院控制项
     */
    public function fetchRowsByHospitalId($hospitalId = 0, $field = '*')
    {
        if ( !$hospitalId) return [];

        $where = ['hospital_id' => $hospitalId];

        return Db::name($this->table)->where($where)->field($field)->select();
    }

    /**
     * 删除指定医院控制项
     */
    public function delRowsByHospitalId($hospitalId = 0)
    {
        if ( !$hospitalId) return FALSE;

        $where = ['hospital_id' => $hospitalId];

        return Db::name($this->table)->where($where)->delete();
    }
}