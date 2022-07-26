<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

class TagsModel extends Model
{
    protected $table = 't_common_tags';

    public function getTagList(array $where = [], $field = '*')
    {
        if ( !isset($where['is_effective'])) $where['is_effective'] = 1;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('create_time desc')
            ->select();
    }


    public function fetchRow(array $where)
    {
        if ( !$where) return [];

        return Db::name($this->table)
            ->where($where)->find();
    }


    public function findTagsByConsumer($consumerId)
    {
        if ( !$consumerId) return [];

        $where = [
            't.is_effective' => 1,
            'ct.consumer_id' => $consumerId
        ];

        return Db::name($this->table)->alias('t')
            ->join('t_consumer_tags ct ',
                'ct.`tag_id` = t.`id` '
            )->where($where)->field('t.id, t.name')->select();
    }


    public function del(array $where)
    {
        if ( !$where) return FALSE;

        return Db::name($this->table)->where($where)->delete();
    }
}