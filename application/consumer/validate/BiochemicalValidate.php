<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerWeightValidate.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-10 15:40
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\validate;


use think\Validate;

class BiochemicalValidate extends Validate
{
    protected $rule = [
        'reportDate' => 'require',
        'reportCode' => 'require',
        'type'       => 'require',
    ];


    protected $message = [
        'reportDate.require' => '报告时间日期为空',
        'reportCode.require' => '报告类型为空',
        'type.require'       => '操作类型为空',
    ];

    protected $scene = [
        'check' => [
            'reportDate',
            'reportCode',
            'type',
        ],
        'check2' => [
            'reportDate',
            'reportCode',
        ],
        'checkInsert' => [
            'reportCode',
            'type',
        ],
        'checkInsert2' => [
            'reportCode',
        ],
    ];

}