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
 * @description :
 * @package     app\common\validate
 */
class AccurateValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'consumerId' => 'require',
        'reportStartDate' => 'require',
        'reportEndDate' => 'require',
        'type' => 'require',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'consumerId' => '用户id为空',
        'reportStartDate' => '报告开始时间为空',
        'reportEndDate' => '报告结束时间为空',
        'type' => '操作类型为空',
    ];

    protected $scene = [
        'scene' => [
            'consumerId',
            'reportStartDate',
            'reportEndDate',
            'type',
        ],
    ];

}