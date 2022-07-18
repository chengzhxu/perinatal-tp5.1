<?php

namespace app\consumer\service;

use think\facade\Log;

class PayService
{
    /**
     * 获取医院套餐
     *
     * @param $hospitalId
     *
     * @return array
    */
    public function getComboByHospital($hospitalId){
        try {

        }catch (\Exception $e){
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 发起支付
     *
     * @param array $params
     *
     * @return array
    */
    public function setupPay(array $params){
        try {

        }catch (\Exception $e){
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 支付结果回调
     *
     * @param array $params
     *
     * @return array
    */
    public function payCallback(array $params){
        try {

        }catch (\Exception $e){
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }
}