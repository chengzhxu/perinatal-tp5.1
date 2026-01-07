<?php

namespace app\admin\controller\v1;

use app\common\service\PregnantTeachService;
use app\utils\AdminSend;
use think\Controller;
use think\Request;

class PregnantTeachController extends Controller
{
    use AdminSend;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }


    /**
     * 设置医院科教菜单
     */
    public function setHospitalCategory(Request $request)
    {
        $result = (new PregnantTeachService())->setHospitalCategory($request->param());

        self::returnMsgToCamelCase($result['code'], [], $result['msg']);
    }

    /**
     * 设置医院课程
     */
    public function setHospitalSchema(Request $request)
    {
        $result = (new PregnantTeachService())->setHospitalSchema($request->param());

        self::returnMsgToCamelCase($result['code'], [], $result['msg']);
    }
}