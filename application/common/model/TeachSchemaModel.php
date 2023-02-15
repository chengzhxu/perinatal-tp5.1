<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachSchemaModel extends Model
{
    protected $table = 't_pregnant_teach_schema';

    public function fetchSchemaList(array $where = [], $field = '*')
    {
        $where['is_delete'] = 0;
        $where['status']    = 1;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('sort desc, id desc')
            ->select();
    }
}