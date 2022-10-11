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
use app\consumer\model\BloodSugarModel;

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
    public function getUserPermissions($consumerId = 0)
    {

        $res = PermissionsRepo::getUserPermissions($consumerId);
        $array = [];

        if (!empty($res)) {

            foreach ($res as $item => $value) {
                $array[$value['modelCode']] = $value;
            }
        }

        $bloodSugarModel = new BloodSugarModel();
        $allList = $bloodSugarModel->selectCommon(
            't_permissions_list',
            ['is_delete' => 0],
            'model_code modelCode, model_name modelName'
        );

        $result = [];
        if (!empty($array)) {
            foreach ($allList as $item => $value) {
                if (isset($array[$value['modelCode']])) {
                    $result[$value['modelCode']] = 1;
                } else {
                    $result[$value['modelCode']] = 0;
                }
            }
        } else {
            foreach ($allList as $item => $value) {

                $result[$value['modelCode']] = 0;
            }
        }

        return $result;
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

        $bloodSugarModel = new BloodSugarModel();
        $allList = $bloodSugarModel->selectCommon(
            't_permissions_list',
            ['is_delete' => 0],
            'model_code modelCode, model_name modelName'
        );

        $result = [];
        if (!empty($array)) {
            foreach ($allList as $item => $value) {

                if (isset($array[$value['modelCode']])) {
                    $result[$value['modelCode']] = 1;
                } else {
                    $result[$value['modelCode']] = 0;
                }
            }
        } else {
            foreach ($allList as $item => $value) {

                $result[$value['modelCode']] = 0;
            }
        }

        return $result;
    }
}