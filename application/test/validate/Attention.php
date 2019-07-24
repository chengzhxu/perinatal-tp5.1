<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    Attention.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/23 23:57
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\validate;


class Attention
{

    protected $rule = [
        'attention_source'       =>  'require',
        'source_type'      =>  'int|require',
        'scene_value'      =>  'require',
    ];
    protected $message  =   [
        'attention_source.require'    => 'attention_source不能为空',
        'source_type.mobile'    => '手机格式错误',
        'scene_value.require'    => 'scene_value不能为空',
    ];
}