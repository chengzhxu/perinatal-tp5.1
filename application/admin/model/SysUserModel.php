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



use think\Model;

/**
 * Class SysUserModel
 *
 * @datetime    2019/8/6 13:25
 * @description : 用户模型层
 * @package     app\admin\model
 * @property  string $user_name
 * @property  string $user_pwd
 * @property  int $mobile
 * @property string $hospital_id
 */
class SysUserModel extends Model
{
    protected $table = "t_sys_user";

}