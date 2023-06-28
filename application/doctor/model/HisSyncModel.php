<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

/**
 * HIS 用户数据同步
 */
class HisSyncModel extends Model
{
    protected $table = 't_his_sync_record';

    //是否使用
    const USE_OFF = 0;
    const USE_ON = 1;

    //是否完成
    const DONE_OFF = 0;
    const DONE_ON = 1;

    //类型
    const TYPE_BASE = 1;        //基础数据
    const TYPE_OGTT = 2;        //OGTT
    const TYPE_BP = 3;          //血压

    public function addData(array $data)
    {
        if ( !$data) return FALSE;

        return Db::name($this->table)->insertGetId($data);
    }

    public function fetchRow($where = [])
    {
        if ( !$where) return [];

        return Db::name($this->table)->where($where)->find();
    }

    public function fetchRows($where = [])
    {
        if ( !$where) return [];

        return Db::name($this->table)->where($where)->select();
    }

    public function updateData($where = [], $set = [])
    {
        if ( !$where || !$set) return FALSE;

        return Db::name($this->table)->where($where)->update($set);
    }

    public function fetchAgainList()
    {
        $where = [
            ['is_use', '=', self::USE_ON],
            ['is_done', '=', self::DONE_OFF],
            ['consumer_id', '>', 0]
        ];

        return Db::name($this->table)->where($where)->select();
    }
}