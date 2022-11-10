<?php

namespace app\common\service;

use app\common\model\Weixin;

class HospitalStoreService
{
    /**
     * 医院商城
     */

    protected $table = 't_hospital_store_config';
    protected $logTable = 't_hospital_store_click_log';

    /**
     * 获取医院商城明细配置
     */
    public function findStoreByHospital($hospitalId, $itemKey, $itemVal = '', $pregnancyState = '')
    {
        if ( !$hospitalId || !$itemKey) return NULL;

        $where = [
            'hospital_id'     => $hospitalId,
            'item_key'        => $itemKey,
            'item_val'        => $itemVal,
            'pregnancy_state' => $pregnancyState,
            'is_enable'       => 1
        ];
        $store = (new Weixin())->queryCommon($this->table, $where, 'id storeId, store_url storeUrl');

        if ( !$store || empty($store['storeUrl'])) return NULL;

        return $store;
    }

    /**
     * 记录商城点击日志
     */
    public function logs($consumerId, $storeId, $pageType = '', $pregnancyState = '')
    {
        if ( !$consumerId || !$storeId) return FALSE;

        $log = [];
        $store = (new Weixin())->queryCommon($this->table, ['id' => $storeId], '*');
        if ($store) {
            $log = [
                'hospital_id' => $store['hospital_id'],
                'consumer_id' => $consumerId,
                'store_url'   => $store['store_url'],
                'item_key'    => $store['item_key'],
                'item_val'    => $store['item_val'],
            ];
        }

        if ($log) {
            $model            = new Weixin();
            $log['page_type'] = $pageType;
            if ( !$pregnancyState) {
                $consumer = $model->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'pregnancy_state');
                if ($consumer) $pregnancyState = $consumer['pregnancy_state'];
            }
            $log['pregnancy_state'] = $pregnancyState;
            $model->insertCommon($this->logTable, $log);
        }
    }
}