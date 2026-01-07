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
class PermissionsValidate extends Validate
{
    protected $rule = [
        'modelCode'      => 'require',
        'modelName'      => 'require',
        'createBy'       => 'require',
        'roleId'         => 'require',
        'permissionsIds' => 'require',
        'parentId'       => 'require',
        'resOrder'       => 'require',
        'resType'        => 'require',
        'roleName'       => 'require',
    ];

    protected $message = [
        'modelCode.require'      => '请输入模块code',
        'modelName.require'      => '请输入模块名',
        'createBy.require'       => '请输入创建人',
        'roleId.require'         => '请选择角色',
        'permissionsIds.require' => '请选择权限',
        'parentId.require'       => '选择父id',
        'resOrder.require'       => '请填写排序',
        'resType.require'        => '请选择类型',
        'roleName.require'       => '请填写角色名',
    ];

    protected $scene = [
        //新增字典
        'add' => [
            'modelCode',
            'modelName',
            'parentId',
            'resOrder',
            'resType',
        ],

        'assignPermissions' => [
            'roleId',
            'resIds',
        ],

        'insertRole' => [
            'roleName'
        ],
    ];
}
