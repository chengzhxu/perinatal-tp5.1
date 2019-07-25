<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 10:52
 */


namespace app\admin\model;


use think\Db;

class HospitalModel
{
    public function get($id)
    {
        return $res = Db::connect('db_conf1')
            ->name('t_hospital')
            ->where(['sup_hospital_id' => $id])
            ->select();
    }
}