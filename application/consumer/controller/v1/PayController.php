<?php

namespace app\consumer\controller\v1;

use think\Request;

/**
 * 支付相关
*/
class PayController
{
    private $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }


    /**
     * 用户所属医院平台套餐
    */
    public function getCombo(){

    }

    /**
     * 用户发起支付
    */
    public function setupPay(){

    }

    /**
     * 用户支付结果回调通知（中台）
    */
    public function payCallback(){

    }
}