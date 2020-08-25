<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/1/27
 * Time: 11:48
 */

namespace app\doctor\model;


use think\Db;

class LoginModel
{

    /**
     * 方法描述 查询用户信息
     *
     * @author   zhd
     * @date     2020-1-27 11:39:30
     * @param    $where
     * @param    $field
     * @name     time
     * @return array|null|\PDOStatement|string|\think\Model
     */
    public function queryUserInfo($where, $field)
    {
        return Db::name('t_wx_user_info')
            ->alias('userInfo')
            ->join('t_wx_doctor_info doctorInfo', 'userInfo.id = doctorInfo.user_id and doctorInfo.is_delete = 0')
            ->join('t_hospital hospital', 'doctorInfo.hospital_id = hospital.id and hospital.is_delete = 0 and hospital.op_status = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0 and outpatient.op_status = 0')
            ->where('userInfo.is_delete = 0')
            ->where($where)
            ->field($field)
            ->find();
    }

}