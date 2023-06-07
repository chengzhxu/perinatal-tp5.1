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
        $arr = [
            'hospitalCode' => 81,
            'mobile' => '15811223344',
            'name' => '张三',
            'registrationNumber' => '123abc456xyz',
            'gender' => 1,
            'data' => [
                '2023-04-12' => [
                    '1001' => 5.7,
                    '1002' => 10.6,
                    '1003' => 7
                ],
                '2023-05-08' => [
                    '1001' => 6.4,
                    '1003' => 8.1
                ]
            ]
        ];

        $info = json_encode($arr, JSON_UNESCAPED_UNICODE);

//        print_r($info);exit();

        print_r(aesEncrypt($info, 'CPmSYhbCbBwVd6En'));exit();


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