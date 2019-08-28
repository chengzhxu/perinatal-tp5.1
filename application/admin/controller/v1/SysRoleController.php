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
use app\admin\model\SysResModel;
use app\admin\model\SysRoleModel;
use app\admin\model\SysRoleResModel;
use app\admin\model\SysUserModel;
use app\admin\model\SysUserRoleModel;
use app\admin\validate\SysRoleValidate;
use app\admin\validate\SysUseValidate;
use app\utils\AdminConstant;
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
     * 方法描述: 删除角色 和菜单信息
     *
     * @author   rule
     * @datetime 2019/8/13 18:09
     *
     */
    public function delRole($roleId)
    {
        $userInfo = \request()->adminUserInfo;


        // 解除绑定关系在删除

        SysUserRoleModel::where(['role_id' => $roleId]) -> find();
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
                'update_user_id' => $userInfo['userId'],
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

        if ($roleState == $sysRoleModel['role_state'] && ($roleState == 1 || $roleState == 0)) {

            self::returnMsg(8001, [], sprintf(Error::message(8001), $roleState ? "启用" : "禁用"));
        }
        //启用禁用
        $updateFlag = SysRoleModel::where(['role_id' => $roleId,])->update(
            ['role_state' => $roleState, 'update_user_id' => $userInfo['userId']]
        );

        self::returnInfo($updateFlag, sprintf(Error::message(8001), $roleState ? "启用" : "禁用"));
    }

    /**
     * 方法描述 : 授权 删除历史资源在 重新创建资源信息
     *
     * @param Request $request
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/8/26 18:48
     */
    public function authorization(Request $request)
    {
        $data = $request->param();

        //删除历史资源
        $sysRoleResModel = new SysRoleResModel();

        $sysRoleResModel ->where(['role_id' => $data['roleId']]) -> delete();

        if (!empty($data['roleId']) && !empty($data['resIds'])) {

            $resIds = explode(",", $data['resIds']);
            for ($i = 1; $i < count($resIds); $i++) {
                $sysRoleResModel = new SysRoleResModel();
                $sysRoleResModel->save(
                    [
                        'role_id' => $data['roleId'],
                        'res_id'  => $resIds[$i],
                    ]
                );
            }
        }

        self::returnMsg(200, [], '授权成功');
    }

    /**
     * 方法描述 :
     *
     *
     * @author   rule
     * @datetime 2019/8/26 19:45
     *
     */
    public function getResList(Request $request)
    {
        $data = $request->param();

        $result = SysRoleResModel::where(['role_id' => $data['roleId']])->select()->toArray();

        $sysRoleList = self::getResIdList($result);
        $sysRes = new SysResModel();

        $sysResData = $sysRes->resList($data, AdminConstant::PAGE_MIN, AdminConstant::PAGE_SIZE_MAX)->toArray();

        $resultData = array();
        if (!empty($sysResData) && !empty($sysResData['data'])) {
            $sysResData = $sysResData['data'];
            for ($i = 0; $i < count($sysResData); $i++) {
                $data = [
                    'open'    => true,
                    'id'      => $sysResData[$i]['res_id'],
                    'pId'     => $sysResData[$i]['parent_id'],
                    'name'    => $sysResData[$i]['res_name'],
                    'nocheck' => false,
                ];
                if (in_array($sysResData[$i]['res_id'], $sysRoleList)) {
                    $data['checked'] = true;
                }
                if (0 == $sysResData[$i]['parent_id']) {
                    $rootFlag = ['rootFlag' => '1'];
                } else {
                    $rootFlag = ['rootFlag' => '0'];
                }

                $data['attrs'] = $rootFlag;

                array_push($resultData, $data);
            }
        }

        self::returnMsgToCamelCase(200, CommonUtil::camelCase($resultData));
    }

    /**
     * 方法描述
     *
     * @param $sysRoleResList : 资源列表信息
     * @return array
     * @author   rule
     * @datetime 2019/8/27 10:51
     *
     */
    private function getResIdList($sysRoleResList)
    {
        $a = array();
        if (!empty($sysRoleResList)) {
            for ($i = 0; $i < count($sysRoleResList); $i++) {

                array_push($a, $sysRoleResList[$i]['res_id']);
            }
        }

        return $a;
    }

}