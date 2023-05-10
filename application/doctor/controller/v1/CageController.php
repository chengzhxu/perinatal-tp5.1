<?php

namespace app\doctor\controller\v1;

use app\doctor\service\CageService;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;

class CageController
{
    use Send;
    use Checkout;

    /**
     * 驾驶室
     */
    public function index(Request $request)
    {
        $hospitalCode = $request->get('hospitalCode');
        $isMobile = $request->get('isMobile', 0);

        $data = (new CageService())->cageData($hospitalCode, $isMobile);

        self::returnMsg(200, $data);
    }

    /**
     * 用户注册趋势
     */
    public function registerTrend(Request $request)
    {
        $params = $request->param();

        $data = (new CageService())->registerTrend($params);

        self::returnMsg(200, $data);
    }

    /**
     * 报告类型分布
     */
    public function reportData(Request $request)
    {
        $params = $request->param();

        $result = (new CageService())->reportData($params);

        self::returnMsg(200, $result);
    }
}