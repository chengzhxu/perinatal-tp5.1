<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachVideoModel extends Model
{
    protected $table = 't_pregnant_teach_video';

    public function fetchVideoList(array $where = [], $field = '*')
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