<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysUserModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/6 13:28
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\validate;


use think\facade\Validate;

/**
 * Class SysUseValidate
 *
 * @datetime    2019/8/6 13:29
 * @description : 用户登陆校验类
 * @package     app\admin\validate
 */
class SysUseValidate extends Validate
{

    protected $rule = [
        'userName'           => 'require',
        'userPwd'              => 'require',
        'hospitalId' => 'require'
    ];

    protected $message = [
        'userName.require'   => '请输入账号',
        'userPwd.require'       => '请输入密码',
        'hospitalId.require'      => '请选择医院'
    ];

    protected $scene = [
        'login' => [
            'mobile',
            'real_name',
            'registration_number',
            'validate_code'
        ],
    ];
}