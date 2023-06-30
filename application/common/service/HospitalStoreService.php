<?php

namespace app\common\service;

use app\common\model\Weixin;
use app\utils\Constant;

class HospitalStoreService
{
    /**
     * 医院商城
     */

    protected $table = 't_hospital_store_config';
    protected $goodsTable = 't_hospital_goods';
    protected $logTable = 't_hospital_store_click_log';

    /**
     * 获取医院商城明细配置
     */
    public function findStoreByHospital($hospitalId, $itemKey, $itemVal = '', $pregnancyState = '')
    {
        if ( !$hospitalId || !$itemKey) return NULL;

        $sql = "select id storeId, store_url storeUrl, img_url imgUrl from {$this->table} 
                where hospital_id = {$hospitalId} and item_key = '{$itemKey}' 
                and is_enable = 1 and store_url <> '' and store_url is not null ";

        if ($itemVal) {
            $sql .= " and item_val = '{$itemVal}' ";
        } else {
//            $sql .= "and (item_val = '' or item_val is null) ";
            if ($itemKey == 'weight') $sql .= " order by field(item_val, 'fat', 'thin', 'normal')";
        }
        $sql .= $pregnancyState ? " and pregnancy_state = '{$pregnancyState}' " : " and (pregnancy_state = '' or pregnancy_state is null)";

        $store = (new Weixin())->queryBySql($sql);

        $result = $store ? $store[0] : NULL;
        if ($result && $itemKey == 'weight' && empty($result['imgUrl'])) $result['imgUrl'] = Constant::HOSPITAL_STORE_WEIGHT_IMG;

        return $result;
    }

    public function selectGoodsListByHospital($hospitalId)
    {
        if ( !$hospitalId) return NULL;
        $where = [
            ['hospital_id','=', $hospitalId],
            ['is_enable', '=', 1],
            ['level', '=', 0]
        ];
        $level0 = (new Weixin())->queryCommonsOrder($this->goodsTable, $where, 'id, title, desc', 'sort');
        $where[2] = ['level', '=', 1];
        $level1 = (new Weixin())->queryCommonsOrder($this->goodsTable, $where, 'id, title, img_url imgUrl, link_url linkUrl, parent_id', 'parent_id, sort');
        $where[2] = ['level', '=', 2];
        $level2 = (new Weixin())->queryCommonsOrder($this->goodsTable, $where, 'id, img_url imgUrl, link_url linkUrl, parent_id', 'parent_id, sort');

        $data2 = [];
        foreach ($level2 as $index => $el) {
            if (!isset($data2[$el['parent_id']])) $data2[$el['parent_id']] = array();
            $data2[$el['parent_id']][] = $el;
        }
        $data1 = [];
        foreach ($level1 as $index => $el) {
            if (!isset($data1[$el['parent_id']])) $data1[$el['parent_id']] = array();
            $el['list'] = isset($data2[$el['id']]) ? $data2[$el['id']] : array();
            $data1[$el['parent_id']][] = $el;
        }
        $data = array();
        foreach ($level0 as $index => $el) {
            $el['list'] = isset($data1[$el['id']]) ? $data1[$el['id']] : array();
            $data[] = $el;
        }
        return $data;
    }

    /**
     * 记录商城点击日志
     */
    public function logs($consumerId, $storeId, $pageType = '', $pregnancyState = '', $extension = NULL, $birthId = '')
    {
        if ( !$consumerId || !$storeId) return FALSE;

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $log   = [];
        $store = (new Weixin())->queryCommon($this->table, ['id' => $storeId], '*');
        if ($store) {
            $log = [
                'hospital_id' => $store['hospital_id'],
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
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
            if ($extension) {
                if (is_array($extension)) $extension = json_encode($extension, JSON_UNESCAPED_UNICODE);
                $log['extension'] = $extension;
            }
            $model->insertCommon($this->logTable, $log);
        }
    }
}