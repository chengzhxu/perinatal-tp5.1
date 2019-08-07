<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerInfoValidate.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 11:08
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\validate;


use think\Validate;

class ConsumerInfoValidate extends Validate
{
    protected $rule = [
        'real_name'           => 'require|max:5',
        'mobile'              => 'require|regex:1[3-8]{1}[0-9]{9}|unique:t_wx_consumer_info',
        'registration_number' => 'require|alphaNum',
        'validate_code'       => 'require|length:4',
        'gestational_week'    => 'require|integer|between:1,40',
        'last_menstrual'      => 'require|dateFormat:Y-m-d',
        'height'              => 'require|integer|between:100,200',
        'pregnancy_weight'    => 'require|integer|between:30,125',
        'now_weight'          => 'require|integer|between:30,150',
        'fetus_number'        => 'require|in:1,2,3'
    ];

    protected $message = [
        'real_name.require'   => '请输入姓名',
        'real_name.max'       => '姓名最多5个字符',
        'mobile.require'      => '请输入手机号',
        'mobile.regex'        => '手机号格式不正确',
        'mobile.unique'       => '手机号已经存在',
        'registration_number' => '请输入登记号',
        'validate_code'       => '请输入合法的验证码',
        'gestational_week'    => '请输入合法的孕周',
        'last_menstrual'      => '请输入合法的末次生理期',
        'height'              => '请输入合法的身高',
        'pregnancy_weight'    => '请输入合法的孕前体重',
        'now_weight'          => '请输入合法的现在体重',
        'fetus_number'        => '请选择妊娠胎数'
    ];

    protected $scene = [
        'register' => [
            'mobile',
            'real_name',
            'registration_number',
            'validate_code'
        ],

        'next' => [
            'gestational_week', // 孕周
            'last_menstrual', // 末次生理期
            'height', // 身高
            'pregnancy_weight', // 孕前体重
            'now_weight', // 现在体重
            'fetus_number' // 妊娠胎数
        ]

    ];

}