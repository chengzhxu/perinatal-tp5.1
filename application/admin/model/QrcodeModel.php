<?php
/**
 * Author: sen
 * CreateTime: 2019/7/30 17:44
 */


namespace app\admin\model;


use think\Db;
use think\Model;

class QrcodeModel extends Model
{
    public $where = [];

    public $data = [];

    public $table = '';

    public function setWhere(array $where)
    {
        $this->where = $where;
    }

    public function setData(array $data)
    {
        $this->data = $data;
    }

    public function setTable(string $table)
    {
        $this->table = $table;
    }

    public function updateInfo()
    {
        $res = Db::name('config')
            ->name($this->table)
            ->where($this->where)
            ->update($this->data);

        return $res;
    }

}