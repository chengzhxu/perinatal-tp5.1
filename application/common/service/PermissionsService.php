<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/7/28 17:44
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\repo\PermissionsRepo;

class PermissionsService
{

    /**
     * 方法描述  获取用户的所有权限
     *
     * @author   zhd
     * @date     2020-07-28 17:45:30
     * @param
     * @name time
     * @return array
     */
    public function getUserPermissions($where = [])
    {

        $res = PermissionsRepo::getUserPermissions($where);
        $array = [];

        if (!empty($res)) {

            foreach ($res as $item => $value) {
                $array[$value['modelCode']] = $value;
            }
        }

        return $array;
    }

    /**
     * 方法描述  获取医生的所有权限(若医生无权限 则获取医院的权限)
     *
     * @author   zhd
     * @date     2020-07-28 17:45:30
     * @param
     * @name time
     * @return array
     */
    public function getDoctorPermissions($where = [])
    {

        $array = [];
        $doctor = PermissionsRepo::getDoctorPermissions($where);
        if (empty($doctor)) {
            $hospital = PermissionsRepo::getDoctorHospitalPermissions($where);

            if (!empty($hospital)) {
                $array = $hospital;
            }
        } else {

            $array = $doctor;
        }

        if (!empty($array)) {
            foreach ($array as $item => $value) {
                $array[$value['modelCode']] = $value;
            }
        }

        return $array;
    }
}