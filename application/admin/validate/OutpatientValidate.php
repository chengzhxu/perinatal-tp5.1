<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    OutpatientValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/9/26 16:45
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\validate;

use think\Validate;

/**
 * Class OutpatientValidate
 *
 * @datetime    2019/9/26 16:45
 * @author      rule
 * @description : 门诊校验器
 * @package     app\admin\validate
 */
class OutpatientValidate extends Validate
{
    protected $rule = [
        'outpatientName'     => 'require',
        'id' => 'require'
    ];

    protected $message = [
        'name.outpatientName'     => '请输入门诊名称',
        'name.id' => '主键必填'
    ];

    protected $scene = [
        //新增字典
        'add'     => [
            'outpatientName'
        ],
        //新增字典明细
        'edit' => [
            'id',
            'outpatientName',
        ],
    ];
}
