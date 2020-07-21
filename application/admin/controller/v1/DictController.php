<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    DictController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/6 13:35
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;


use app\admin\model\SysDictItemModel;
use app\admin\model\SysDictNewModel;
use app\admin\validate\SysDictValidate;
use app\common\model\SysDictModel;
use app\consumer\model\BloodSugarModel;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\Error;
use think\Controller;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\DbException;
use think\Request;

/**
 * Class DictController
 *
 * @datetime    2019/8/6 13:36
 * @description : 字典管理控制层
 * @package     app\admin\controller\v1
 */
class DictController extends Controller
{

    use AdminSend;

    /**
     * 方法描述 : 字典主表查询
     *
     * @param Request $request
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/6 21:42
     *
     */
    public function dictList(Request $request)
    {
        //        var_dump(222);exit;
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $sysDictNewMode = new SysDictNewModel();
        $result = $sysDictNewMode->dictList($data, $page, $pageSize);

        self::returnMsgToCamelCase(200, CommonUtil::camelCase($result));
    }

    /**
     * 方法描述 : 字典附表查询
     *
     * @param Request $request
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/6 21:44
     *
     */
    public function dictItemList(Request $request)
    {
        //        var_dump(111);exit;
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $sysDictItemModel = new SysDictItemModel();
        $result = $sysDictItemModel->dictItemList($data, $page, $pageSize);
        //        var_dump($result);exit;

        self::returnMsgToCamelCase(200, CommonUtil::camelCase($result));
    }

    /**
     * 方法描述 : 新增字典
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     * @author   rule
     * @datetime 2019/8/6 21:46
     */
    public function addDict(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, [], ' The Content-Type is not app/json');
        }

        $userInfo = $request->adminUserInfo;
        $data = $request->param();

        $validate = new SysDictValidate();
        if (!$validate->scene("addDict")->check($data)) {

            self::returnMsg(111, $validate->getError(), '格式校验错误！');
        }

        $isExist = SysDictNewModel::where(['is_delete' => 0, 'op_status' => 0])
            -> where(function ($query) use($data){
                $query->whereOr( [
                    'code' => $data['code'],
                    'name' => $data['name'],
                ]);
            })->find();
        if (!empty($isExist)) {

            self::returnMsg(555, [], 'name 已存在 或 code 码已存在');
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['create_by'] = $userInfo['userId'];
        $sysDictNewModel = new SysDictNewModel();
        //新增
        $sysDictNewModel->save($param);

        self::returnMsg(200);
    }

    /**
     * 方法描述 : 新增字典明细信息
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/6 21:46
     */
    public function addDictItem(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, [], ' The Content-Type is not app/json');
        }
        $userInfo = $request->adminUserInfo;
        $data = $request->param();
        $validate = new SysDictValidate();
        //校验
        if (!$validate->scene("addDictItem")->check($data)) {

            self::returnMsg(111, [], $validate->getError());
        }

        // 检查key 是否存在存在不能添加
        $isExist = SysDictNewModel::where(['id' => $data['dictId'], 'is_delete' => 0, 'op_status' => 0])->find();
        if (empty($isExist)) {

            self::returnMsg(555);
        }

        $bloodSugarModel = new BloodSugarModel();
        $isOnly = $bloodSugarModel->queryDict(Constant::CHECK_DICT_ONLY, $isExist['code']);
        if (empty($isOnly)) {
            $isItemExist = SysDictItemModel::where(['is_delete' => 0, 'op_status' => 0, "dict_id" => $data['dictId']])
                -> where(function ($query) use($data){
                    $query->whereOr(  [
                        'sort'     => $data['sort'],
                        'item_key' => $data['itemKey'],
                    ]);
                })->find();

            if (!empty($isItemExist)) {

                self::returnMsg(555, [], 'itemKey 或 sort 已被占用');
            }
        }

        $param = CommonUtil::camelCaseToLine($data);
        $param['create_by'] = $userInfo['userId'];
        //新增
        $sysDictItemModel = new SysDictItemModel();
        $result = $sysDictItemModel->save($param);
        if ($result >= 1) {

            self::returnMsg(200, [], '添加字典明细成功');
        } else {

            self::returnMsg(9999, [], '添加失败');
        }
    }

    /**
     * 方法描述 : 修改字典信息
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/6 21:46
     */
    public function editDict(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, [], ' The Content-Type is not application/json');
        }

        $userInfo = $request->adminUserInfo;

        $data = $request->param();
        // 检查是否删除
        $sysDictNewModel = SysDictNewModel::where(
            [
                "id" => $data['id'],
            ]
        )->find();
        if ($sysDictNewModel['is_delete'] == 1 || $sysDictNewModel['op_status'] == 1) {

            self::returnMsg(3301, [], Error::message(3301));
        }

        $updateParam = CommonUtil::camelCaseToLine($data);
        $updateParam['update_by'] = $userInfo['userId'];
        $sysDictNewModel->save(
            $updateParam,
            [
                'id' => $data['id'],
            ]
        );

        self::returnMsg(200);
    }

    /**
     * 方法描述 : 修改字典明细信息
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/6 21:46
     */
    public function editDictItem(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, [], ' the Content-Type is not application/json');
        }
        $data = $request->param();
        $userInfo = $request->adminUserInfo;

        // 检查是否删除
        $sysDictNewModel = SysDictNewModel::where(
            [
                "id" => $data['dictId'],
            ]
        )->find();

        if ($sysDictNewModel['is_delete'] == 1 || $sysDictNewModel['op_status'] == 1) {

            self::returnMsg(9999, [], '字典已删除！');
        }

        $sysDictItemModel = SysDictItemModel::where(
            [

                'id' => $data['id'],
            ]
        )->find();

        if ($sysDictItemModel['is_delete'] == 1 || $sysDictItemModel['op_status'] == 1) {

            self::returnMsg(9999, [], '字典明细已删除！');
        }

        $updateParam = CommonUtil::camelCaseToLine($data);
        $updateParam['update_by'] = $userInfo['userId'];
        $sysDictItemModel->save(
            $updateParam,
            [
                'id' => $data['id'],
            ]
        );

        self::returnMsg(200);
    }

    /**
     * 方法描述 : 删除主表信息
     *
     * @param $id
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/8/6 21:48
     */
    public function delDict($id)
    {
        //当前用户信息
        $userInfo = \request()->adminUserInfo;
        $sysDictNewModel = SysDictNewModel::where('id', $id)->find();
        if ($sysDictNewModel['is_delete'] == 1 || $sysDictNewModel['op_status'] == 1) {

            self::returnMsg(3301, [], '字典信息已删除');
        }

        $updateFlag = SysDictNewModel::where('id', $id)->update(
            [
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
                'update_by'      => $userInfo['userId'],
            ]
        );

        if ($updateFlag == 1) {

            self::returnMsg(200);
        } else {

            self::returnMsg(222);
        }
    }

    /**
     * 方法描述 : 删除字典明细信息
     *
     * @param $id
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/8/6 21:48
     */
    public function delDictItem($id)
    {
        //当前用户信息
        $userInfo = \request()->adminUserInfo;
        $sysDictItemModel = SysDictItemModel::where('id', $id)->find();
        if ($sysDictItemModel['is_delete'] == 1 || $sysDictItemModel['op_status'] == 1) {

            self::returnMsg(3301, [], '字典信息已删除');
        }

        $updateFlag = SysDictItemModel::where('id', $id)->update(
            [
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
            ]
        );

        if ($updateFlag == 1) {

            self::returnMsg(200);
        } else {

            self::returnMsg(222);
        }
    }
}