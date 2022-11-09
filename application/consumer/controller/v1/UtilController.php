<?php

namespace app\consumer\controller\v1;

use app\common\service\HospitalStoreService;
use app\utils\Checkout;
use app\utils\Send;
use think\Controller;
use think\Request;

class UtilController extends Controller
{
    use Send;
    use Checkout;

    /**
     * 记录商城点击日志
     */
    public function storeLog(Request $request)
    {
        $userInfo  = $request->userInfo;
        $storeId   = $request->param('storeId');
        $storeType = $request->param('storeType');
        $pageType  = $request->param('pageType');

        (new HospitalStoreService())->logs($userInfo['id'], $storeId, $storeType, $pageType, $userInfo['pregnancy_state']);

        self::returnMsg(200, []);
    }
}