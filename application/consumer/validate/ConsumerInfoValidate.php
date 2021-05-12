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
        'real_name'           => 'require|max:10',
        'mobile'              => 'require|regex:1[3-9]{1}[0-9]{9}|unique:t_wx_consumer_info',
        'registration_number' => 'chsAlphaNum',
        'validate_code'       => 'require|length:4',

        //  测评
        'lastMenstrual'       => 'require|dateFormat:Y-m-d|checkLastMenstrual',
        'birthDate'           => 'require|dateFormat:Y-m-d|checkBirthDate',
        'height'              => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:80,250',
        'pregnancyWeight'     => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:30,250',
        'nowWeight'           => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:30,250',
    ];

    protected $message = [
        'real_name.require'   => '请输入姓名',
        'real_name.max'       => '姓名最多10个字符',
        'mobile.require'      => '请输入手机号',
        'mobile.regex'        => '手机号格式不正确',
        'mobile.unique'       => '手机号已经存在',
        'registration_number' => '请输入合法的登记号',
        'validate_code'       => '请输入合法的验证码',

        //  测评
        'lastMenstrual'   => '请输入合法的末次生理期',
        'birthDate'       => '请输入合法的出生日期',
        'height'          => '请输入合法的身高',
        'pregnancyWeight' => '请输入合法的孕前体重',
        'nowWeight'       => '请输入合法的现在体重',
    ];

    protected $scene = [
        'register' => [
            'mobile',
            'real_name',
            'registration_number',
            'validate_code',
            'pregnancy_state'
        ],

        //  测评
        'evaluation' => [
            'lastMenstrual',
            'height',
            'pregnancyWeight',
            'nowWeight',
            'birthDate'
        ]

    ];

    /**
     * 验证生理周期
     *
     * @author   Dylan
     * @datetime 2019-08-15 14:59
     *
     * @param $value
     * @param $rule
     * @param  array  $data
     * @return bool
     */
    protected function checkLastMenstrual($value, $rule, $data = [])
    {
        return ($value < date('Y-m-d')) ? true : false;
    }

    /**
     * 验证出生日期
     *
     * @author   Dylan
     * @datetime 2019-08-15 14:59
     *
     * @param $value
     * @param $rule
     * @param  array  $data
     * @return bool
     */
    protected function checkBirthDate($value, $rule, $data = [])
    {
        if ($value >= date('Y-m-d')) return false;

        $age = birthday($value, '-');

        return ($age < 14 || $age > 60) ? false : true;
    }

}