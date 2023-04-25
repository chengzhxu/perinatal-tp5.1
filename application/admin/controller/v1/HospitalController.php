<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 11:41
 */

namespace app\admin\controller\v1;

use app\admin\model\HospitalModel;
use app\admin\model\HospitalOutpatientModel;
use app\admin\model\OutpatientModel;
use app\admin\validate\HospitalValidate;
use app\common\model\SysDictModel;
use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\InterventionModel;
use app\utils\AdminConstant;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use app\utils\Constant;
use think\Controller;
use think\Db;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\DbException;
use think\facade\Log;
use think\Request;

/**
 * Class HospitalController
 *
 * @datetime    2019/8/15 14:12
 * @description :
 * @package     app\admin\controller\v1
 */
class HospitalController extends Controller
{
    use AdminSend;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * @param Request $request
     * @throws DbException
     */
    public function get(Request $request)
    {
        $id       = $request->param('id', 0);
        $name     = $request->param('name');
        $data     = $request->param();
        $pages    = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $hospitalModel = new HospitalModel();

        $id = 0;
        if ($id === 0) {
            $where = ['is_delete' => 0];

            $data = $hospitalModel->get($where, $pageSize, $pages, $data);
        } else {

            $data['data'] = $hospitalModel->hospitalInfoByDoctor($id, $name, 1);
        }

        return self::returnMsgToCamelCase(200, $data);
    }


    /**
     * 方法描述
     *
     * @param Request $request
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/23 17:46
     *
     */
    public function hospitalList(Request $request)
    {

        $userInfo   = $request->adminUserInfo;
        $hospitalId = $userInfo['hospitalId'];

        $page     = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data     = $request->param();

        if ($hospitalId != 0) {
            $hospitalArr = self::tree(self::hospitalAll(), $hospitalId);
            array_push($hospitalArr, $hospitalId);

            $data['id'] = $hospitalArr;
            //            array_push($data, ['id', 'in', $hospitalArr]);
        }

        $hospitalModel = new HospitalModel();
        $result        = $hospitalModel->hospitalList($data, $page, $pageSize);

        self::returnMsgToCamelCase(200, CommonUtil::camelCase($result));
    }

    /**
     * 方法描述 : 添加医院信息
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author   rule
     * @datetime 2019/8/23 19:12
     */
    public function add(Request $request)
    {
        Db::startTrans();
        try {
            $data = $request->post();
            self::checkJson($request);

            $userInfo = $request->adminUserInfo;

            $validate = new HospitalValidate();
            if ( !$validate->scene('add')->check($data)) {

                self::returnMsg(999, [], $validate->getError());
            }

            $checkName = HospitalModel::where(["name" => $data['name']])->find();
            if ( !empty($checkName)) {
                self::returnMsg(999, [], '医院信息已存在，请勿重复添加');
            }

            $outpatientId = $data['outpatientId'];              //门诊ID
            $roleId       = $data['roleId'];                    //角色ID
            unset($data['outpatientId']);
            unset($data['roleId']);
            if (isset($data['outpatientName'])) unset($data['outpatientName']);
            if (isset($data['roleName'])) unset($data['roleName']);

            $param              = CommonUtil::camelCaseToLine($data);
            $param['create_by'] = $userInfo['userId'];
            $hospitalModel      = new HospitalModel();
            $hospitalId         = $hospitalModel->insertGetId($param);

            //设置门诊
            $oMsg = $this->doOutpatient($hospitalId, $outpatientId, $userInfo['userId']);
            if ($oMsg) self::returnMsg(999, [], $oMsg);

            //设置角色
            $rMsg = $this->doHospitalRole($hospitalId, $roleId, $userInfo['userId']);
            if ($rMsg) self::returnMsg(999, [], $rMsg);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $err = [
                'params'  => json_encode($data, JSON_UNESCAPED_UNICODE),
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        self::returnMsg(200, [], '添加医院成功!');
    }

    /**
     * 方法描述 : 添加员工选择医院信息
     *
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @author   rule
     * @datetime 2019/8/27 17:14
     *
     */
    public function firstHospital(Request $request)
    {
        $query    = $request->param();
        $page     = $request->param('page', 1);
        $pageSize = $request->param('limit', 10);
        $map      = [];
        if ( !empty($query['keyword'])) {

            $map[] = ['name', "like", '%' . $query['keyword'] . '%'];
        }

        $data = HospitalModel::where(
            [
                'sup_hospital_id' => 0,
                'is_delete'       => 0,
                'op_status'       => 0,
            ]
        )->where($map)->paginate($pageSize, FALSE, ['page' => $page])->toArray();

        $result = [
            'code'  => 0,
            'msg'   => '成功',
            'count' => $data['total'],
            'data'  => $data['data'],
        ];

        return json($result);
    }

    private function tree($array, $pid)
    {
        $tree = [];
        foreach ($array as $key => $value) {
            if ($value['sup_hospital_id'] == $pid) {
                $value['child'] = self::tree($array, $value['id']);
                if ( !$value['child']) {
                    unset($value['child']);
                }
                $tree[] = $value['id'];
            }
        }

        return $tree;
    }

    /**
     * 方法描述 : 医院信息
     *
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/27 20:29
     *
     */
    public function hospitalAll()
    {
        $hospital = new HospitalModel();
        $data     = $hospital->hospitalAll();

        return $data;
    }

    /**
     * 方法描述 : 修改医院信息
     *
     * @author   rule
     * @datetime 2019/8/28 11:24
     *
     */
    public function edit(Request $request)
    {
        Db::startTrans();
        try {
            self::checkJson($request);
            $userInfo = $request->adminUserInfo;
            $data     = $request->put();

            $validate = new HospitalValidate();
            if ( !$validate->scene('edit')->check($data)) {

                self::returnMsg(999, [], $validate->getError());
            }

            $checkId = HospitalModel::find($data['id']);
            if ($checkId['is_delete'] == 1 || $checkId['op_status'] == 1) {

                self::returnMsg(999, [], '医院信息已删除！');
            }

            if ($checkId['name'] != $data['name']) {
                $checkName = HospitalModel::where(["name" => $data['name']])->find();
                if ( !empty($checkName)) {

                    self::returnMsg(999, [], '医院信息已存在');
                }
            }

            $param              = CommonUtil::camelCaseToLine($data);
            $param['update_by'] = $userInfo['userId'];
            $hospitalModel      = new HospitalModel();
            $hospitalModel->update($param, ["id" => $param['id']]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $err = [
                'params'  => json_encode($data, JSON_UNESCAPED_UNICODE),
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        self::returnMsg(200, [], '修改医院成功!');
    }

    /**
     * 方法描述 : 删除医院信息
     *
     * @author   rule
     * @datetime 2019/8/28 11:38
     *
     */
    public function del($id)
    {

        $userInfo = request()->adminUserInfo;
        if ($id == $userInfo['hospitalId']) {

            self::returnMsg(999, [], '当前账号绑定的医院信息不能删除！');
        }
        if ($id != 0) {
            $hospitalArr = self::tree(self::hospitalAll(), $id);
            if (count($hospitalArr) > 0) {

                self::returnMsg(999, [], '请清空下属医院！');
            }
        }

        $hospitalInfo = HospitalModel::find($id);
        if ($hospitalInfo['is_delete'] == 1 || $hospitalInfo['op_status'] == 1) {

            self::returnMsg(999, [], '医院信息已删除！');
        }
        $hospital = new HospitalModel();
        $hospital->update(
            [
                'update_by'      => $userInfo['userId'],
                'update_time'    => date('Y-m-d H:i:s', time()),
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
            ],
            [
                'id' => $id,
            ]
        );

        self::returnMsg(200, [], '更新成功');
    }


    /**
     * 方法描述 : 医院选择门诊
     *
     *
     * @author   rule
     * @datetime 2019/8/26 19:45
     *
     */
    public function selectOutpatient(Request $request)
    {
        $data            = $request->param();
        $outpatientModel = new OutpatientModel();
        $result          =
            $outpatientModel->outpatientList([], AdminConstant::PAGE_MIN, AdminConstant::PAGE_SIZE_MAX)->toArray();

        $hospitalOutpatient = HospitalOutpatientModel::where(
            [
                "hospital_id" => $data['hospitalId'],
            ]
        )->select()->toArray();

        $resultData = [];
        // 1. 循环门诊 表  2. 循环中间表  匹配上

        if ( !empty($result)) {
            $outpatient = $result['data'];
            for ($i = 0; $i < count($outpatient); $i++) {
                $data = [
                    'id'               => $outpatient[$i]['id'],
                    'outpatient_name'  => $outpatient[$i]['outpatient_name'],
                    'outpatient_level' => $outpatient[$i]['outpatient_level'],
                    'checked'          => 0,
                    'address'          => ''
                ];
                if (empty($hospitalOutpatient)) {
                    $data['checked']              = 0;
                    $data['hospitalOutpatientId'] = NULL;
                } else {
                    for ($j = 0; $j < count($hospitalOutpatient); $j++) {
                        if ($outpatient[$i]['id'] == $hospitalOutpatient[$j]['outpatient_id']) {
                            if ($hospitalOutpatient[$j]['op_status'] == 1) {
                                $data['checked'] = 0;
                            } else {
                                $data['checked'] = 1;
                            }

                            $data['address']              = $hospitalOutpatient[$j]['address'];
                            $data['hospitalOutpatientId'] = $hospitalOutpatient[$j]['id'];
                        }
                    }
                }

                array_push($resultData, $data);
            }
        }

        $pageResult = [
            'page'      => AdminConstant::PAGE_MIN,
            'pageSize'  => AdminConstant::PAGE_SIZE_MAX,
            'total'     => $result['total'],
            'totalPage' => AdminConstant::PAGE_MIN,
        ];

        $result = [
            'data' => CommonUtil::camelCase($resultData),
            'page' => $pageResult,
        ];

        self::returnMsgToCamelCase(200, $result);
    }

    /**
     * 方法描述 : 医院添加门诊信息
     *
     * @param Request $request
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/9/27 16:56
     */
    public function addOutpatient(Request $request)
    {
        $data = $request->param();

        $userInfo = $request->adminUserInfo;
        //删除历史资源
        $hospitalOutpatientModel = new HospitalOutpatientModel();

        //        $hospitalOutpatientModel->where(['hospital_id' => $data['hospitalId']])->delete();

        //查询页面传参和数据库已匹配结果
        $hospitalOutpatient = HospitalOutpatientModel::where(
            [
                ['hospital_id', '=', $data['hospitalId']],
                ['outpatient_id', 'in', explode(",", $data['outpatientIds'])],
            ]
        )->select()->toArray();

        //检查医院所有门诊信息
        $alreadyHospitalOutpatients = HospitalOutpatientModel::where(
            [
                ['hospital_id', '=', $data['hospitalId']],
            ]
        )->select()->toArray();

        $outpatientIds = explode(",", $data['outpatientIds']);

        //新增数组
        $addArray = [];
        //去除数组
        $removeArray = [];
        //新增
        if (empty($hospitalOutpatient)) {
            array_push($addArray, explode(",", $data['outpatientIds']));
        } else {
            for ($i = 0; $i < count($hospitalOutpatient); $i++) {
                for ($j = 0; $j < count($outpatientIds); $j++) {
                    if ($hospitalOutpatient[$i]['outpatient_id'] != $outpatientIds[$j]) {
                        array_push($addArray, $outpatientIds[$j]);
                    }
                }
            }
        }

        $outpatientIdsArray = [];
        if ( !empty($alreadyHospitalOutpatients)) {
            for ($i = 0; $i < count($alreadyHospitalOutpatients); $i++) {
                array_push($outpatientIdsArray, $alreadyHospitalOutpatients[$i]['outpatient_id']);
            }
        }

        print_r($outpatientIdsArray);
        die;
        if ( !empty($outpatientIdsArray)) {
            array_pop($outpatientIdsArray, $outpatientIds);
        }

        print_r($outpatientIdsArray);
        die;

        if ( !empty($data['outpatientIds']) && !empty($data['outpatientIds'])) {

            for ($i = 1; $i < count($outpatientIds); $i++) {
                $hospitalOutpatientModel = new HospitalOutpatientModel();
                $hospitalOutpatientModel->save(
                    [
                        'hospital_id'    => $data['hospitalId'],
                        'outpatient_id'  => $outpatientIds[$i],
                        'create_user_id' => $userInfo['userId'],
                    ]
                );
            }
        }

        self::returnMsg(200, [], '添加门诊成功');
    }

    /**
     * 方法描述 : 门诊激活
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/10/8 7:56
     */
    public function activation(Request $request)
    {
        $data = $request->param();

        $userInfo = $request->adminUserInfo;

        $msg = $this->doOutpatient($data['hospitalId'], $data['outpatientId'], $userInfo['userId']);

        if ($msg) self::returnMsg(999, [], $msg);

        self::returnMsg(200, [], '门诊激活成功');
    }

    private function doOutpatient($hospitalId = 0, $outpatientId = 0, $userId = 0)
    {
        if ( !$hospitalId || !$outpatientId) return "参数传入失败";

        $hospitalOutpatient = HospitalOutpatientModel::where(
            [
                ['hospital_id', '=', $hospitalId],
                ['outpatient_id', '=', $outpatientId],
            ]
        )->find();

        $hospitalOutpatientModel = new HospitalOutpatientModel();
        if ( !empty($hospitalOutpatient)) {
            if ($hospitalOutpatient['is_delete'] == 1) {
                return '门诊信息已删除，不能激活';
            }

            $hospitalOutpatientModel->update(
                [
                    'hospital_id'    => $hospitalId,
                    'outpatient_id'  => $outpatientId,
                    'create_user_id' => $userId,
                    'op_status'      => 0,
                    'op_update_time' => date('Y-m-d H:i:s', time())
                ],
                [
                    'id' => $hospitalOutpatient['id'],
                ]
            );
        } else {
            $hospitalOutpatientModel->insert(
                [
                    'hospital_id'    => $hospitalId,
                    'outpatient_id'  => $outpatientId,
                    'create_user_id' => $userId,
                ]
            );
        }

        return "";
    }

    /**
     * 方法描述 : 取消门诊
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author   rule
     * @datetime 2019/10/8 8:47
     */
    public function disActivation(Request $request)
    {
        $data = $request->param();

        $userInfo           = $request->adminUserInfo;
        $hospitalOutpatient = HospitalOutpatientModel::where(
            [
                ['hospital_id', '=', $data['hospitalId']],
                ['outpatient_id', '=', $data['outpatientId']],
            ]
        )->find();

        $hospitalOutpatientModel = new HospitalOutpatientModel();
        if ( !empty($hospitalOutpatient)) {
            if ($hospitalOutpatient['is_delete'] == 1) {
                self::returnMsg(999, [], '门诊信息已删除，不能激活');
            }

//            if(!empty($hospitalOutpatient['qr_code'])) {
//                self::returnMsg(999, [], '门诊二维码已存在！不能取消');
//            }

            $hospitalOutpatientModel->update(
                [
                    'hospital_id'    => $data['hospitalId'],
                    'outpatient_id'  => $data['outpatientId'],
                    'update_user_id' => $userInfo['userId'],
                    'update_time'    => date('Y-m-d H:i:s', time()),
                    'op_status'      => 1,
                    'op_update_time' => date('Y-m-d H:i:s', time())
                ],
                [
                    'id' => $data['hospitalOutpatientId'],
                ]
            );
        } else {
            self::returnMsg(999, [], '门诊信息不存在');
        }

        self::returnMsg(200, [], '取消门诊成功');
    }

    /**
     * 更新门诊地址
     */
    public function setOutpatientAddress(Request $request)
    {
        $param = $request->param();

        if ( !empty($param['address']) && strlen($param['address']) > 100) self::returnMsg(810001, [], '地址长度不能超过100个字符');

        $where = [
            'hospital_id'   => $param['hospitalId'],
            'outpatient_id' => $param['outpatientId'],
            'is_delete'     => 0
        ];

        $hospitalOutpatient = HospitalOutpatientModel::where($where)->find();

        if (empty($hospitalOutpatient)) self::returnMsg(810001, [], '请先激活门诊');

        $hospitalOutpatientModel = new HospitalOutpatientModel();
        $hospitalOutpatientModel->update(['address' => $param['address']], $where);

        self::returnMsg(200, []);
    }

    /**
     * 方法描述 查询列权限列表树
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2020-09-08 15:23:30
     */
    public function getColumnPermissionsTree(Request $request)
    {

        $where = [
            ['is_delete', '=', 0],
        ];

        $bloodSugarModel = new BloodSugarModel();
        $res             = $bloodSugarModel->selectCommon('t_admin_column_permissions', $where, 'id, parent_id pId, model_name name');
        $resList         = CommonUtil::camelCase($res);

        self::returnMsg(200, $resList);
    }

    /**
     * 方法描述 删除权限节点
     *
     * @param
     * @name time
     * @return array
     * @author   zhd
     * @date 2020-09-09 11:14:30
     */
    public function updateColumnPermissions(Request $request)
    {

        $userInfo = $request->adminUserInfo;

        $creteBy       = $userInfo['userId'];
        $permissionsId = $request->put("permissionsId", '');

        if ($permissionsId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_admin_column_permissions', ['id' => $permissionsId, 'is_delete' => 0], ['is_delete' => 1, 'create_by' => $creteBy]);

        self::returnMsg();
    }

    /**
     * 方法描述 新增列权限管理
     *
     * @param Request $request
     * @param Request $request
     * @author   zhd
     * @date     2020-07-27 10:36:30
     */
    public function insertColumnPermissions(Request $request)
    {
        $userInfo = $request->adminUserInfo;

        $creteBy = $userInfo['userId'];
        $data    = $request->post();
        /*$permissionsValidate = new PermissionsValidate();

        if (!$permissionsValidate->scene('add')->check($data)) {
            self::returnMsg(4400, $permissionsValidate->getError());
        }*/

        $weiXin = new Weixin();
        $count  = $weiXin->queryCommon('t_admin_column_permissions', ['model_code' => $data['modelCode'], 'is_delete' => 0], 'id');
        if ( !empty($count) && $count['id'] != NULL) {
            self::returnMsg(4400, [], '模块Code已存在!');
        }

        $weiXin->insertCommon('t_admin_column_permissions',
            [
                'model_code' => $data['modelCode'],
                'model_name' => $data['modelName'],
                'create_by'  => $creteBy,
                'parent_id'  => $data['parentId'],
                'res_order'  => $data['resOrder'],
            ]);

        self::returnMsg();
    }

    /**
     * 方法描述 查询列权限列表
     *
     * @param $request
     * @name time
     * @return array
     * @author   zhd
     * @date     2020-07-27 10:36:30
     */
    public function getColumnPermissionsList(Request $request)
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

        $result = $weiXin->selectCommon('t_admin_column_permissions', $where, '', $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询医院权限
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-27 19:48:30
     */
    public function selectHospitalPermissionsList(Request $request)
    {

        $hospitalId = $request->get("hospitalId", '');
        if ($hospitalId == '') {
            self::returnMsg(4400);
        }

        $bloodSugarModel = new BloodSugarModel();

        // 查询角色已有的权限
        $data = $bloodSugarModel->selectCommon('t_column_hospital_permissions', ['hospital_id' => $hospitalId, 'is_delete' => 0], 'permissions_id, hospital_id');

        $array = [];
        if ( !empty($data)) {
            foreach ($data as $i => $v) {
                $array[$v['permissions_id']] = $v;
            }
        }

        // 查询所有的权限
        $list       = $bloodSugarModel->selectCommon('t_admin_column_permissions', ['is_delete' => 0], 'id, parent_id, model_name');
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
                } else {
                    $data['checked'] = FALSE;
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
     * 方法描述
     *
     * @param    $request
     * @name time
     * @author   zhd
     * @date     2020-07-28 11:07:30
     */
    public function setHospitalRole(Request $request)
    {

        $data = $request->post();

        $userInfo = $request->adminUserInfo;

        $hospitalValidate = new HospitalValidate();
        if ( !$hospitalValidate->scene('setHospitalRole')->check($data)) {
            self::returnMsg(4400);
        }

        $msg = $this->doHospitalRole($data['hospitalId'], $data['roleId'], $userInfo['userId']);
        if ($msg) self::returnMsg(999, [], $msg);

        self::returnMsg();
    }

    private function doHospitalRole($hospitalId = 0, $roleId = 0, $userId = 0)
    {
        if ( !$hospitalId || !$roleId) return "参数传入失败";

        $weiXin = new Weixin();
        $res    = $weiXin->queryCommon('t_hospital_role', ['hospital_id' => $hospitalId], 'id');

        if ( !empty($res) && $res['id'] != NULL) {
            $weiXin->updateCommon('t_hospital_role', ['hospital_id' => $hospitalId], ['role_id' => $roleId, 'create_by' => $userId]);
        } else {
            $weiXin->insertCommon('t_hospital_role', ['hospital_id' => $hospitalId, 'role_id' => $roleId, 'create_by' => $userId]);
        }

        return "";
    }


    /**
     * 方法描述 为医院分配权限
     *
     * @param    $request
     * @name          time
     * @author   zhd
     * @date     2020-07-27 13:54:30
     */
    public function assignHospitalPermissions(Request $request)
    {

        $data = $request->post();
        /*$permissionsValidate = new PermissionsValidate();
        if (!$permissionsValidate->scene('assignPermissions')->check($data)) {
            self::returnMsg(4400);
        }*/

        $userInfo = $request->adminUserInfo;

        $creteBy = $userInfo['userId'];

        $weiXin         = new Weixin();
        $permissionsIds = explode(',', rtrim($data['resIds'], ','));
        if ( !empty($permissionsIds)) {
            // 删除所有的权限
            $weiXin->updateCommon('t_column_hospital_permissions', ['hospital_id' => $data['hospitalId'], 'is_delete' => 0], ['is_delete' => 1]);
            foreach ($permissionsIds as $item => $value) {
                $weiXin->insertCommon('t_column_hospital_permissions', ['hospital_id' => $data['hospitalId'], 'permissions_id' => $value, 'create_by' => $creteBy]);
            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询限时列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-12-03 16:13:30
     */
    public function getTimeLimitList(Request $request)
    {

        $item  = $request->get('item');
        $where = [
            'di.item_value2' => 1
        ];

        $hospitalModel = new HospitalModel();
        $data          = $hospitalModel->queryDataDict($item, $where);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 操作健康中心限时表
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-12-03 16:42:30
     */
    public function centerPermissionLimit(Request $request)
    {

        $param = $request->post();
        if ($param['centerValue'] == '' || $param['timeLimit'] == '' || $param['hospitalId'] == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $info   = $weiXin->queryCommon('t_center_permission_limit',
            [
                'hospital_id'  => $param['hospitalId'],
                'center_value' => $param['centerValue']
            ], 'id');

        if (empty($info)) {
            $weiXin->insertCommon('t_center_permission_limit',
                [
                    'hospital_id'  => $param['hospitalId'],
                    'center_value' => $param['centerValue'],
                    'time_limit'   => $param['timeLimit'] - 1
                ]
            );
        } else {
            $weiXin->updateCommon('t_center_permission_limit',
                [
                    'hospital_id'  => $param['hospitalId'],
                    'center_value' => $param['centerValue'],
                ],
                [
                    'time_limit' => $param['timeLimit'] - 1
                ]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述 获取医院限时信息
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-03 17:22:30
     * @name time
     */
    public function getPermissionLimit(Request $request)
    {

        $hospitalId = $request->get("hospitalId");
        $item       = $request->get('item');

        $hospitalModel = new HospitalModel();
        $data          = $hospitalModel->getPermissionLimit($item, ['limit.hospital_id' => $hospitalId]);

        self::returnMsg(200, $data);
    }

    public function updatePermission(Request $request)
    {

        $hospitalId = $request->put('hospitalId', '');
        $type       = $request->put('type', '');

        if ($hospitalId == '' || $type === '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_hospital', ['id' => $hospitalId, 'is_delete' => 0, 'op_status' => 0], ['is_use_center' => $type]);

        // TODO 开启关闭后更改权限设置
        $hospitalModel = new HospitalModel();
        if ($type === 0) {
            $hospitalModel->updateBatchPermission($hospitalId);
        } else {
            $interventionModel = new InterventionModel();
            $data              = $interventionModel->queryDataDict('auto_health_center');
            if ( !empty($data)) {
                foreach ($data as $item => $value) {
                    $hospitalModel->insertBatchPermission($hospitalId, $value['item_value']);
                }
            }
        }
        self::returnMsg();
    }


    /**
     * 添加医院付费套餐
     */
    public function addHospitalCombo()
    {

    }

    /**
     * 更新医院付费套餐
     */
    public function updateHospitalCombo()
    {

    }

    /**
     * 删除医院付费套餐
     */
    public function delHospitalCombo()
    {

    }
}
