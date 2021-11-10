<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/11/9 14:29
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\validate;


use think\Validate;

class ClinicalValidate extends Validate
{

    protected $rule = [
        'clinicalList' => 'require',
        'consumerId' => 'require',
        'clinicalTag' => 'require',
    ];

    protected $message = [
        'clinicalList.require' => '临床标签不能为空',
        'consumerId.require' => '患者id不能为空',
        'clinicalTag.require' => '临床信息标签名不能为空',
    ];

    protected $scene = [
        'scene' => [
            'clinicalList',
            'consumerId',
        ],
        'remove' => [
            'clinicalTag',
            'consumerId',
        ],
    ];
}