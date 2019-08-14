<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysRoleValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/13 20:04
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\validate;


use think\Validate;

class SysRoleValidate extends Validate{

    protected $rule = [
        'roleName'     => 'require',
        'roleState'     => 'require'
    ];

    protected $message = [
        'roleName.require' => '请输入账号',
        'roleState.require' => '请输入密码'
    ];

    protected $scene = [
        'add' => [
            'roleName'
        ]
    ];

}