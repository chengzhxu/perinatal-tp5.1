<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use think\facade\Log;
use function GuzzleHttp\Psr7\str;

class BloodPressureService
{
    protected $table = 't_consumer_blood_pressure_record';
    protected $bloodPressureHighArr = [90, 140];            //高压正常范围
    protected $bloodPressureLowArr = [60, 90];              //低压正常范围

    /**
     * 获取首页血压记录
     */
    public function getLastItem(array $params)
    {
        if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];

        $birthId = isset($params['delivery_id']) ? $params['delivery_id'] : '';
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumer_id']);

        $where = [
            'consumer_id' => $params['consumer_id'],
            'delivery_id' => $birthId,
            'is_delete'   => 0
        ];
        if ( !empty($params['date'])) $where['record_date'] = $params['date'];
        $field = 'record_date, high_pressure highVal, low_pressure lowVal';

        $item = (new Weixin())->queryCommonOrder($this->table, $where, $field, 'record_time desc');
        if ($item) {
            $item['highFlag'] = $this->checkBloodPressureVal($item['highVal'], $item['lowVal'], 'high');
            $item['lowFlag']  = $this->checkBloodPressureVal($item['highVal'], $item['lowVal'], 'low');
        }

        return ['code' => 200, 'msg' => '', 'data' => $item];
    }

    /**
     * 新增血压记录
     */
    public function addItem(array $params)
    {
        try {
            if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            $vRes = $this->validateParams($params);
            if (is_string($vRes)) return ['code' => 710001, 'msg' => $vRes];

            $birthId = ( !empty($params['delivery_id']) && is_numeric($params['delivery_id']))
                ? $params['delivery_id'] : findConsumerLastDeliveryId($params['consumer_id']);

            $vRes['consumer_id'] = $params['consumer_id'];
            $vRes['delivery_id'] = $birthId;

            $model = new Weixin();

            $where = ['consumer_id' => $params['consumer_id'], 'delivery_id' => $birthId,
                      'is_delete'   => 0, 'record_time' => $vRes['record_time']
            ];
            $item  = $model->queryCommon($this->table, $where, 'id');
            if ($item) {                //已存在相同时间点的记录,覆盖
                $model->updateCommon($this->table, ['id' => $item['id']], $vRes);
            } else {                    //新增
                $model->insertCommon($this->table, $vRes);
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    private function validateParams(array $params, $isUpdate = FALSE)
    {
        $minVal = config('app.blood_pressure_set_low_val');
        $maxVal = config('app.blood_pressure_set_high_val');

        if ($isUpdate && empty($params['id'])) return 'ID不能为空';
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
     * 获取指定血压记录
     */
    public function findItemById(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => 'ID传入失败'];
            if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];

            $birthId = ( !empty($params['delivery_id']) && is_numeric($params['delivery_id']))
                ? $params['delivery_id'] : findConsumerLastDeliveryId($params['consumer_id']);

            $where = ['id' => $params['id'], 'consumer_id' => $params['consumer_id'], 'delivery_id' => $birthId, 'is_delete' => 0];
            $field = 'id, record_date recordDate, record_time recordTime, high_pressure highPressure, low_pressure lowPressure';
            $item  = (new Weixin())->queryCommon($this->table, $where, $field);
            if ( !$item) return ['code' => 710002, 'msg' => '未找到对应的记录信息'];

            $item['recordTime'] = date('H:i', strtotime($item['recordTime']));

            return ['code' => 200, 'msg' => '', 'data' => $item];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 更新血压记录
     */
    public function editItem(array $params)
    {
        try {
            if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            $vRes = $this->validateParams($params, TRUE);
            if (is_string($vRes)) return ['code' => 710001, 'msg' => $vRes];
            $birthId = ( !empty($params['delivery_id']) && is_numeric($params['delivery_id']))
                ? $params['delivery_id'] : findConsumerLastDeliveryId($params['consumer_id']);

            $vRes['consumer_id'] = $params['consumer_id'];
            $vRes['delivery_id'] = $birthId;

            $model = new Weixin();

            $where = ['id' => $params['id'], 'consumer_id' => $params['consumer_id'], 'delivery_id' => $birthId, 'is_delete' => 0];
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
     * 删除指定血压记录
     */
    public function delItem(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => 'ID传入失败'];
            if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];

            (new Weixin())->updateCommon($this->table, ['id' => $params['id']], ['is_delete' => 1]);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取指定日期血压记录次数
     */
    public function getCountByDate(array $params)
    {
        if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
        $date    = !empty($params['date']) ? $params['date'] : date('Y-m-d');
        $birthId = ( !empty($params['delivery_id']) && is_numeric($params['delivery_id']))
            ? $params['delivery_id'] : findConsumerLastDeliveryId($params['consumer_id']);

        $totalCount  = 0;            //总次数
        $normalCount = 0;            //正常次数

        $sql    = "select high_pressure, low_pressure from " . $this->table . " 
                where consumer_id = " . $params['consumer_id'] . " and delivery_id = {$birthId} 
                and record_date = '{$date}' and is_delete = 0";
        $result = (new Weixin())->queryBySql($sql);
        foreach ($result as $row) {
            if ($this->checkBloodPressureVal($row['high_pressure'], $row['low_pressure']) == 0) $normalCount++;
            $totalCount++;
        }

        return [
            'code' => 200,
            'msg'  => '',
            'data' => [
                'totalCount'    => $totalCount,
                'normalCount'   => $normalCount,
                'unNormalCount' => $totalCount - $normalCount
            ]
        ];
    }


    /**
     * 检查血压值是否在正常范围内
     *
     * @return int  - 0:正常； 1：过高； 2：过低
     */
    private function checkBloodPressureVal($highVal = 0, $lowVal = 0, $flag = 'all')
    {
        if ($flag == 'high') {         //高压
            if ($highVal >= $this->bloodPressureHighArr[1]) return 1;
            if ($highVal < $this->bloodPressureHighArr[0]) return 2;
        } else if ($flag == 'low') {
            if ($lowVal >= $this->bloodPressureLowArr[1]) return 1;
            if ($lowVal < $this->bloodPressureLowArr[0]) return 2;
        } else {
            if ($highVal < $this->bloodPressureHighArr[0] || $highVal >= $this->bloodPressureHighArr[1] ||
                $lowVal < $this->bloodPressureLowArr[0] || $lowVal >= $this->bloodPressureLowArr[1]) {
                return 1;
            }
        }

        return 0;
    }

    /**
     * 获取指定周期血压记录折线图数据
     */
    public function getChartsData(array $params)
    {
        try {
            if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            if (empty($params['startDate']) || empty($params['endDate'])
                || strtotime($params['startDate']) > strtotime($params['endDate'])) {
                return ['code' => 710001, 'msg' => '日期范围异常'];
            }

            $dateArr    = [];               //记录时间
            $highValArr = [];               //高压值
            $lowValArr  = [];               //低压值
            $birthId    = ( !empty($params['delivery_id']) && is_numeric($params['delivery_id']))
                ? $params['delivery_id'] : findConsumerLastDeliveryId($params['consumer_id']);

            $model  = new Weixin();
            $sql    = "select record_time, high_pressure, low_pressure from " . $this->table . " 
                where consumer_id = " . $params['consumer_id'] . " and delivery_id = {$birthId} 
                and record_date >= '" . $params['startDate'] . "' 
                and record_date <= '" . $params['endDate'] . "' and is_delete = 0 order by record_time";
            $result = $model->queryBySql($sql);
            foreach ($result as $row) {
                $dateArr[]    = date('Y-m-d H:i', strtotime($row['record_time']));
                $highValArr[] = $row['high_pressure'];
                $lowValArr[]  = $row['low_pressure'];
            }

            $isPrevious  = FALSE;
            $previousSql = "select id from " . $this->table . " where consumer_id = " . $params['consumer_id'] . " 
                             and delivery_id = {$birthId} and is_delete = 0 and record_date < '" . $params['startDate'] . "'";
            if ($model->queryBySql($previousSql)) $isPrevious = TRUE;

            return [
                'code' => 200,
                'msg'  => '',
                'data' => [
                    'dateArr'    => $dateArr,
                    'highValArr' => $highValArr,
                    'lowValArr'  => $lowValArr,
                    'isPrevious' => $isPrevious
                ]
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取指定周期血压记录日志
     */
    public function getRecords(array $params)
    {
        try {
            if (empty($params['consumer_id'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            if (empty($params['startDate']) || empty($params['endDate'])
                || strtotime($params['startDate']) > strtotime($params['endDate'])) {
                return ['code' => 710001, 'msg' => '日期范围异常'];
            }

            $birthId = ( !empty($params['delivery_id']) && is_numeric($params['delivery_id']))
                ? $params['delivery_id'] : findConsumerLastDeliveryId($params['consumer_id']);
            $res     = [];
            $sql     = "select id, record_time, high_pressure, low_pressure from " . $this->table . " 
                where consumer_id = " . $params['consumer_id'] . " and delivery_id = {$birthId} 
                and record_date >= '" . $params['startDate'] . "' 
                and record_date <= '" . $params['endDate'] . "' and is_delete = 0 order by record_time desc";
            $result  = (new Weixin())->queryBySql($sql);
            foreach ($result as $row) {
                $times = strtotime($row['record_time']);
                $date  = date('Y-m-d', $times);
                $time  = date('H:i', $times);

                $highFlag = $this->checkBloodPressureVal($row['high_pressure'], $row['low_pressure'], 'high');
                $lowFlag  = $this->checkBloodPressureVal($row['high_pressure'], $row['low_pressure'], 'low');

                $res[$date][] = [
                    'id'       => $row['id'],
                    'time'     => $time,
                    'highVal'  => $row['high_pressure'],
                    'lowVal'   => $row['low_pressure'],
                    'highFlag' => $highFlag,
                    'lowFlag'  => $lowFlag
                ];
            }

            $return = [];
            foreach ($res as $k => $v) {
                $return[] = [
                    'date'            => $k,
                    'gestationalWeek' => $params['last_menstrual'] ? '孕' . gestationalWeek($params['last_menstrual'], strtotime($k)) : '',
                    'data'            => $v
                ];
            }

            return ['code' => 200, 'msg' => '', 'data' => $return];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }
}