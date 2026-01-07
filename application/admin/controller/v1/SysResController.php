<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysResController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/14 13:35
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;


use app\admin\model\SysResModel;
use app\admin\validate\SysResValidate;
use app\utils\AdminConstant;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use think\Controller;
use think\exception\DbException;
use think\Request;

/**
 * Class SysResController
 *
 * @datetime    2019/8/14 13:36
 * @description : 资源菜单信息表
 * @package     app\admin\controller\v1
 */
class SysResController extends Controller
{

    use AdminSend;

    /**
     * 方法描述 : 资源分页管理
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/14 13:38
     *
     */
    public function resList(Request $request)
    {
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 100);
        $data = $request->param();

        $sysResModel = new SysResModel();
        $result = $sysResModel->resList($data, $page, $pageSize);

        self::returnMsgToCamelCase(200, $result);

    }

    /**
     * 方法描述 :  获取页面资源树
     *
     * @author   rule
     * @datetime 2019/8/14 13:39
     *
     */
    public function resTree(Request $request)
    {
        $list = SysResModel::where(['is_delete' => 0, 'op_status' => 0])->
        field(
            "res_id id, parent_id pId, res_name name"
        ) -> select()->toArray();

        $resList = CommonUtil::camelCase($list);

        //self::returnMsg(200, self::classificationMenu($resList, AdminConstant::ADMIN_MENU_ROOT, 0), '成功');

        self::returnMsg(200, $resList, '成功');
    }

    /**
     * 方法描述 : 无限极递归分类
     *
     * @param $arr   :  数组
     * @param $resId : 资源id
     * @param $level : 等级
     * @return array : 返回数组
     * @author   rule
     * @datetime 2019/8/14 19:54
     *
     */
    private function classificationMenu($arr, $resId, $level)
    {
        $list = array();
        foreach ($arr as $k => $v) {
            if ($v['parentId'] == $resId) {
                $v['level'] = $level;
                $v['subList'] = self::classificationMenu($arr, $v['resId'], $level + 1);
                $list[] = $v;
            }
        }

        return $list;
    }

    /**
     * 方法描述 : 获取页面资源树
     *
     * @param $redId
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/8/14 13:40
     */
    public function geTrees($resId)
    {
        $result = SysResModel::where(
            [
                "res_id"    => $resId,
                "is_delete" => 0,
                "op_status" => 0,
            ]
        )->find()->toArray();
        if (empty($result)) {

            self::returnMsg(999, [], '资源信息已被删除或已删除');
        }

        self::returnMsg(200, CommonUtil::camelCase($result), '资源信息');
    }

    /**
     * 方法描述 : 获取页面资源树
     *
     * @author   rule
     * @datetime 2019/8/14 13:41
     *
     */
    public function addRes(Request $request)
    {
        self::checkJson($request);
        $data = $request->param();

        $userInfo = $request ->adminUserInfo;

        //检查角色是否存在
        $validate = new SysResValidate();
        //新增删除判断
        if (empty($data['resId'])) {
            if (!$validate->scene("add")->check($data)) {

                self::returnMsg("999", [], $validate->getError());
            }
            //资源id判断
            self::checkName($data);

            self::checkCode($data);
            $param = CommonUtil::camelCaseToLine($data);
            $param['create_user_id'] = $userInfo['userId'];
            SysResModel::create($param);

            self::returnMsg(200, [], '新增菜单成功！');
        } else {
            if (!$validate->scene("edit")->check($data)) {

                self::returnMsg("999", [], $validate->getError());
            }
            $sysResModel = SysResModel::where(['res_id' => $data['resId']])->find();
            //            var_dump($data['resName'], $sysResModel['res_name']);exit;
            if ($data['resName'] != $sysResModel['res_name']) {

                self::checkName($data);
            }

            if ($data['resCode'] != $sysResModel['res_code']) {
                self::checkCode($data);
            }

            $param = CommonUtil::camelCaseToLine($data);
            $param['update_user_id'] = $userInfo['userId'];
            $sysResModel = new SysResModel();
            $updateFlag = $sysResModel->save(
                $param,
                [
                    "res_id" => $data["resId"],
                ]
            );

            self::returnInfo($updateFlag, '更新资源信息成功');
        }
    }

    /**
     * 方法描述 : 检查资源名称
     *
     * @param $data
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/14 16:45
     *
     */
    private function checkName($data)
    {
        $checkName = SysResModel::where(['res_name' => $data['resName']])->find();
        if (!empty($checkName)) {

            self::returnMsg(999, [], '该资源名称已存在');
        }
    }

    /**
     * 方法描述 : 检查资源Code
     *
     * @param $data
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/14 16:46
     *
     */
    private function checkCode($data)
    {
        $checkCode = SysResModel::where(['res_code' => $data['resCode']])->find();
        //资源名称判断
        if (!empty($checkCode)) {

            self::returnMsg(999, [], '该资源编码已存在');
        }
    }

    /**
     * 方法描述 : 检查是否存在子节点，存在提示
     *
     * @param $id id
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @datetime 2019/8/14 13:41
     * @author   rule
     */
    public function delRes($id)
    {
        //检查
        $check = SysResModel::where(['res_id' => $id])->find();
        if (empty($check) && ($check['is_delete'] == 1 || $check['op_status'] == 1)) {

            self::returnMsg(999, [], '资源信息已删除');
        }

        $userInfo = request() -> adminUserInfo;
        $checkCount = SysResModel::where(["parent_id" => $id,])->count("res_id");
        if ($checkCount > 0) {

            self::returnMsg(999, [], '请先删除子节点');
        }

        $updateFlag = SysResModel::update(
            ['op_status' => 1, 'update_user_id' => $userInfo['userId'], 'op_update_time' => date('Y-m-d H:i:s', time())],
            ['res_id' => $id]
        );

        self::returnMsg(200, [], '删除成功');
    }

    /**
     * 方法描述 : 获取导航菜单列表
     *
     * @param Request $request : 请求参数
     * @author   rule
     * @datetime 2019/8/14 13:42
     *
     */
    public function getMenuList(Request $request)
    {
        $userInfo = $request-> adminUserInfo;
        $data = $request -> param();
        $data["userId"] = $userInfo["userId"];
        $sysResModel = new SysResModel();
        $result = $sysResModel ->getUserSubMenuList($data);
        //self::returnMsg(200, self::classificationMenu($result, AdminConstant::ADMIN_MENU_ROOT, 0)
        self::returnMsg(200, self::returnMsg(200, self::classificationMenu(CommonUtil::camelCase($result), AdminConstant::ADMIN_MENU_ROOT, 0), '导航菜单列表'));
        //self::returnMsg(200, self::returnMsg(200, CommonUtil::camelCase($result), '导航菜单列表'));
    }


    /**
     * 方法描述 : 获取当前用户信息
     *
     * @author   rule
     * @datetime 2019/8/27 15:25
     *
     */
    public function getCurUserMenu(Request $request)
    {

        $userInfo = $request-> adminUserInfo;

        $sysResModel = new SysResModel();

        $data = $sysResModel-> getCurUserMenu($userInfo['roleId']);

        self::returnMsg(200, CommonUtil::camelCase($data));
    }
}