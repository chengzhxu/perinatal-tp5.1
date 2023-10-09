<?php

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\doctor\service\DeviceService;
use think\Request;

class DeviceController extends UserInfoController
{
    public function glucometerSync(Request $request) {
        $userId = $request->param('userId','');
        $dataList = $request->param('dataList',array());

        $result = (new DeviceService())->glucometerDataSync($userId, $dataList);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}