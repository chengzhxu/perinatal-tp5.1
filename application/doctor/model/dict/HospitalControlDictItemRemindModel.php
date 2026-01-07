<?php

namespace app\doctor\model\dict;

use think\Db;

class HospitalControlDictItemRemindModel
{
    /**
     * 医院筛查/工具关闭项 提醒文案
     */

    protected $table = 't_hospital_control_dict_item_remind';

    /**
     * 新增医院门诊提醒文案
     */
    public function addData(array $data)
    {
        if ( !$data) return FALSE;

        return Db::name($this->table)->insertGetId($data);
    }

    /**
     * 获取医院门诊提醒文案
     */
    public function fetchHospitalRemind($hospitalId = 0, $field = '*')
    {
        if ( !$hospitalId) return [];

        $where = ['hospital_id' => $hospitalId];

        return Db::name($this->table)->where($where)->field($field)->select();
    }

    /**
     * 获取指定医院门诊提醒文案
     */
    public function fetchRow(array $where, $field = '*', $order = 'outpatient_id desc')
    {
        if ( !$where) return [];

        return Db::name($this->table)->where($where)->field($field)->order($order)->find();
    }

    /**
     * 删除医院门诊提醒文案
     */
    public function delHospitalRemind($hospitalId = 0)
    {
        if ( !$hospitalId) return FALSE;

        $where = ['hospital_id' => $hospitalId];

        return Db::name($this->table)->where($where)->delete();
    }


}