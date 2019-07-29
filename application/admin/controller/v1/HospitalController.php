<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 11:41
 */


namespace app\admin\controller\v1;


use app\utils\Send;
use think\Controller;
use think\Request;

class HospitalController extends Controller
{
    use Send;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * @param Request $request
     */
    public function get(Request $request)
    {
        $id = $request->param('id');
        $id = $id ? $id : 0;
        $pages = $request->param('page');
        $pages = $pages ? $pages : 1;
        $pageSize = $request->param('pageSize');
        $pageSize = $pageSize ? $pageSize : 10;

        if ($id === 0) {
            $where = ['is_delete' => 0];
            $data = model("HospitalModel")->get($where, $pageSize, $pages);
        } else {
            $data['data'] = model("HospitalModel")->hospitalInfo($id);
        }
        return self::returnMsg(200, $data);
    }


}