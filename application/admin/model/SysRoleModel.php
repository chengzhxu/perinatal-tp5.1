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


use think\Model;

/**
 * Class SysRoleModel
 *
 * @datetime    2019/8/12 20:20
 * @description :
 * @package     app\admin\model
 * @property int $role_id int(11) NOT NULL COMMENT 角色id
 * @property string $role_name varchar(50) NOT NULL COMMENT 角色名称
 * @property int $role_state tinyint(4) DEFAULT 1 COMMENT 角色状态：0禁用 1启用
 * @property int $is_system tinyint(4) DEFAULT 0 COMMENT 是否系统参数：0否 1是
 * @property string $remark varchar(500) DEFAULT NULL COMMENT 备注
 * @property int $create_user_id int(11) DEFAULT NULL COMMENT 创建人
 * @property string $create_time datetime DEFAULT NULL COMMENT 创建时间
 * @property int $update_user_id int(11) DEFAULT NULL COMMENT 修改人
 * @property string $update_time datetime DEFAULT NULL COMMENT 修改时间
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
     * @author   rule
     * @datetime 2019/8/13 18:47
     *
     */
    public function listRole($data, $page, $pageSize)
    {
        $map = [];
        if (isset($data['roleName'])){
            $map[] = ['role_name', "like",'%'.$data['roleName'].'%'];
        }

        $res =   Db::name($this -> table)
            -> where($map)
            -> order("id", "desc")
            -> paginate($pageSize, false, ['page' => $page]);

        return $res;
    }

}