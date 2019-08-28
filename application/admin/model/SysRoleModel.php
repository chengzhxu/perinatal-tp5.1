<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysRoleModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/12 20:18
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;


use think\Db;
use think\Model;

/**
 * Class SysRoleModel
 *
 * @datetime    2019/8/12 20:20
 * @description : 角色模型
 * @package     app\admin\model
 * @property int $role_id int(11)  角色id
 * @property string $role_name COMMENT 角色名称
 * @property int $role_state 角色状态：0禁用 1启用
 * @property int $is_system 是否系统参数：0否 1是
 * @property string $remark  备注
 * @property int $create_user_id 创建人
 * @property string $create_time 创建时间
 * @property int $update_user_id 修改人
 * @property string $update_time 修改时间
 */
class SysRoleModel extends Model
{

    protected $table = "t_sys_role";

    /**
     * 方法描述 : 分组列表查询
     *
     * @param $data
     * @param $page
     * @param $pageSize
     * @return mixed
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/13 18:47
     *
     */
    public function listRole($data, $page, $pageSize)
    {
        $map = [];
        if (!empty($data['roleName'])){
            $map[] = ['role_name', "like",'%'.$data['roleName'].'%'];
        }

        if (!empty($data['roleState'])){
            $map[] = ['role_state', "=", $data['roleState']];
        }

        $res =   Db::name($this -> table)
            ->alias("t")
            -> field("t.*, u.user_nickname")
            ->join("t_sys_user u", "t.create_user_id = u.id", "inner")
            -> where($map)
            -> whereRaw('t.is_delete = 0 and t.op_status = 0')
            -> order("role_id", "desc")
            -> paginate($pageSize, false, ['page' => $page]);

        return $res;
    }

}