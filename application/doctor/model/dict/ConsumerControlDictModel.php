<?php

namespace app\doctor\model\dict;

use think\Db;

class ConsumerControlDictModel
{
    /**
     * 医院用户（筛查/工具）权限控制
     */

    protected $table = 't_consumer_control_dict_item';

    /**
     * 新增医院用户控制项
     */
    public function addData(array $data)
    {
        if ( !$data) return FALSE;

        return Db::name($this->table)->insertGetId($data);
    }

    /**
     * 获取指定医院用户控制项
     */
    public function fetchRows(array $where, $field = '*')
    {
        if ( !$where) return [];

        return Db::name($this->table)->where($where)->field($field)->select();
    }

    /**
     * 删除指定医院用户控制项
     */
    public function delDict($hospitalId = 0, $consumerId = 0)
    {
        if ( !$hospitalId || !$consumerId) return FALSE;

        $where = ['hospital_id' => $hospitalId, 'consumer_id' => $consumerId];

        return Db::name($this->table)->where($where)->delete();
    }
}