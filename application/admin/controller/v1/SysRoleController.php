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


use app\admin\model\SysDictNewModel;
use app\admin\model\SysRoleModel;
use app\admin\model\SysUserModel;
use app\admin\validate\SysRoleValidate;
use app\admin\validate\SysUseValidate;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use app\utils\Error;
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

    use AdminSend;

    /**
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

        self::returnMsgToCamelCase(200, $result);
    }

    /**
     * 方法描述 : 新增角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function addRole(Request $request)
    {
        self::checkJson($request);

        $data = $request->param();
        //检查角色是否存在
        $validate = new SysRoleValidate();
        if (!$validate->scene('add')->check($data)) {

            self::returnMsg(999, [], $validate->getError());
        }
        $userInfo = $request->adminUserInfo;

        //检查是否存在
        $checkRole = SysRoleModel::where(
            [
                'role_name' => $data['roleName'],
            ]
        )->find();

        if (!empty($checkRole)) {
            self::returnMsg(999, [], '角色信息已存在!');
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['create_user_id'] = $userInfo['userId'];

        SysRoleModel::create($param);

        self::returnMsg(200, [], '新增角色成功');
    }

    /**
     * 方法描述 : 编辑角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function editRole(Request $request)
    {
        self::checkJson($request);

        $data = $request->param();
        $userInfo = $request->adminUserInfo;

        //检查角色是否存在
        $validate = new SysRoleValidate();
        if (!$validate->scene("add")->check($data)) {

            self::returnMsg("999", [], $validate->getError());
        }


        $check = SysRoleModel::where(
            [
                'role_id'   => $data['roleId'],
                'is_delete' => 0,
            ]
        )->find();
        if ($check['is_delete'] == 1 || $check['op_status'] == 1) {

            self::returnMsg(6601, [], Error::message(6601));
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['update_user_id'] = $userInfo['userId'];

        $sysRoleModel = new SysRoleModel();
        $updateResult = $sysRoleModel->save(
            $param,
            [
                "role_id" => $param["role_id"],
            ]
        );

        self::returnInfo($updateResult, '更新角色信息成功!');
    }

    /**
     * 方法描述: 删除角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function delRole($roleId)
    {
        $userInfo = \request()->adminUserInfo;
        $sysRoleModel = SysRoleModel::where(
            [
                'role_id' => $roleId,
            ]
        )->find();

        if ($sysRoleModel['is_delete'] == 1 || $sysRoleModel['op_status'] == 1) {

            self::returnMsg(3301, [], '字典信息已删除');
        }

        $updateFlag = SysRoleModel::where(
            [
                'role_id' => $roleId,
            ]
        )->update(
            [
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
                'update_user_id'      => $userInfo['userId'],
            ]
        );

        self::returnInfo($updateFlag, '删除角色信息成功!');
    }

    /**
     * 方法描述 : 启用角色
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function enableRole($roleId, $roleState)
    {
        $userInfo = \request()->adminUserInfo;
        $sysRoleModel = SysRoleModel::where(
            [
                'role_id' => $roleId,
            ]
        )->find();

        if ($sysRoleModel['is_delete'] == 1 || $sysRoleModel['op_status'] == 1) {

            self::returnMsg(3301, [], '角色信息已删除');
        }

        if($roleState == $sysRoleModel['role_state'] && ($roleState == 1 || $roleState ==0)) {

            self::returnMsg(8001, [], sprintf(Error::message(8001), $roleState ? "启用" : "禁用"));
        }
        //启用禁用
        $updateFlag = SysRoleModel::where(['role_id' => $roleId,])->update(['role_state' => $roleState,'update_user_id' => $userInfo['userId']]);

        self::returnInfo($updateFlag, sprintf(Error::message(8001), $roleState ? "启用" : "禁用"));
    }
}