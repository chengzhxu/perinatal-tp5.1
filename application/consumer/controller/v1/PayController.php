<?php

namespace app\consumer\controller\v1;

use app\consumer\service\PayService;
use think\Controller;
use think\Request;
use app\utils\Send;

/**
 * 支付相关
 */
class PayController extends Controller
{
    use Send;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }


    /**
     * 用户所属医院平台套餐
     */
    public function getCombo()
    {
        $userInfo = $this->request->userInfo;

        $result = (new PayService())->getCombo($userInfo['id']);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 用户发起支付
     */
    public function setupPay()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->post();

        $params['consumerId'] = $userInfo['id'];
        $params['openId']     = $userInfo['openid'];

        $result = (new PayService())->setupPay($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 用户支付结果回调通知（中台）
     */
    public function payCallback()
    {
        $params = $this->request->post();

        $result = (new PayService())->payCallback($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }


    /**
     * 刷新订单状态（超时未支付） - 定时执行
     */
    public function setOrderTimeout()
    {
        (new PayService())->setOrderTimeout();

        self::returnMsg(200);
    }

    /**
     * 重置用户 VIP 状态
     */
    public function resetConsumerVip()
    {
        (new PayService())->resetConsumerVip();

        self::returnMsg(200);
    }
}