<?php

namespace app\consumer\service;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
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
    public function getCombo($consumerId, $hospitalId = 0)
    {
        try {
            if ( !$consumerId && !$hospitalId) return ['code' => 610001, 'msg' => '参数传入失败'];
            if ( !$hospitalId) {
                $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, ['hospital.id']);
                if ($hospital) $hospitalId = $hospital['id'];
            }
            if ( !$hospitalId) return ['code' => 610001, 'msg' => '参数传入失败'];

            $model = new Weixin();
            $where = ['hospital_id' => $hospitalId, 'is_effective' => 1];
            $field = 'id comboId, duration_title durationTitle, price, spec_title specTitle, sub_title subTitle';
            $res = $model->selectCommon('t_pay_hospital_combo', $where, $field, 1, 3, 'sort')->toArray();

            $combo = !empty($res['data']) ? $res['data'] : [];

            return ['code' => 200, 'msg' => '', 'data' => $combo];
        } catch (\Exception $e) {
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
    public function setupPay(array $params)
    {
        try {

        } catch (\Exception $e) {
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
    public function payCallback(array $params)
    {
        try {

        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }
}