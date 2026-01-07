<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

class ConsumerTagsModel extends Model
{
    protected $table = 't_consumer_tags';


    public function fetchRows(array $where, $field = ['*'])
    {
        if ( !$where) return [];

        return Db::name($this->table)->where($where)->field($field)->select();
    }


    public function del(array $where)
    {
        if ( !$where) return FALSE;

        return Db::name($this->table)->where($where)->delete();
    }
}