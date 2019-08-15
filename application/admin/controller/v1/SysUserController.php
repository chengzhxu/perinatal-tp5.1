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


use app\admin\model\SysUserModel;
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
     * @author   rule
     * @datetime 2019/8/13 16:31
     *
     */
    public function addUser(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, ' The Content-Type is not application/json');
        }
        //当前用户信息
        $userInfo = $request->adminUserInfo;
        $data = $request->param();
        $validate = new SysUseValidate();
        if (!$validate->scene("add")->check($data)) {

            self::returnMsg("999", [], $validate->getError());
        }

        $param = CommonUtil::camelCaseToLine($data);

        //密码加密  截取字符串
        $signKey = substr(Config::get("adminapi.sign_key"), 2, 10);
        $pwd = Md5($signKey.$data["password"]);
        $param['user_pwd'] = $pwd;
        $param['create_by'] = $userInfo['userid'];

        $result = SysUserModel::create($param);

        self::returnInfo($result, '添加员工成功');
    }

    /**
     * 方法描述 : 编辑员工信息
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/13 16:35
     *
     */
    public function editUser(Request $request)
    {
        // 判断是否是json格式
        //当前用户信息
        $userInfo = $request->adminUserInfo;
        $data = $request->param();
        $validate = new SysUseValidate();
        if (!$validate->scene("edit")->check($data)) {

            self::returnMsg("999", [], $validate->getError());
        }
        // 用户是否已删除
        $check = SysUserModel::find(['id', $data['id']]);
        if ($check['is_delete'] == 1 || $check['op_status'] == 1) {

            self::returnMsg(6601, [], Error::message(6601));
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['update_by'] = $userInfo['userid'];
        $sysUserModel = new SysUserModel();
        $updateResult = $sysUserModel->save(
            $param,
            [
                'id' => $data['id'],
            ]
        );

        self::returnInfo($updateResult, '更新员工信息成功!');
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
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, ' The Content-Type is not application/json');
        }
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
                'update_by'      => $userInfo['userid'],
            ],
            [
                'id' => $data['id'],
            ]
        );

        self::returnInfo($delResult, '删除员工信息成功!');
    }

    /**
     * 方法描述 : 查看员工信息
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/13 16:35
     *
     */
    public function findUser(Request $request)
    {

        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, ' The Content-Type is not application/json');
        }
        $userInfo = $request->adminUserInfo;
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

        self::returnMsg(200, $result);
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
     * @author   rule
     * @datetime 2019/8/14 21:38
     *
     */
    public function addRole(Request $request) {

    }

    /**
     * 方法描述 : 当前用户列表
     *
     * @author   rule
     * @datetime 2019/8/14 21:39
     *
     */
    public function roleList() {

    }
}