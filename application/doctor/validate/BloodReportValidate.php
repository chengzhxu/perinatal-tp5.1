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
class BloodReportValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'reportId'         => 'require',
        'consumerId'     => 'require',
        'operationType'       => 'require',
        'hospitalName' => 'require',
        'outpatientName' => 'require',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'reportId'      => '报告iD不能为空',
        'operationType'      => '操作类型不能为空',
        'hospitalName' => '医院名称不能为空',
        'outpatientName' => '门诊名称不能为空',
        'consumerId' => '患者id',
    ];

    protected $scene = [
        'operationReport' => [
            'reportId',
            'operationType',
            'hospitalName',
            'outpatientName',
            'consumerId'
        ],
    ];

}