<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysResValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/14 13:43
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\validate;


use think\Validate;

/**
 * Class SysResValidate
 *
 * @datetime    2019/8/14 13:44
 * @description : 资源信息校验类
 * @package     app\admin\validate
 */
class SysResValidate extends Validate
{

    protected $rule = [
        'resName'  => 'require',
        'parentId' => 'require',
        'resType'  => 'require|number',
        'resCode'  => 'require',
        'resUrl'   => 'require',
        'resIcon'  => 'require',
        'resOrder' => 'require',
        'resState' => 'require|number',
        'isLeaf'   => 'require|number',
        'isOpen'   => 'require|number',
        'isSystem' => 'require',
        'remark'    => 'require',
    ];

    protected $message = [
        'resName.require'  => '资源名称必填',
        'parentId.require' => '父id，0为顶级必填',
        'resType.require'  => '资源类型：1菜单 2功能必填',
        'resType.number'   => '资源类型：1菜单 2功能为数字',
        'resCode.require'  => '资源编码(唯一)必填',
        'resUrl.require'   => 'url链接必填',
        'resIcon.require'  => '菜单图标：class名称必填',
        'resOrder.require' => '菜单排序必填',
        'resState.require' => '资源状态：0禁用 1启用必填',
        'resState.number'  => '资源状态：0禁用 1启用为数字',
        'isLeaf.require'   => '控制菜单展示，是否是叶子：0否 1是必填',
        'isLeaf.number'    => '控制菜单展示，是否是叶子：0否 1是为数字',
        'isOpen.require'   => '是否展开：0否 1是必填',
        'isOpen.number'    => '是否展开：0否 1是为数字',
        'isSystem.require' => '是否系统参数：0否 1是必填',
        'remark.require'    => '备注必填',
    ];
    protected $scene = [
        'add'  => [
            'res_name',
            'parent_id',
            'res_type',
            'res_code',
            'res_url',
            'res_icon',
            'res_order',
            'res_state',
            'is_leaf',
            'is_open',
            'is_system',
            'remark',
            'create_user_id',
            'create_time',
            'update_user_id',
            'update_time',
        ]
    ];
}