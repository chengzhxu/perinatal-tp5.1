<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/7/28 17:47
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\repo;

use app\common\model\Weixin;
use think\Db;

class PermissionsRepo
{


    /**
     * 方法描述 获取用户的所有权限
     *
     * @param array $where
     * @return array
     * @author   zhd
     * @date     2020-07-28 17:45:30
     * @name        time
     */
    public static function getUserPermissions($consumerId = NULL, $permissionArr = [])
    {
        if ( !$consumerId) return [];

        $attSql  = "select attention_user, attention_source from (
                    SELECT attention_user, attention_source FROM t_attention
                    where user_type = 2 and is_delete = 0 and source_type = 3 ";
        if (is_array($consumerId)) {
            $consumerIds = implode(',', $consumerId);
            $attSql         .= " and attention_user in ({$consumerIds})";
        } else {
            $attSql .= " and attention_user = {$consumerId}";
        }
        $attSql .= " order by attention_time desc limit 9999999";

        $sql = "select 
                distinct consumerInfo.id consumerId, permissionsList.model_name modelName, permissionsList.model_code modelCode
                from t_wx_consumer_info consumerInfo 
                left join (
                     {$attSql}
                    )A
                    group by A.attention_user
                    ) attention on consumerInfo.id = attention.attention_user 
                inner join t_hospital_outpatient hospitalOutpatient on hospitalOutpatient.id = attention.attention_source 
                inner join t_hospital_role hospitalRole on hospitalRole.hospital_id = hospitalOutpatient.hospital_id 
                inner join t_permissions_role permissionsRole on permissionsRole.role_id = hospitalRole.role_id AND permissionsRole.is_delete = 0 
                inner join t_permissions_list permissionsList on permissionsRole.permissions_id = permissionsList.id 
                where  hospitalOutpatient.is_delete = 0 and hospitalRole.is_delete = 0 
                and permissionsRole.is_delete = 0 and permissionsList.is_delete = 0 ";

        if (is_array($consumerId)) {
            $consumerIds = implode(',', $consumerId);
            $sql         .= " and consumerInfo.id in ({$consumerIds})";
        } else {
            $sql .= " and consumerInfo.id = {$consumerId}";
        }

        if ($permissionArr) {
            $permissions = implode("','", $permissionArr);
            $sql         .= " and permissionsList.model_code in ('{$permissions}')";
        }

        return (new Weixin())->queryBySql($sql);
    }

    /**
     * 方法描述  查询医生所在的医院权限
     *
     * @param array $where
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2020-07-28 17:45:30
     * @name        time
     */
    public static function getDoctorHospitalPermissions($where = [])
    {

        return Db::name('t_wx_doctor_info')
            ->alias('doctorInfo')
            ->join('t_hospital_role hospitalRole', 'hospitalRole.hospital_id = doctorInfo.hospital_id')
            ->join(
                't_permissions_role permissionsRole',
                'permissionsRole.role_id = hospitalRole.role_id AND permissionsRole.is_delete = 0'
            )
            ->join('t_permissions_list permissionsList', 'permissionsRole.permissions_id = permissionsList.id')
            ->where(
                [
                    'hospitalRole.is_delete'    => 0,
                    'permissionsRole.is_delete' => 0,
                    'permissionsList.is_delete' => 0,
                ]
            )
            ->where($where)
            ->field('distinct permissionsList.model_name modelName, permissionsList.model_code modelCode')
            ->select();
    }

    /**
     * 方法描述
     *
     * @param    * @param array $where
     * @name        time
     * @param array $where
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     ${DATE} ${TIME}
     */
    public static function getDoctorPermissions($where = [], $dictCode = 'user_duty')
    {

        return Db::name('t_wx_doctor_info')
            ->alias('doctorInfo')
            ->join(
                't_sys_dict_item item',
                'item.item_key = doctorInfo.positional_id and item.is_delete = 0 and item.op_status = 0'
            )
            ->join(
                't_sys_dict_new dict',
                "dict.id = item.dict_id and dict.code = '$dictCode' and dict.is_delete = 0 and dict.op_status = 0"
            )
            ->join(
                't_hospital_user_role hospitalUserRole',
                'hospitalUserRole.hospital_id = doctorInfo.hospital_id and hospitalUserRole.role_id = item.id'
            )
            ->join('t_hospital_user_permissions userPermissions', 'userPermissions.role_id = hospitalUserRole.id')
            ->join('t_permissions_list permissionsList', 'userPermissions.permissions_id = permissionsList.id')
            ->where(
                [
                    'hospitalUserRole.is_delete' => 0,
                    'userPermissions.is_delete'  => 0,
                    'permissionsList.is_delete'  => 0,
                ]
            )
            ->where($where)
            ->field('distinct permissionsList.model_name modelName, permissionsList.model_code modelCode')
            ->select();
    }
}