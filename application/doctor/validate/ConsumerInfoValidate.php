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
 * Class ConsumerInfoValidate
 *
 * @datetime    2019/8/5 18:47
 * @description : 妈妈基础信息校验类
 * @package     app\common\validate
 */
class ConsumerInfoValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'registrationNumber' => 'require',
        'gestationalWeek'    => 'require',
        'educationalLevel'   => 'require',
        'householdIncome'    => 'require',
        'lastMenstrual'      => 'require|dateFormat:Y-m-d|checkLastMenstrual',
        'birthDate'          => 'require|dateFormat:Y-m-d|checkBirthDate',
        'height'             => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:80,250',
        'pregnancyWeight'    => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:30,250',
        'nowWeight'          => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:30,250',
        'consumerId'         => 'require|integer'
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'birthDate.require'       => '出生年月日必填',
        'gestationalWeek.require' => '孕周必填',
        'lastMenstrual.require'   => '末次生理期必填',
        'registrationNumber'      => '建党登记号必填',
        'educationalLevel'        => '文化程度必填',
        'householdIncome'         => '家庭总收入必填',
        'height'                  => '身高必填',
        'pregnancyWeight'         => '孕前体重必填',
        'nowWeight'               => '现在体重必填',
        'consumerId'              => 'id必填'
    ];

    protected $scene = [
        'evaluation' => [
            'registrationNumber',
            'birthDate',
            'lastMenstrual',
            'educationalLevel',
            'householdIncome',
            'height',
            'pregnancyWeight',
            'nowWeight',
        ],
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
        if ($value >= date('Y-m-d')) {
            return false;
        }

        $age = birthday($value, '-');

        return ($age < 15 || $age > 60) ? false : true;
    }

}