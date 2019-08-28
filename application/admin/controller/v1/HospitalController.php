<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 11:41
 */


namespace app\admin\controller\v1;


use app\admin\model\HospitalModel;
use app\admin\model\SysUserModel;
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
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $hospitalModel = new HospitalModel();
        $result = $hospitalModel->hospitalList($data, $page, $pageSize);

        self::returnMsgToCamelCase(200, CommonUtil::camelCase($result));
    }

    /**
     * 方法描述 : 添加医院信息
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/23 19:12
     *
     */
    public function add(Request $request)
    {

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

        $query = $request -> param();
        $page = $request->param('page', 1);
        $pageSize = $request->param('limit', 10);
        $map = [];
        if(!empty($query['keyword'])) {

            $map[] = ['name', "like",'%'.$query['keyword'].'%'];
        }

        $data = HospitalModel::where(
            [
                'sup_hospital_id' => 0,
                'is_delete'       => 0,
                'op_status'       => 0,
            ]
        )->where($map) -> paginate($pageSize, false, ['page' => $page]) -> toArray();

        $result = [
           'code' => 0,
           'msg' => '成功',
           'count' => $data['total'],
           'data' => $data['data']
        ];

        return json($result);
    }

}