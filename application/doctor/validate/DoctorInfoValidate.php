<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/5 11:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\validate;


use think\Validate;

class DoctorInfoValidate extends Validate
{

    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'doctorId' => 'require|integer',
        'pushTitle' => 'require',
        'pushText' => 'require',
        'templateId' => 'require|integer',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'doctorId' => '医生id不能为空',
        'pushTitle' => '推送模板标题不能为空',
        'pushText' => '推送模板内容不能为空',
    ];

    protected $scene = [
        'savePushTemplate' => [
            'pushTitle',
            'pushText',
            'groupLabel'
        ],

        'operationPushTemplate' => [
            'templateId'
        ]
    ];

}