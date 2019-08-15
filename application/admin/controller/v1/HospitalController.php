<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 11:41
 */


namespace app\admin\controller\v1;


use app\utils\Send;
use think\Controller;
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
    use Send;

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
        $pages = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        if ($id === 0) {
            $where = ['is_delete' => 0];
            $data = model("HospitalModel")->get($where, $pageSize, $pages);
        } else {
            $data['data'] = model("HospitalModel")->hospitalInfo($id);
        }

        return self::returnMsg(200, $data);
    }


}