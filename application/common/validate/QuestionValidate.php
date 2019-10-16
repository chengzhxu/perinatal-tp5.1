<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    QuestionValidate.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-31 10:40
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\validate;


use think\Validate;

class QuestionValidate extends Validate
{
    protected $rule = [
        '11' => 'in:0,1', // 糖尿病
    ];

    protected $message = [



        '11' => '您选择的糖尿病参数非法',

        '19' => '多囊卵巢综合征（PCOS）'
    ];

    protected $scene = [
        'consumer' => [

        ],

        //  测评
        'doctor' => [

        ]

    ];
}