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


    /**
     * HIS 用户基础信息数据同步
     */
    public function consumerBaseSync(Request $request)
    {
        $params = $request->post();

        (new HisService())->syncConsumerBase($params);

        self::returnMsg();
    }


    /**
     * 用户 OGTT 信息同步
     */
    public function consumerOgttSync(Request $request)
    {
        $params = $request->post();

        (new HisService())->syncConsumerOgtt($params);

        self::returnMsg();
    }

    /**
     * 用户血压信息同步
     */
    public function consumerBpSync(Request $request)
    {
        $params = $request->post();

        (new HisService())->syncConsumerBp($params);

        self::returnMsg();
    }


    /**
     * 注册信息匹配完善
     */
    public function registerHisPerfect(Request $request)
    {
        $consumerId = $request->post('consumerId', 0);
        $mobile     = $request->post('mobile', '');

        (new HisService())->registerHisPerfect($consumerId, $mobile);
    }

}