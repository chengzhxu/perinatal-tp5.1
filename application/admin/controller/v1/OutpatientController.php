<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    OutpatientController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/9/26 16:37
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;

use app\admin\model\HospitalOutpatientModel;
use app\admin\model\OutpatientModel;
use app\admin\model\SysRoleModel;
use app\admin\validate\OutpatientValidate;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use think\Controller;
use think\Request;

/**
 * Class OutpatientController
 *
 * @datetime    2019/9/26 16:37
 * @author      rule
 * @description : 门诊控制层
 * @package     app\admin\controller\v1
 */
class OutpatientController extends Controller
{

    use AdminSend;

    /**
     * 方法描述 : 门诊列表
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/9/26 16:39
     *
     */
    public function outpatientList(Request $request)
    {
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 100);
        $data = $request->param();

        $outpatientModel = new OutpatientModel();
        $result = $outpatientModel->outpatientList($data, $page, $pageSize);

        self::returnMsgToCamelCase(200, $result);
    }

    public function firstOutpatient(Request $request){
        $page = $request->param('page', 1);
        $pageSize = $request->param('limit', 100);
        $keyword = $request->param('keyword', '');

        $outpatientModel = new OutpatientModel();
        $result = $outpatientModel->outpatientSelect($keyword, $page, $pageSize);

        $result = [
            'code'  => 0,
            'msg'   => '成功',
            'count' => $result['total'],
            'data'  => $result['data'],
        ];

        return json($result);
    }

    /**
     * 方法描述 : 门诊添加
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/9/26 16:39
     */
    public function outpatientAdd(Request $request)
    {
        self::checkJson($request);

        $data = $request->param();
        //检查角色是否存在
        $validate = new OutpatientValidate();
        if (!$validate->scene('add')->check($data)) {

            self::returnMsg(999, [], $validate->getError());
        }
        $userInfo = $request->adminUserInfo;

        //检查是否存在
        $checkRole = OutpatientModel::where(
            [
                'outpatient_name' => $data['outpatientName'],
                'op_status'       => 0,
            ]
        )->find();

        if (!empty($checkRole)) {
            self::returnMsg(999, [], '门诊信息已存在!');
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['create_user_id'] = $userInfo['userId'];

        OutpatientModel::create($param);

        self::returnMsg(200, [], '新增门诊成功');
    }

    /**
     * 方法描述 : 门诊编辑
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/9/26 16:39
     */
    public function outpatientUpdate(Request $request)
    {
        self::checkJson($request);

        $data = $request->param();
        $userInfo = $request->adminUserInfo;

        //检查角色是否存在
        $validate = new OutpatientValidate();
        if (!$validate->scene("edit")->check($data)) {
            self::returnMsg("999", [], $validate->getError());
        }

        $check = OutpatientModel::where(
            [
                'id'        => $data['id'],
                'is_delete' => 0,
            ]
        )->find();
        if ($check['is_delete'] == 1 || $check['op_status'] == 1) {
            self::returnMsg(6601, [], Error::message(6601));
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['update_user_id'] = $userInfo['userId'];

        $outpatientModel = new OutpatientModel();
        $updateResult = $outpatientModel->save(
            $param,
            [
                "id" => $param["id"],
            ]
        );

        self::returnInfo($updateResult, '更新门诊信息成功!');
    }

    /**
     * 方法描述 : 门诊删除
     *
     * @param $id
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/9/26 16:39
     */
    public function outpatientDelete($id)
    {
        $userInfo = \request()->adminUserInfo;
        // 解除绑定关系在删除
        $outpatientModel = OutpatientModel::where(
            [
                'id' => $id,
            ]
        )->find();

        $hospitalOutpatient = HospitalOutpatientModel::where(
            [
                'outpatient_id' => $id,
                'op_status'     => 0,
                'is_delete'     => 0,
            ]
        )->find();

        if (!empty($hospitalOutpatient)) {
            self::returnMsg(3302, [], '存在门诊与医院绑定关系，不能删除');
        }

        if ($outpatientModel['is_delete'] == 1 || $outpatientModel['op_status'] == 1) {
            self::returnMsg(3301, [], '门诊信息已删除');
        }

        $updateFlag = OutpatientModel::where(
            [
                'id' => $id,
            ]
        )->update(
            [
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
                'update_user_id' => $userInfo['userId'],
            ]
        );

        self::returnInfo($updateFlag, '删除门诊信息成功!');
    }


}
