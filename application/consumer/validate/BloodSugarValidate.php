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

class BloodSugarValidate extends Validate
{
    protected $rule = [
        'recordDate' => 'require',
        'recordCode' => 'require',
    ];


    protected $message = [
        'recordDate.require' => '记录时间不能为空',
        'recordCode.require' => '记录应用类型不能为空',
    ];

    protected $scene = [
        'checkData' => [
            'recordDate',
            'recordCode',
        ],

    ];

}