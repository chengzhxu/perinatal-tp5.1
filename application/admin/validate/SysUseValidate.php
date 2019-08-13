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


use think\Validate;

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
        'username'     => 'require',
        'password'     => 'require',
        'userName'     => 'require',
        'userPwd'      => 'require',
        'userNickname' => 'require',
        'mobile'       => 'require',
        'id'           => 'require',
    ];

    protected $message = [
        'username.require' => '请输入账号',
        'password.require' => '请输入密码',
        'userName.require' => '请输入用户名',
        'userPwd.require'  => '请输入密码',
        'userNickname.require'     => '请输入昵称',
        'mobile.require'           => '请输入手机号',
        'id.require'               => 'id未填写',
    ];

    protected $scene = [
        'login' => [
            'username',
            'password',
        ],
        'add'   => [
            'userName',
            'userPwd',
            'userNickname',
            'mobile',
        ],
        'edit'  => [
            'id',
            'userName',
            'userNickname',
            'mobile',
        ],
    ];
}