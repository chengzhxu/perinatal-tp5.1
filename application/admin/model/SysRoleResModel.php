<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysRoleResModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/12 20:18
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;


use think\Model;

/**
 * Class SysRoleResModel
 *
 * @datetime    2019/8/12 20:18
 * @description :
 * @package     app\admin\model
 * @property  int $id
 * @property  int $role_id 角色id
 * @property  int $res_id 资源id
 */
class SysRoleResModel extends Model
{

    protected $table = "t_sys_role_res";
}