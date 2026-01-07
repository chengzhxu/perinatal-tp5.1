<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysUserModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/6 13:25
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;


use think\Db;
use think\Model;

/**
 * Class SysUserModel
 *
 * @datetime    2019/8/6 13:25
 * @description : 用户模型层
 * @package     app\admin\model
 * @property int    $id              用户id
 * @property string $user_name       用户名
 * @property string $user_nickname   用户昵称
 * @property string $user_pwd        用户密码
 * @property int    $mobile          int(11) 手机号
 * @property string $org_no          所属组织机构编码
 * @property int    $user_state      用户状态：0禁用 1启用 2锁定
 * @property int    $hospital_id     医院id
 * @property string $remark          备注
 * @property string $create_by       创建人
 * @property string $update_by       修改人
 * @property string $create_time     创建时间
 * @property int    $is_delete       tinyint(4)  是否删除：0否 1是
 * @property string $delete_time     删除时间
 * @property string $operate_remark  操作备注
 * @property string $update_time     修改时间
 * @property int    $op_status       业务操作状态（0:默认 1:删除）
 * @property string $op_update_time  业务更新时间
 * @property int    $user_type       用户类型：0, 超级管理员 1: 普通用户
 */
class SysUserModel extends Model
{
    protected $table = "t_sys_user";


    /**
     * 方法描述 : 员工列表信息
     *
     * @param $data
     * @param $page
     * @param $pageSize
     * @return \think\Paginator
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/13 17:07
     *
     */
    public function listUser($data, $page, $pageSize)
    {
        $map = [];
        if (!empty($data['name'])) {

            $map[] = ['name', "like", '%'.$data['name'].'%'];
        }

        if (!empty($data['userNickname'])) {

            $map[] = ['user_nickname', "like", '%'.$data['userNickname'].'%'];
        }

        if (!empty($data['userState'])) {

            $map[] = ['user_state', '=', $data['userState']];
        }
        if (!empty($data['mobile'])) {
            $map[] = ['mobile', "like", '%'.$data['mobile'].'%'];
        }

        $res = Db::name($this->table)
            -> field("u.*, sr.role_name, h.name hospitalName")
            ->alias('u')
            -> join("t_sys_user_role ur", "u.id = ur.user_id","left")
            -> join("t_sys_role sr","ur.role_id = sr.role_id","left")
            -> join("t_hospital h", "h.id = u.hospital_id", "left")
            ->where($map)
            ->where("u.is_delete = 0 and u.op_status = 0")
            ->order("u.id", "desc")
            ->paginate($pageSize, false, ['page' => $page]);

        return $res;
    }
}