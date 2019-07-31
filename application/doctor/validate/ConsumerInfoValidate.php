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

namespace app\doctor\model;


use think\Model;

class ConsumerInfoValidate extends Model
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'birth_date' => 'require',
        'gestational_week' => 'require',
        'last_menstrual' => 'require',
        'due_date' => 'require',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'birth_date.require' => '出生年月日必填',
        'gestational_week.require' => '孕周必填',
        'last_menstrual.require' => '末次生理期必填',
        'due_date.require' => '预产期必填',
    ];

    protected $scene = [

    ];
}