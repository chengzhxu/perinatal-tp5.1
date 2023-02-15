<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachCategoryModel extends Model
{
    protected $table = 't_pregnant_teach_category';

    public function fetchCategoryList(array $where = [], $field = '*')
    {
        $where['is_delete'] = 0;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('sort desc, id desc')
            ->select();
    }
}