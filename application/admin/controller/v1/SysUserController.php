<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysUserController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/13 15:59
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;


use app\admin\model\SysRoleModel;
use app\admin\model\SysUserModel;
use app\admin\model\SysUserRoleModel;
use app\admin\validate\SysUseValidate;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use app\utils\Error;
use think\Controller;
use think\facade\Config;
use think\Request;

/**
 * Class SysUserController
 *
 * @datetime    2019/8/13 16:28
 * @description : 员工信息
 * @package     app\admin\controller\v1
 */
class SysUserController extends Controller
{

    use AdminSend;

    /**
     * 方法描述 : 添加员工信息
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/13 16:31
     */
    public function addUser(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, [], ' The Content-Type is not application/json');
        }
        //当前用户信息
        $userInfo = $request->adminUserInfo;
        $data = $request->post();
        $validate = new SysUseValidate();
        if (!$validate->scene("add")->check($data)) {

            self::returnMsg("999", [], $validate->getError());
        }

        $checkName =
            SysUserModel::where(["user_name" => $data['userName'], "is_delete" => 0, "op_status" => 0])->find();
        if (!empty($checkName)) {

            self::returnMsg(999, [], '账号已存在');
        }

        $checkMobile = SysUserModel::where(["mobile" => $data['mobile'], "is_delete" => 0, "op_status" => 0])->find();
        if (!empty($checkMobile)) {
            self::returnMsg(999, [], '手机号信息已存在');
        }

        $checkHospitalId = SysUserModel::where(["hospital_id" => $data['hospitalId'], "is_delete" => 0, "op_status" => 0])->find();
        if (!empty($checkHospitalId)) {
            self::returnMsg(999, [], '医院信息已存在');
        }
        $param = CommonUtil::camelCaseToLine($data);

        //密码加密  截取字符串
        $signKey = substr(Config::get("adminapi.sign_key"), 2, 10);
        $pwd = Md5($signKey.$data["userPwd"]);
        $param['user_pwd'] = $pwd;
        $param['create_by'] = $userInfo['userId'];

        $sysUserModel = new SysUserModel();
        //        var_dump($param);exit;
        $result = $sysUserModel->insert($param);

        if ($result >= 1) {

            self::returnInfo(200, '添加员工成功');
        } else {

            self::returnInfo(999, '添加员工失败');
        }
    }

    /**
     * 方法描述 : 编辑员工信息
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/13 16:35
     */
    public function editUser(Request $request)
    {
        // 判断是否是json格式
        //当前用户信息
        $userInfo = $request->adminUserInfo;
        $data = $request->put();
        $validate = new SysUseValidate();
        if (!$validate->scene("edit")->check($data)) {

            self::returnMsg("999", [], $validate->getError());
        }
        // 用户是否已删除
        $check = SysUserModel::find(['id', $data['id']]);
        if ($check['is_delete'] == 1 || $check['op_status'] == 1) {

            self::returnMsg(6601, [], Error::message(6601));
        }

        $checkMobile = SysUserModel::where(["mobile" => $data['mobile'], "is_delete" => 0, "op_status" => 0])->find();
        if (!empty($checkMobile) && $checkMobile['mobile'] != $data['mobile']) {

            self::returnMsg(999, [], '手机号信息已存在');
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['update_by'] = $userInfo['userId'];
        $sysUserModel = new SysUserModel();
        $updateResult = $sysUserModel->save(
            $param,
            [
                'id' => $data['id'],
            ]
        );
        if ($updateResult >= 1) {

            self::returnInfo(200, '更新员工信息成功!');
        } else {

            self::returnInfo(999, '更新员工信息失败!');
        }
    }

    /**
     * 方法描述 : 删除员工信息
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/13 16:35
     *
     */
    public function delUser(Request $request)
    {
        $userInfo = $request->adminUserInfo;
        $data = $request->param();
        // 用户是否已删除
        $check = SysUserModel::find(['id', $data['id']]);
        if ($check['is_delete'] == 1 || $check['op_status'] == 1) {

            self::returnMsg(6601, [], Error::message(6601));
        }
        // 更新信息
        $delResult = SysUserModel::update(
            [
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
                'update_by'      => $userInfo['userId'],
            ],
            [
                'id' => $data['id'],
            ]
        );

        if (!empty($delResult)) {

            self::returnInfo(200, '删除员工信息成功!');
        } else {

            self::returnInfo(200, '删除员工信息失败!');
        }
    }

    /**
     * 方法描述 : 查看员工信息
     *
     * @param $id
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/13 16:35
     */
    public function findUser($id)
    {

        $sysUserModel = new SysUserModel();
        $sysUserModelRes = $sysUserModel->where(['id' => $id])->find()->toArray();

        $result = CommonUtil::camelCase($sysUserModelRes);

        self::returnMsg(200, $result, '');
    }


    /**
     * 方法描述 : 员工列表信息
     *
     * @param Request $request
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/13 16:39
     *
     */
    public function listUser(Request $request)
    {
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $sysUserModel = new SysUserModel();
        $result = $sysUserModel->listUser($data, $page, $pageSize);

        self::returnMsgToCamelCase(200, CommonUtil::camelCase($result));
    }

    /**
     * 方法描述
     *
     * @param $check
     * @param $message
     * @author   rule
     * @datetime 2019/8/13 17:57
     *
     */
    public static function returnInfo($check, $message)
    {
        if ($check >= 1) {

            self::returnMsg(200, [], $message);
        } else {

            self::returnMsg(111);
        }
    }

    /**
     * 方法描述 : 设置用户角色
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/14 21:38
     */
    public function addRole(Request $request)
    {
        self::checkJson($request);

        $data = $request->param();

        $userRole = new SysUserRoleModel();
        //检查是否存在
        $userRole = $userRole->where(
            [
                'user_id' => $data['userId'],
            ]
        )->find();

        $param = CommonUtil::camelCaseToLine($data);
        if (empty($userRole)) {

            $userRole->insert($param);
        } else {

            $userRole->save($param);
        }

        self::returnMsg(200, [], '设置角色成功');
    }

    /**
     * 方法描述 : 当前用户列表
     *
     * @author   rule
     * @datetime 2019/8/14 21:39
     *
     */
    public function roleList()
    {
        $sysRoleModel = new SysRoleModel();
        $result = $sysRoleModel->field("role_id,role_name,remark")->all()->toArray();
        $resultList = CommonUtil::camelCase($result);

        self::returnMsg(200, $resultList, '角色列表');
    }


    /**
     * 方法描述 : 设置用户角色
     *
     * @param Request $request : 请求参数
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/22 17:29
     */
    public function saveUserRole(Request $request)
    {
        $data = $request->post();
        $userInfo = $request->adminUserInfo;
        $sysUserRoleModel = new SysUserRoleModel();

        $data = CommonUtil::camelCaseToLine($data);
        $check = $sysUserRoleModel -> where(['user_id' => $data['user_id']]) -> find();
        if(!empty($check)) {

            $data['id'] = $check['id'];
        }

        $data['create_by'] = $userInfo['userId'];
        $data['create_time'] = date('Y-m-d', time());

        $sysUserRoleModel-> save($data);

        self::returnMsg(200);
    }
}