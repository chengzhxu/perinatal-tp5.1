<?php

namespace app\consumer\controller\v1;

use app\doctor\service\CgmService;
use think\Request;
use \think\Controller;
use app\utils\Send;

class CgmController extends Controller
{
    use Send;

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