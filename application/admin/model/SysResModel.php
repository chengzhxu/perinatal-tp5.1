<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysResModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/12 17:58
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;


use think\Db;
use think\Model;

/**
 * Class SysResModel
 *
 * @datetime    2019/8/12 17:58
 * @description : 资源树信息
 * @package     app\admin\model
 * @property int    $res_id          资源id
 * @property string $res_name        资源名称
 * @property int    $parent_id       父id，0为顶级
 * @property int    $res_type        资源类型：1菜单 2功能
 * @property string $res_code        资源编码(唯一)
 * @property string $res_url         url链接
 * @property string $res_icon        菜单图标：class名称
 * @property int    $res_order       菜单排序
 * @property int    $res_state       资源状态：0禁用 1启用
 * @property int    $is_leaf         控制菜单展示，是否是叶子：0否 1是
 * @property int    $is_open         是否展开：0否 1是
 * @property int    $is_system       是否系统参数：0否 1是
 * @property string $remark          备注
 * @property int    $create_user_id  创建人
 * @property string $create_time     创建时间
 * @property int    $update_user_id  修改人
 * @property string $update_time     修改时间
 * @property int    $op_status       业务操作状态（0:默认 1:删除）
 * @property string $op_update_time  业务更新时间
 */
class SysResModel extends Model
{

    protected $table = "t_sys_res";

    protected $sysUserRoleTable = "sys_user_role";

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/8/14 17:34
     *
     */
    public function resList($data, $page, $pageSize)
    {
        $map = [];
        if (!empty($data['resId'])) {
            $map[] = ['res_id', "=", $data['resId']];
        }

        if (!empty($data['parentId'])) {
            $map[] = ['parent_id', "=", $data['parentId']];
        }

        $res = Db::name($this->table)
            ->where($map)
            ->whereRaw('is_delete = 0 and op_status = 0')
            ->order("res_order", "desc")
            ->paginate($pageSize, false, ['page' => $page]);

        return $res;
    }

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/8/14 21:10
     *
     */
    public function getUserSubMenuList($data)
    {
        $map = [];
        if (empty($data['userId'])) {
            $map[] = ['r.user_id', "=", $data['userId']];
        }

        $res = Db::name($this->table)
            ->alias("t")
            ->distinct(true)
            ->field(
                "t.res_id, t.res_name, t.parent_id,t.res_type, t.res_code, t.res_url, t.res_icon,t.res_order,
                   t.res_state, t.is_leaf, t.is_open, t.is_system, t.remark"
            )
            ->join("t_sys_role_res rm", "t.res_id = rm.res_id", "left")
            ->join("t_sys_user_role r", "r.role_id = rm.role_id", "left")
            ->join("t_sys_role sr", "sr.role_id = rm.role_id", "left")
            ->whereRaw("t.res_state = 1 AND sr.role_state = 1 and t.is_delete = 0 and t.op_status = 0")
            ->where($map)
            //            ->order(" t.res_order", "desc")
            //            -> buildSql();
            ->select();

        //        echo $res; exit;
        return $res;
    }

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/8/27 15:27
     *
     */
    public function getCurUserMenu($roleId)
    {
        $res = Db::name($this->table)
            ->field('sr.res_name title, "icon-text" icon, sr.res_url href, "false" spread, res_code resCode')
            ->alias('sr')
            ->join('t_sys_role_res srr', 'sr.res_id = srr.res_id', 'left')
            ->whereRaw('sr.is_delete = 0 and sr.op_status = 0 and sr.parent_id != -1')
            ->where(['srr.role_id' => $roleId])
            ->order('sr.res_order', 'asc')
            ->select();

//        var_dump( $res); exit;
        return $res;
    }
}