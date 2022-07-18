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
        $params   = $this->result()->post();

        $params['consumerId'] = $userInfo['id'];

        $result = (new PayService())->setupPay($params);
    }

    /**
     * 用户支付结果回调通知（中台）
     */
    public function payCallback()
    {

    }
}