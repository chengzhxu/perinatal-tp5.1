<?php

namespace app\consumer\controller\v1;

use app\doctor\service\CgmService;
use think\Request;
use \think\Controller;

class CgmController extends Controller
{
    public function dataByDate(Request $request)
    {
        $date = $request->param('date', date('Y.m.d'));
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $result = (new CgmService())->getDataByDate($consumerId, $date);
        self::returnMsg($result['code'], $result['data'], $result['msg']);
        // insert ignore into
    }
}