<?php
/**
 * Author: sen
 * CreateTime: 2019/7/29 16:22
 */


namespace app\admin\model;


use think\Db;

class DocinfoModel
{
    private $hospital_table = 't_hospital';
    private $docInfo_table = 't_wx_doctor_info';

    public function get($where, $page = '', $pageSize = '')
    {
        $res = Db::name('config')
            ->name($this->docInfo_table)
            ->alias('twdi')
            ->where($where)
            ->field(' twdi.id,
                      twdi.real_name AS name,
                      twdi.hospital_id AS hospitalId,
                      twdi.department,
                      twdi.vocation,
                      twdi.positional_id,
                      twdi.mobile,
                      twdi.user_id,
                      twdi.verify_status AS status,
                      twdi.invite_consumer_qr_image AS image,
                      th.name AS hospital,
                      sdi.item_value AS positional,
                      twui.subscribe_time AS subscribe_time,
                      twui.sex AS sex')
            ->join('t_hospital th', 'twdi.hospital_id = th.id', 'LEFT')
            ->join('t_wx_user_info twui', 'twdi.user_id = twui.id', 'LEFT')
            ->join('t_sys_dict_item sdi', 'twdi.positional_id = sdi.id', 'LEFT')
            //->buildSql();
            //->select();
            ->paginate($pageSize, false, ['page' => $page])
            ->toArray();
        return $res;
    }

    public function getDoctorInfo($doctorId) {
        return Db::name('config')
            ->name('t_wx_doctor_info')
            ->alias('doctorInfo')
            ->join('t_wx_user_info userInfo','doctorInfo.user_id = userInfo.id')
            ->where(['doctorInfo.id' => $doctorId,'doctorInfo.is_delete' => 0,'userInfo.is_delete' => 0])
            ->field('doctorInfo.id,userInfo.openid,doctorInfo.verify_status')
            ->find();
    }
}