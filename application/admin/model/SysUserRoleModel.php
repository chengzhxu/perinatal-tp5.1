<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysUserRoleModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/14 21:35
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;


use think\Model;

/**
 * Class SysUserRoleModel
 *
 * @datetime    2019/8/14 21:35
 * @description : 用户角色关系表
 * @package     app\admin\model
 * @property   int $id
 * @property   int $user_id
 * @property   int $role_id
 * @property string $create_by 创建人
 * @property string $update_by 修改人
 * @property string $create_time     创建时间
 * @property string $update_time     修改时间
 */
class SysUserRoleModel extends Model
{

    protected $table = "t_sys_user_role";

}