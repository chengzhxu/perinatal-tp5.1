<?php

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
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

    public function brandList(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $wx = new Weixin();
        $result = $wx->queryCommonsOrder('t_glucometer_bind', ['consumer_id' => $consumerId], 'consumer_id consumerId, type, biz_id bizId, state', 'state asc');
        self::returnMsg(200, $result, 'success');
    }

    public function deleteGrant(Request $request)
    {
        $type = $request->param('type', '');
        $bizId = $request->param('bizId', '');
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $result = (new CgmService())->deleteGrant($consumerId, $type, $bizId);
        self::returnMsg($result['code'], [], $result['msg']);
    }
}