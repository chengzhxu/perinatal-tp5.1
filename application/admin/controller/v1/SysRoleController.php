<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysRoleController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/13 18:04
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;


use app\admin\model\SysRoleModel;
use app\utils\AdminSend;
use think\Controller;
use think\Request;

/**
 * Class SysRoleController
 *
 * @datetime    2019/8/13 18:05
 * @description : 角色管理
 * @package     app\admin\controller\v1
 */
class SysRoleController extends Controller
{

    use AdminSend;    /**
     * 方法描述 : 角色列表
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function listRole(Request $request)
    {
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $sysRoleModel = new SysRoleModel();
        $result = $sysRoleModel->listRole($data, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 新增角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function addRole()
    {

        self:

    }

    /**
     * 方法描述 : 编辑角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function editRole()
    {

    }

    /**
     * 方法描述: 删除角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function delRole()
    {

    }

    /**
     * 方法描述 : 启用角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function enableRole()
    {

    }
}