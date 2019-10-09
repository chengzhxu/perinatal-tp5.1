<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 16:36
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\validate;


use think\Validate;

/**
 * Class ConsumerVisitValidate
 *
 * @datetime    2019/7/29 16:36
 * @description : 医生添加随访记录
 * @package     app\doctor\validate
 */
class InterventionValidate extends Validate
{

    protected $rule = [
        'consumer_id'             => 'require',
        'physical_activity_level' => 'require',
        'fasting_plasma_glucose'  => 'between:0,999',
        'one_hour_blood_glucose'  => 'between:0,999',
        'two_hour_blood_glucose'  => 'between:0,999',
        'total_heat'              => 'require',
        'gi_list'                 => 'require',
        'gi_type'                 => 'require',
    ];

    protected $message = [
        'consumer_id.require'             => '目标用户标识为空',
        'physical_activity_level.require' => '体力活动水平为空',
        'fasting_plasma_glucose.require'  => 'OGTT-空腹血糖为空',
        'one_hour_blood_glucose.require'  => 'OGTT-1小时血糖为空',
        'two_hour_blood_glucose.require'  => 'OGTT-2小时血糖为空',
        'fasting_plasma_glucose.between'  => 'OGTT-空腹血糖数值过大，请重新填写',
        'one_hour_blood_glucose.between'  => 'OGTT-1小时血糖为空数值过大，请重新填写',
        'two_hour_blood_glucose.between'  => 'OGTT-2小时血糖为空数值过大，请重新填写',
        'total_heat.require'              => '所需总热量为空',
        'gi_list.require'                 => 'gi标签为空',
        'gi_type.require'                 => 'gi类型为空',
        'type.require'                    => '操作类型不存在'
    ];

    /**
     * @var array 场景校验
     */
    protected $scene = [
        'checkSign' => [
            'consumer_id',
            'physical_activity_level',
            'fasting_plasma_glucose',
            'one_hour_blood_glucose',
            'two_hour_blood_glucose',
            'total_heat',
            'gi_list',
            'gi_type',
        ],

        'check' => [
            'consumer_id',
            'physical_activity_level',
            'fasting_plasma_glucose',
            'one_hour_blood_glucose',
            'two_hour_blood_glucose',
            'type'
        ],
    ];
}