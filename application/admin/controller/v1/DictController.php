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
use app\utils\Send;
use think\Controller;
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

    use Send;

    /**
     * 方法描述 : 字典主表查询
     *
     * @param Request $request
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/6 21:42
     *
     */
    public function dictList(Request $request)
    {
        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $sysDictNewMode = new SysDictNewModel();
        $result = $sysDictNewMode->dictList($data, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 字典附表查询
     *
     * @param Request $request
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/6 21:44
     *
     */
    public function dictItemList(Request $request)
    {

        $page = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $data = $request->param();

        $sysDictItemModel = new SysDictItemModel();
        $result = $sysDictItemModel->dictItemList($data, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 新增字典
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/6 21:46
     *
     */
    public function addDict(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, ' The Content-Type is not app/json');
        }

        $data = $request->param();
        $validate = new SysDictValidate();
        if ($validate->scene("addDict")->check($data)) {

            self::returnMsg(111);
        }


    }

    /**
     * 方法描述 : 新增字典明细信息
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/6 21:46
     */
    public function addDictItem(Request $request)
    {

        $data = $request->param();
        $validate = new SysDictValidate();
        //校验
        if ($validate->scene("addDictItem")->check($data)) {

            self::returnMsg(111);
        }

        // 检查key 是否存在存在不能添加
        $isExist = SysDictNewModel::where(
            [
                'name'      => $data['name'],
                'is_delete' => 0,
            ]
        )->find();

        if (empty($isExist)) {

            self::returnMsg(555);
        }
        //新增


    }

    /**
     * 方法描述 : 修改字典信息
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/6 21:46
     *
     */
    public function editDict(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, ' The Content-Type is not application/json');
        }

    }

    /**
     * 方法描述 : 修改字典明细信息
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/6 21:46
     *
     */
    public function editDictItem(Request $request)
    {
        // 判断是否是json格式
        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, ' the Content-Type is not application/json');
        }

    }

    /**
     * 方法描述
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/6 21:48
     *
     */
    public function delDict(Request $request)
    {

    }

    /**
     * 方法描述
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/6 21:48
     *
     */
    public function delDictItem(Request $request)
    {

    }
}