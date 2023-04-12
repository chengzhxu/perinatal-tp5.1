<?php

namespace app\doctor\controller\v1;

use app\doctor\service\HisService;
use app\utils\Checkout;
use app\utils\Send;
use think\facade\Log;
use think\Request;

/**
 * Class HisController
 * @package app\doctor\controller\v1
 * HIS 对接
 */
class HisController
{
    use Send;
    use Checkout;

    /**
     * check 参数
     */
    public function check(Request $request)
    {
        $params = $request->post();

        $result = (new HisService())->check($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        Log::info(__METHOD__ . " - return:" . json_encode($result, JSON_UNESCAPED_UNICODE));

        self::returnMsg($result['code'], $data, $result['msg']);
    }
}