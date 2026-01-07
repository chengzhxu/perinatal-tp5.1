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

use app\admin\model\HospitalModel;
use app\admin\model\RoleModel;
use app\admin\model\SysRoleModel;
use app\admin\model\SysUserModel;
use app\admin\model\SysUserRoleModel;
use app\admin\validate\PermissionsValidate;
use app\admin\validate\SysUseValidate;
use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use app\utils\Error;
use think\Controller;
use think\facade\Config;
use think\Request;

/**
 * Class PermissionsController
 *
 * @datetime    2020:07:27 10:36:30
 * @description : 权限管理
 * @package     app\admin\controller\v1
 */
class PermissionsController extends Controller
{

    use AdminSend;

    /**
     * 方法描述 查询权限列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-27 10:36:30
     */
    public function getPermissionsList(Request $request)
    {

        $page     = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);
        $resId    = $request->get("resId", '');
        $parentId = $request->get("parentId", '');

        $weiXin = new Weixin();
        $where  = [
            ['is_delete', '=', 0],

        ];
        if ($resId != '') {
            $where[] = ['id', "=", $resId];
        }

        if ($parentId != '' && $parentId != 0) {
            $where[] = ['parent_id', "=", $parentId];
        }

        $result = $weiXin->selectCommon('t_permissions_list', $where, '', $page, $pageSize);

        self::returnMsg(200, $result);
    }

    public function getPermissionsTree(Request $request)
    {

        $where = [
            ['is_delete', '=', 0],
        ];

        $bloodSugarModel = new BloodSugarModel();
        $res             = $bloodSugarModel->selectCommon('t_permissions_list', $where, 'id, parent_id pId, model_name name');
        $resList         = CommonUtil::camelCase($res);

        self::returnMsg(200, $resList);
    }

    /**
     * 方法描述 新增权限管理
     *
     * @param Request $request
     * @param Request $request
     * @author   zhd
     * @date     2020-07-27 10:36:30
     */
    public function insertPermissions(Request $request)
    {
        $userInfo = $request->adminUserInfo;

        $creteBy = $userInfo['userId'];

        $permissionsValidate = new PermissionsValidate();
        $data                = $request->post();
        if ( !$permissionsValidate->scene('add')->check($data)) {
            self::returnMsg(4400, $permissionsValidate->getError());
        }

        $weiXin = new Weixin();
        $count  = $weiXin->queryCommon('t_permissions_list', ['model_code' => $data['modelCode'], 'is_delete' => 0], 'id');
        if ( !empty($count) && $count['id'] != NULL) {
            self::returnMsg(4400, [], '模块Code已存在!');
        }

        $weiXin->insertCommon('t_permissions_list',
            [
                'model_code' => $data['modelCode'],
                'model_name' => $data['modelName'],
                'create_by'  => $creteBy,
                'parent_id'  => $data['parentId'],
                'res_order'  => $data['resOrder'],
                'res_type'   => $data['resType'],
            ]);

        self::returnMsg();
    }

    /**
     * 方法描述 删除权限
     *
     * @param
     * @param Request $request
     * @author   zhd
     * @date     2020-07-27 10:36:30
     */
    public function updatePermissions(Request $request)
    {
        $userInfo = $request->adminUserInfo;

        $creteBy       = $userInfo['userId'];
        $permissionsId = $request->put("permissionsId", '');

        if ($permissionsId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_permissions_list', ['id' => $permissionsId, 'is_delete' => 0], ['is_delete' => 1, 'create_by' => $creteBy]);

        self::returnMsg();
    }

    /**
     * 方法描述  查询角色列表
     *
     * @param    $request
     * @name time
     * @author   zhd
     * @date     2020-07-27 13:43:30
     */
    public function getRoleList(Request $request)
    {

        $page     = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);

        $weiXin = new Weixin();
        $result = $weiXin->selectCommon('t_role_list', [], '*', $page, $pageSize);

        self::returnMsg(200, $result);
    }


    public function firstRole(Request $request)
    {
        $page     = $request->param('page', 1);
        $pageSize = $request->param('limit', 10);
        $keyword  = $request->param('keyword', '');

        $map = [];
        if ($keyword) $map[] = ['role_name', "like", '%' . $keyword . '%'];

        $field = 'id, role_name name';
        $data = RoleModel::where(
            [
                'is_delete' => 0,
            ]
        )->where($map)->field($field)->paginate($pageSize, FALSE, ['page' => $page])->toArray();

        $result = [
            'code'  => 0,
            'msg'   => '成功',
            'count' => $data['total'],
            'data'  => $data['data'],
        ];

        return json($result);
    }

    /**
     * 方法描述 为角色分配权限
     *
     * @param    $request
     * @name          time
     * @author   zhd
     * @date     2020-07-27 13:54:30
     */
    public function assignPermissions(Request $request)
    {

        $data                = $request->post();
        $permissionsValidate = new PermissionsValidate();
        if ( !$permissionsValidate->scene('assignPermissions')->check($data)) {
            self::returnMsg(4400);
        }

        $userInfo = $request->adminUserInfo;

        $creteBy = $userInfo['userId'];

        $weiXin         = new Weixin();
        $permissionsIds = explode(',', rtrim($data['resIds'], ','));
        if ( !empty($permissionsIds)) {
            // 删除所有的权限
            $weiXin->updateCommon('t_permissions_role', ['role_id' => $data['roleId'], 'is_delete' => 0], ['is_delete' => 1]);
            foreach ($permissionsIds as $item => $value) {
                $weiXin->insertCommon('t_permissions_role', ['role_id' => $data['roleId'], 'permissions_id' => $value, 'create_by' => $creteBy]);
            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询角色权限
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-27 19:48:30
     */
    public function selectRolePermissionsList(Request $request)
    {

        $roleId = $request->get("roleId", '');
        if ($roleId == '') {
            self::returnMsg(4400);
        }

        $bloodSugarModel = new BloodSugarModel();

        // 查询角色已有的权限
        $data = $bloodSugarModel->selectCommon('t_permissions_role', ['role_id' => $roleId, 'is_delete' => 0], 'permissions_id, role_id');

        $array = [];
        if ( !empty($data)) {
            foreach ($data as $i => $v) {
                $array[$v['permissions_id']] = $v;
            }
        }

        // 查询所有的权限
        $list       = $bloodSugarModel->selectCommon('t_permissions_list', ['is_delete' => 0], 'id, parent_id, model_name');
        $resultData = [];
        if ( !empty($list)) {
            foreach ($list as $item => $value) {
                $data = [
                    'open'    => TRUE,
                    'id'      => $value['id'],
                    'pId'     => $value['parent_id'],
                    'name'    => $value['model_name'],
                    'nocheck' => FALSE,
                ];

                if ( !empty($array) && isset($array[$value['id']])) {
                    $data['checked'] = TRUE;
                }

                if (0 == $value['parent_id']) {
                    $rootFlag = ['rootFlag' => '1'];
                } else {
                    $rootFlag = ['rootFlag' => '0'];
                }

                $data['attrs'] = $rootFlag;

                array_push($resultData, $data);
            }
        }

        self::returnMsg(200, $resultData);
    }

    /**
     * 方法描述 新增角色
     *
     * @param    $request
     * @name          time
     * @param Request $request
     * @author   zhd
     * @date     2020-07-27 20:24:30
     */
    public function insertRole(Request $request)
    {

        $data                = $request->post();
        $permissionsValidate = new PermissionsValidate();

        if ( !$permissionsValidate->scene('insertRole')->check($data)) {
            self::returnMsg(4400);
        }

        $userInfo = $request->adminUserInfo;

        $creteBy = $userInfo['userId'];

        $weiXin = new Weixin();
        $weiXin->insertCommon('t_role_list', ['role_name' => $data['roleName'], 'create_by' => $creteBy]);

        self::returnMsg();
    }


}