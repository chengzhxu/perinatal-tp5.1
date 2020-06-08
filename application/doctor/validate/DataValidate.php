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
 * @description : 数据导出校验文件
 * @package     app\common\validate
 */
class DataValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'startTime' => 'require',
        'endTime'   => 'require',
        'indicatorCode'  => 'require',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'startTime' => '开始时间不能为空',
        'endTime'   => '结束时间不能为空',
        'indicatorCode'  => '导出数据类型不能为空',
    ];

    protected $scene = [
        'scene' => [
            'startTime',
            'endTime',
            'indicatorCode',
        ],
    ];

}