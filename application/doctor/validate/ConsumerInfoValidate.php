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

class ConsumerInfoValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'registrationNumber' => 'require',
        'birthDate' => 'require',
        'gestationalWeek' => 'require',
        'lastMenstrual' => 'require',
        'educationalLevel' => 'require',
        'householdIncome' => 'require',
        'height' => 'require',
        'pregnancyWeight' => 'require',
        'nowWeight' => 'require',
        'consumerId' => 'require'
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'birthDate.require' => '出生年月日必填',
        'gestationalWeek.require' => '孕周必填',
        'lastMenstrual.require' => '末次生理期必填',
        'registrationNumber' => '建党登记号必填',
        'educationalLevel' => '文化程度必填',
        'householdIncome' => '家庭总收入必填',
        'height' => '身高必填',
        'pregnancyWeight' => '孕前体重必填',
        'nowWeight' => '现在体重必填',
        'consumerId' => 'id必填'
    ];

    protected $scene = [
        'editPregnancyWeightCurve'   =>  ['registrationNumber', 'birthDate', 'gestationalWeek','lastMenstrual',
                      'educationalLevel','householdIncome','height',
                      'pregnancyWeight','nowWeight','consumerId'],
    ];
}