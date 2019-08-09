<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysDictValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/6 13:38
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\validate;


use think\Validate;

/**
 * Class SysDictValidate
 *
 * @datetime    2019/8/6 13:38
 * @description : 字典校验类
 * @package     app\admin\validate
 */
class SysDictValidate extends Validate
{

    protected $rule = [
        'name'        => 'require',
        'code'        => 'require',
        'description' => 'require',
        'itemKey'     => 'require',
        'dictId'      => 'require|int',
        'itemValue'   => 'require',
        'sort'        => 'require',
    ];

    protected $message = [
        'name.require'        => '请输入名称',
        'code.require'        => '请输入类型',
        'description.require' => '请选择医院',
        'itemKey.require'     => '请输入明细的键',
        'dictId.require'      => '请输入字典id',
        'itemValue.require'   => '请输入明细的值',
        'sort.require'        => '请输入排序',
        "id.require" => '字典id'
    ];

    protected $scene = [
        //新增字典
        'addDict'     => [
            'name',
            'code',
            'description',
        ],
        //新增字典明细
        'addDictItem' => [
            'itemKey',
            'dictId',
            'itemValue',
            'sort',
        ],
        //编辑字典
        'editDict'     => [
            'name',
            'code',
            'description',
        ],
        //编辑字典明细
        'editDictItem'     => [
            'itemKey',
            'dictId',
            'itemValue',
            'sort',
        ]
    ];

}