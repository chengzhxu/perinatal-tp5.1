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

class ConsumerWeightValidate extends Validate
{
    protected $rule = [
//        'date|日期'   => 'require|dateFormat:Y-m-d|checkDate',
        'weight|体重' => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:30,250',
        'remark|备注' => 'chsDash',
    ];


    protected $message = [
        'date.checkDate' => '大于当前时间不可添加'
    ];

    protected $scene = [
        'day' => [
            'date',
            'weight',
            'remark'
        ]
    ];

    protected function checkDate($value, $rule, $data = [])
    {
        return $value > date('Y-m-d') ? false : true;
    }
}