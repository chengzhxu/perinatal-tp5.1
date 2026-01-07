<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerInfoModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/31 14:41
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\validate;


use think\Validate;

/**
 * Class LoginValidate
 *
 * @datetime    2020-1-27 11:39:30
 * @description : 医生登录校验文件
 * @package     app\common\validate
 */
class AccountValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'accountName'  => 'require',
        'hospitalId'   => 'require',
        'departmentId' => 'require',
        'password'     => 'require',
        'username'     => 'require',
        'accountType'  => 'require',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'accountName'   => '请输入账号名称',
        'hospitalId'    => '所属医院为空',
        'departmentId'  => '所属门诊为空',
        'password'      => '请填写登陆密码',
        'username'      => '请填写登陆用户名',
        'accountType'   => '请选择账号类型',
    ];

    protected $scene = [
        'scene' => [
            'accountName',
            'hospitalId',
            'departmentId',
            'password',
            'username',
            'accountType',
        ],
    ];

}