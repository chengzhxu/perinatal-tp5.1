<?php

namespace app\consumer\controller\v1;

use app\consumer\service\WeeklyService;
use app\utils\Checkout;
use app\utils\Send;
use think\Controller;
use think\Request;

class WeeklyController extends Controller
{
    use Send;
    use Checkout;

    /**
     * 日历首页
     */
    public function index(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params  = $request->param();
        $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
            ? $params['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        $result = (new WeeklyService())->fetchWeeklyByDelivery($params, $consumerId, $birthId);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 完成指定日期任务
     */
    public function completeTask(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params  = $request->param();
        $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
            ? $params['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        $result = (new WeeklyService())->completeDaysTask($params, $consumerId, $birthId);

        self::returnMsg($result['code'], [], $result['msg']);
    }


    /**
     * 任务完成情况
     */
    public function completionTaskInfo(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params  = $request->param();
        $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
            ? $params['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        $result = (new WeeklyService())->completionTaskInfo($params, $consumerId, $birthId);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

}