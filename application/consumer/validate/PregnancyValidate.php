<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/11 16:36
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\validate;


use think\Validate;

class PregnancyValidate extends Validate
{

    protected $rule = [
        'pregnancyState' => 'require',
        'lastMenstrual'  => 'require|dateFormat:Y-m-d|checkLastMenstrual',
        'pregnancyWeight'     => 'require|reg:([1-9][0-9]*)+(.[0-9]{1,2})?|between:30,250',
    ];

    protected $message = [
        'lastMenstrual' => '请输入合法的末次生理期',
        'pregnancyWeight' => '请输入合法的孕前体重',
        'pregnancyState' => '请选择自身的孕育状态'
    ];

    protected $scene = [
        'updatePregnancy' => [
            'lastMenstrual',
            'pregnancyWeight',
            'pregnancyState',
        ]
    ];
}