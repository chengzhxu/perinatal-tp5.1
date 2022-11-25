<?php

namespace app\doctor\service;

use app\common\model\Weixin;
use think\facade\Log;

class BloodPressureService
{
    protected $table = 't_consumer_blood_pressure_record';


    /**
     * 更新血压记录
     */
    public function editItem(array $params)
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            $vRes = $this->validateParams($params);
            if (is_string($vRes)) return ['code' => 710001, 'msg' => $vRes];
            $vRes['consumer_id'] = $params['consumerId'];
            $birthId             = findConsumerLastDeliveryId($params['consumerId']);

            $model = new Weixin();

            $where = ['id' => $params['id'], 'consumer_id' => $params['consumerId'], 'delivery_id' => $birthId, 'is_delete' => 0];
            $item  = $model->queryCommon($this->table, $where, 'id');
            if ( !$item) return ['code' => 710002, 'msg' => '未找到对应的记录信息'];

            $model->updateCommon($this->table, ['id' => $params['id']], $vRes);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 删除患者血压记录
     */
    public function delItem(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => 'ID传入失败'];
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];

            $model = new Weixin();
            $birthId             = findConsumerLastDeliveryId($params['consumerId']);

            $where = [
                'id'          => $params['id'],
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'is_delete'   => 0
            ];
            if ( !$model->queryCommon($this->table, $where, 'id')) return ['code' => 710002, 'msg' => '未找到对应的血压记录'];

            $model->updateCommon($this->table, ['id' => $params['id']], ['is_delete' => 1]);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    private function validateParams(array $params)
    {
        $minVal = config('app.blood_pressure_set_low_val');
        $maxVal = config('app.blood_pressure_set_high_val');

        if (empty($params['id'])) return 'ID不能为空';
        if (empty($params['recordDate'])) return '日期不能为空';
        if ($params['recordDate'] > date('Y-m-d')) return '日期不能大于今天';
        if (empty($params['recordTime'])) return '时间不能为空';
        if (empty($params['highPressure'])) return '高压值不能为空';
        if ($params['highPressure'] > $maxVal) return '高压值不能超过' . $maxVal;
        if (empty($params['lowPressure'])) return '低压值不能为空';
        if ($params['lowPressure'] < $minVal) return '低压值不能低于' . $minVal;

        return [
            'record_date'   => $params['recordDate'],
            'record_time'   => $params['recordDate'] . ' ' . $params['recordTime'],
            'high_pressure' => $params['highPressure'],
            'low_pressure'  => $params['lowPressure'],
        ];
    }


    /**
     * 获取指定周期血压记录折线图数据
     */
    public function getChartsData(array $params)
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            if (empty($params['startDate']) || empty($params['endDate'])
                || strtotime($params['startDate']) > strtotime($params['endDate'])) {
                return ['code' => 710001, 'msg' => '日期范围异常'];
            }

            $birthId             = findConsumerLastDeliveryId($params['consumerId']);
            $dateArr    = [];               //记录时间
            $highValArr = [];               //高压值
            $lowValArr  = [];               //低压值

            $model  = new Weixin();
            $sql    = "select record_time, high_pressure, low_pressure from " . $this->table . " 
                where consumer_id = " . $params['consumerId'] . " and delivery_id = {$birthId} and record_date >= '" . $params['startDate'] . "' 
                and record_date <= '" . $params['endDate'] . "' and is_delete = 0 order by record_time";
            $result = $model->queryBySql($sql);
            foreach ($result as $row) {
                $dateArr[]    = date('Y-m-d H:i', strtotime($row['record_time']));
                $highValArr[] = $row['high_pressure'];
                $lowValArr[]  = $row['low_pressure'];
            }

            $firstDate = date('Y-m-d');
            $firstSql  = "select min(record_date) record_date from " . $this->table . " 
                        where consumer_id = " . $params['consumerId'] . " 
                        and delivery_id = {$birthId} and is_delete = 0 ";
            $firstRow  = $model->queryBySql($firstSql);
            if ($firstRow) $firstDate = $firstRow[0]['record_date'];

            return [
                'code' => 200,
                'msg'  => '',
                'data' => [
                    'dateArr'    => $dateArr,
                    'highValArr' => $highValArr,
                    'lowValArr'  => $lowValArr,
                    'firstDate'  => $firstDate
                ]
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取患者血压记录数据
     */
    public function getRecords(array $params)
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            if (empty($params['startDate']) || empty($params['endDate'])
                || strtotime($params['startDate']) > strtotime($params['endDate'])) {
                return ['code' => 710001, 'msg' => '日期范围异常'];
            }
            $birthId             = findConsumerLastDeliveryId($params['consumerId']);

            $sql    = "select id, record_date recordDate, record_time recordTime, high_pressure highPressure, 
                low_pressure lowPressure from " . $this->table . " 
                where consumer_id = " . $params['consumerId'] . " and delivery_id = {$birthId} and record_date >= '" . $params['startDate'] . "' 
                and record_date <= '" . $params['endDate'] . "' and is_delete = 0 order by record_time desc";
            $result = (new Weixin())->queryBySql($sql);
            foreach ($result as &$row) {
                $row['recordTime'] = date('H:i', strtotime($row['recordTime']));
            }

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取患者周期内每日最后一次血压数据
     */
    public function getLastItemGroupDate(array $params)
    {
        try {
            if (empty($params['consumerId']) || empty($params['startDate']) || empty($params['endDate'])) return [];

            $birthId             = findConsumerLastDeliveryId($params['consumerId']);
            $sql = "SELECT A.* FROM (
                    SELECT record_date, record_time, high_pressure, low_pressure FROM " . $this->table . " 
                    WHERE consumer_id = " . $params['consumerId'] . " and delivery_id = {$birthId} and is_delete = 0 
                    and record_date >= '" . $params['startDate'] . "' and record_date <= '" . $params['endDate'] . "'  
                    ORDER BY record_time DESC LIMIT 99999
                    ) A GROUP BY A.record_date ORDER BY A.record_time DESC";

            return (new Weixin())->queryBySql($sql);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }
}