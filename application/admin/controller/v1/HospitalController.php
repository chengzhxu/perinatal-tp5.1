<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 11:41
 */


namespace app\admin\controller\v1;


use app\admin\model\HospitalModel;
use app\admin\model\SysUserModel;
use app\admin\validate\HospitalValidate;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use app\utils\Send;
use think\Controller;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\DbException;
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
        $id = $request->param('id', 0);
        $name = $request->param('name');
        $data = $request->param();
        $pages = $request->param('page', 1);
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

        $userInfo = $request->adminUserInfo;
        $hospitalId = $userInfo['hospitalId'];

        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        if ($hospitalId != 0) {
            $hospitalArr = self::tree(self::hospitalAll(), $hospitalId);
            array_push($hospitalArr, $hospitalId);

            $data['id'] = $hospitalArr;
            //            array_push($data, ['id', 'in', $hospitalArr]);
        }

        $hospitalModel = new HospitalModel();
        $result = $hospitalModel->hospitalList($data, $page, $pageSize);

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
        self::checkJson($request);

        $userInfo = $request->adminUserInfo;

        $data = $request->post();


        $validate = new HospitalValidate();
        if (!$validate->scene('add')->check($data)) {

            self::returnMsg(999, [], $validate->getError());
        }

        $checkName = HospitalModel::where(["name" => $data['name']])->find();
        if (!empty($checkName)) {

            self::returnMsg(999, [], '医院信息已存在，请勿重复添加');
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['create_by'] = $userInfo['userId'];
        $hospitalModel = new HospitalModel();
        $hospitalModel->save($param);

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
        $query = $request->param();
        $page = $request->param('page', 1);
        $pageSize = $request->param('limit', 10);
        $map = [];
        if (!empty($query['keyword'])) {

            $map[] = ['name', "like", '%'.$query['keyword'].'%'];
        }

        $data = HospitalModel::where(
            [
                'sup_hospital_id' => 0,
                'is_delete'       => 0,
                'op_status'       => 0,
            ]
        )->where($map)->paginate($pageSize, false, ['page' => $page])->toArray();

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
        $tree = array();
        foreach ($array as $key => $value) {
            if ($value['sup_hospital_id'] == $pid) {
                $value['child'] = self::tree($array, $value['id']);
                if (!$value['child']) {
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
        $data = $hospital->hospitalAll();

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
        self::checkJson($request);
        $userInfo = $request->adminUserInfo;
        $data = $request->put();

        $validate = new HospitalValidate();
        if (!$validate->scene('edit')->check($data)) {

            self::returnMsg(999, [], $validate->getError());
        }

        $checkId = HospitalModel::find($data['id']);
        if ($checkId['is_delete'] == 1 || $checkId['op_status'] == 1) {

            self::returnMsg(999, [], '医院信息已删除！');
        }

        if ($checkId['name'] != $data['name']) {
            $checkName = HospitalModel::where(["name" => $data['name']])->find();
            if (!empty($checkName)) {

                self::returnMsg(999, [], '医院信息已存在');
            }
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['update_by'] = $userInfo['userId'];
        $hospitalModel = new HospitalModel();
        $hospitalModel->update($param, ["id" => $param['id']]);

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
        if($id == $userInfo['hospitalId']) {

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

}