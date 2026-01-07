<?php
/**
 * Author: sen
 * CreateTime: 2019/7/29 16:22
 */

namespace app\admin\model;

use think\Db;
use think\Model;

/**
 * Class DocinfoModel
 *
 * @datetime    2019/8/17 10:14
 * @description :
 * @package     app\admin\model
 */
class DocInfoModel extends Model
{
    protected $table = 't_wx_doctor_info';

    //医生审核状态
    const DOCTOR_STATUS_NR = 0;                 //未注册
    const DOCTOR_STATUS_NO = 1;                 //未认证
    const DOCTOR_STATUS_ING = 2;                //审核中
    const DOCTOR_STATUS_SUC = 3;                //认证成功
    const DOCTOR_STATUS_FAIL = 4;               //认证失败

    /**
     * 方法描述 : 查询医生信息
     *
     * @param mixed $where
     * @param string $page
     * @param string $pageSize
     * @return mixed|\think\Paginator
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/16 19:20
     *
     */
    public function get($where, $page = '', $pageSize = '')
    {
        $res = Db::name('config')
            ->name($this->table)
            ->alias('twdi')
            ->where($where)
            ->field(' twdi.id,
                      twdi.real_name AS name,
                      twdi.hospital_id AS hospitalId,
                      outpatient.outpatient_name department,
                      twdi.vocation,
                      twdi.positional_id,
                      twdi.mobile,
                      twdi.user_id,
                      twdi.verify_status AS status,
                      twdi.invite_consumer_qr_image AS image,
                      th.name AS hospitalName,
                      sdi.item_value AS positional,
                      twui.subscribe_time AS subscribe_time,
                      twui.sex AS sex')
            ->join('t_hospital th', 'twdi.hospital_id = th.id', 'LEFT')
            ->join('t_wx_user_info twui', 'twdi.user_id = twui.id', 'inner')
            ->join('t_sys_dict_item sdi', 'twdi.positional_id = sdi.item_key', 'LEFT')
            ->join('t_outpatient outpatient', 'outpatient.id = twdi.department_id AND outpatient.is_delete = 0', 'LEFT')
//            -> buildSql();
            ->order("twdi.id", "desc")
            ->paginate($pageSize, FALSE, ['page' => $page]);

//        echo $res;exit;
        return $res;
    }

    public function getDoctorInfo($doctorId)
    {
        return Db::name('config')
            ->name('t_wx_doctor_info')
            ->alias('doctorInfo')
            ->join('t_wx_user_info userInfo', 'doctorInfo.user_id = userInfo.id')
            ->where(['doctorInfo.id' => $doctorId, 'doctorInfo.is_delete' => 0, 'userInfo.is_delete' => 0])
            ->field('doctorInfo.id,userInfo.openid,doctorInfo.verify_status,doctorInfo.mobile')
            ->find();
    }
}