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
class LoginValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'mobile'         => 'require',
        'password'       => 'require',
        'validateCode'   => 'require',
        'validateSource' => 'require',
        'sourceValue' => 'require',
        'sign' => 'require'
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'mobile'      => '请填写手机号',
        'password'      => '请填写登陆密码',
        'validateCode' => '请填写短信验证码',
        'validateSource' => '验证来源不能未空',
        'sourceValue' => '来源值不能未空',
        'sign' => '校验未通过'
    ];

    protected $scene = [
        'scene' => [
            'mobile',
            'password',
        ],

        'forgetPassword' => [
            'mobile',
            'password',
            'validateCode',
            'sign'
        ],

        'operationValidate' => [
            'validateSource',
            'sourceValue'
        ]
    ];

}