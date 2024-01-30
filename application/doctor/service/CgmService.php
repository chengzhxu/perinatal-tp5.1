<?php

namespace app\doctor\service;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\BloodSugarService;
use app\consumer\model\BloodSugarModel;
use app\utils\Constant;
use think\facade\Cache;
use think\facade\Log;

class CgmService
{
    private $cgmConfig;

    public function __construct()
    {
        $this->cgmConfig = config('app.cgm_config');
    }

    public function checkAuth()
    {
        $redis = Cache::store('redis');
        $accessToken = $redis->get('cgm:sisensing:auth:access_token');
        if (empty($accessToken)) {
            //硅基配置
            $config = $this->cgmConfig['sisensing'];
            $response = curlByPost($config['host'] . '/open/merchant/token',
                json_encode(['appKey' => $config['appKey'], 'secret' => $config['secret']]),
                array('Content-Type: application/json'), 10);
            $response = json_decode($response, TRUE);
            if (!empty($response) && $response['code'] == 200) {
                $data = $response['data'];
                $expires = intval($data['expires_in'] / 1000) - time() - 10 * 60;
                $redis->set('cgm:sisensing:auth:access_token', $data['access_token'], $expires);
                $accessToken = $data['access_token'];
            }
        }
        return $accessToken;
    }

    public function syncAllData($consumerId, $type, $bizId)
    {
        $wx = new Weixin();
        if (empty($bizId)) {
            $row = $wx->queryCommon('t_glucometer_bind',
                ['consumer_id' => $consumerId, 'type' => $type, 'state' => 0], 'biz_id');
            if (empty($row)) {
                return ["code" => 400, "msg" => '未绑定设备'];
            }
            $bizId = $row['biz_id'];
            if (empty($bizId)) {
                return ["code" => 400, "msg" => '业务资源ID为空'];
            }
        }
        $config = $this->cgmConfig[$type];
        $response1 = curlGet($config['host'] . '/open/device/list?pageNum=1&pageSize=100&bizId=' . $bizId, $this->sisensingRequestHeader());
        $response1 = json_decode($response1, TRUE);
        if (empty($response1) || $response1['code'] != 200) {
            // 出错退出
            return ["code" => 400, "msg" => '获取设备列表失败'];
        }
        if (!empty($response1['data']['records'])) {
            $table = $this->getRecordTable($consumerId);
            foreach ($response1['data']['records'] as $device) {
                $maxIndex = $wx->queryBySql("SELECT MAX(`index`) maxIdx from {$table} WHERE consumer_id = {$consumerId} AND device_id = '{$device['deviceId']}' AND `type` = '{$type}'");
                if (empty($maxIndex['maxIdx']) || $maxIndex['maxIdx'] < $device['index']) {
                    $startIdx = empty($maxIndex['maxIdx']) ? 60 : $maxIndex['maxIdx'];
                    $response2 = curlGet($config['host'] . '/open/device/glucose?pageNum=1&pageSize=50000&deviceId=' . $device['deviceId'] . '&index=' . $startIdx . '&bizId=' . $bizId, $this->sisensingRequestHeader());
                    $response2 = json_decode($response2, TRUE);
                    if (empty($response2) || $response2['code'] != 200) {
                        return ["code" => 400, "msg" => '获取数据失败'];
                    }
                    if (!empty($response2['data']['records'])) {
                        foreach ($response2['data']['records'] as $record) {
                            $date = date('Y-m-d H:i:s', floor($record['t'] / 1000));
                            $wx->queryBySql("INSERT IGNORE INTO {$table} (`consumer_id`, `device_id`, `value`, `index`, `trend`, `ast`, `time`, `type`) VALUES ({$consumerId}, '{$device['deviceId']}', {$record['v']}, {$record['i']}, {$record['s']}, {$record['ast']}, '{$date}', '{$type}')");
                        }
                        //更新t_glucometer_bind 真实同步数据时间 方便其他地方查询
                        $wx->updateCommon('t_glucometer_bind', ['consumer_id' => $consumerId, 'type' => $type], ['record_time' => date('Y-m-d H:i:s', time())]);
                    }
                }
            }
        }
        //更新更新时间
        $wx->updateCommon('t_glucometer_bind', ['consumer_id' => $consumerId, 'type' => $type], ['update_time' => date('Y-m-d H:i:s', time())]);
        return ["code" => 200, "msg" => "成功"];
    }

    function sisensingRequestHeader()
    {
        return 'Authorization: ' . $this->checkAuth();
    }

    public function ayncLastData($consumerId)
    {
        $wx = new Weixin();
        $brands = $wx->queryCommonsOrder('t_glucometer_bind', ['consumer_id' => $consumerId, 'state' => 0], '*', 'update_time asc');
        $brandTypes = [];
        if (!empty($brands)) {
            $table = $this->getRecordTable($consumerId);
            foreach ($brands as $brand) {
                $brandTypes[] = $brand['type'];
                if (time() - strtotime($brand['update_time']) < 300) {
                    // 小于5分钟不同步
                    continue;
                }
                $config = $this->cgmConfig[$brand['type']];
                $response = curlGet($config['host'] . '/open/device/list?pageNum=1&pageSize=100&bizId=' . $brand['biz_id'], $this->sisensingRequestHeader());
                $response = json_decode($response, TRUE);
                if (!empty($response) && $response['code'] == 200 && !empty($response['data']['records'])) {
                    $device = $response['data']['records'][0];
                    $row = $wx->queryCommon($table,
                        ['consumer_id' => $consumerId, 'device_id' => $device['deviceId'], 'type' => $brand['type']],
                        'MAX(`index`) maxIndex');
                    if (empty($row['maxIndex']) || $row['maxIndex'] < $device['index']) {
                        $startIdx = empty($row['maxIndex']) ? 60 : $row['maxIndex'];
                        $response = curlGet($config['host'] . '/open/device/glucose?pageNum=1&pageSize=50000&deviceId=' . $device['deviceId'] . '&index=' . $startIdx . '&bizId=' . $brand['biz_id'],
                            $this->sisensingRequestHeader());
                        $response = json_decode($response, TRUE);
                        if (!empty($response['data']['records'])) {
                            foreach ($response['data']['records'] as $record) {
                                $date = date('Y-m-d H:i:s', floor($record['t'] / 1000));
                                $wx->queryBySql("INSERT IGNORE INTO {$table} (`consumer_id`, `device_id`, `value`, `index`, `trend`, `ast`, `time`, `type`) VALUES ({$consumerId}, '{$device['deviceId']}', {$record['v']}, {$record['i']}, {$record['s']}, {$record['ast']}, '{$date}', '{$brand['type']}')");
                            }
                            // 有同步数据 方便其他地方查询
                            $wx->updateCommon('t_glucometer_bind', ['consumer_id' => $consumerId, 'type' => $brand['type']], ['record_time' => date('Y-m-d H:i:s', time())]);
                        }
                    }
                    //更新更新时间
                    $wx->updateCommon('t_glucometer_bind', ['consumer_id' => $consumerId, 'type' => $brand['type']], ['update_time' => date('Y-m-d H:i:s', time())]);
                }
            }
        }
        return $brandTypes;
    }

    public function dataByRange($consumerId, $hospitalId, $beginDate, $endDate)
    {
        if (empty($consumerId) || empty($beginDate) || empty($endDate)) {
            return ['code' => 4400, 'data' => [], 'msg' => '参数不能为空'];
        }
        $sDate = date_create($beginDate);
        $eDate = date_create($endDate);
        if ($sDate > $eDate) {
            return ['code' => 4400, 'data' => [], 'msg' => '起始日期不能大于结束日期'];
        }
        $wx = new Weixin();
        $brands = $wx->queryCommonsOrder('t_glucometer_bind', ['consumer_id' => $consumerId], '*', 'update_time asc');
        if (empty($brands)) {
            return ['code' => 200, 'data' => [], 'msg' => 'no brands'];
        }
        //获取医院设置的上下限
        $hospitalBounds = $this->getHospitalBounds($hospitalId);
        $data = [];
        $table = $this->getRecordTable($consumerId);
        while ($sDate <= $eDate) {
            $dateStr = date_format($sDate, 'Y-m-d');
            $bTime = $dateStr . ' 00:00:00';
            $eTime = $dateStr . ' 23:59:59';
            $cgmData = $wx->queryBySql("SELECT `value`, `ast`, `time` FROM {$table} WHERE consumer_id = {$consumerId} AND `time` >= '{$bTime}' AND `time` <= '{$eTime}' AND `value` > 0 order by `time` asc");
            $fingertipData = $wx->queryBySql("SELECT `value`, record_time `time` FROM t_cgm_fingertip_record WHERE consumer_id = {$consumerId} AND is_delete = 0 AND record_time >= '{$bTime}' AND record_time <= '{$eTime}' order by record_time asc");
            $isPregnancy = $this->isPregnancyByDate($dateStr, $consumerId);
            $data[] = ['date' => $dateStr, 'cgmList' => empty($cgmData) ? [] : $cgmData, 'fingertipList' => empty($fingertipData) ? [] : $fingertipData, 'cgmBounds' => $hospitalBounds[$isPregnancy ? 'pregnancy' : 'nonpregnancy']];
            $sDate = date_add($sDate, date_interval_create_from_date_string('1 days'));
        }
        return ['code' => 200, 'data' => $data, 'msg' => 'success'];
    }

    public function getDataByDate($consumerId, $date)
    {
        $wx = new Weixin();
        $brandTypes = $this->ayncLastData($consumerId);

        $startTime = $date . ' 00:00:00';
        $endTime = $date . ' 23:59:59';
        $table = $this->getRecordTable($consumerId);
        $cgmData = $wx->queryBySql("SELECT `value`, `ast`, `time` FROM {$table} WHERE consumer_id = {$consumerId} AND `time` >= '{$startTime}' AND `time` <= '{$endTime}' AND `value` > 0 order by `time` asc");
        $fingertipData = $wx->queryBySql("SELECT `id`, `value`, record_time `time` FROM t_cgm_fingertip_record WHERE consumer_id = {$consumerId} AND is_delete = 0 AND record_time >= '{$startTime}' AND record_time <= '{$endTime}' order by record_time asc");

        $isPregnancy = $this->isPregnancyByDate($date, $consumerId);
        $bloodList = [];
        $cgmBounds = [];
        if (empty($cgmData) && empty($fingertipData)) {
            //没有cgm和新的指尖血 就读老的表
            $blood = $wx->queryBySql("SELECT result.id resultId, result.record_date recordDate, 
        case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as value, 
        case when right(result.base_value, 1) != 0 then result.base_value else round(result.base_value) end as baseValue,
        indicator.indicator_code indicatorCode, result.value_unit valueUnit, result.record_key recordKey, 
        result.record_target_date recordTargetDate, result.extra_type extraType, 
        result.start_time startTime, result.end_time endTime FROM t_user_indicator indicator LEFT JOIN t_user_record_result result ON indicator.indicator_code = result.record_type AND result.is_delete = 0 AND result.op_status = 0 AND result.consumer_id = {$consumerId} AND record_date = '{$date}' WHERE indicator.report_code = 'blood_sugar_record' AND indicator.is_delete = 0 AND indicator.op_status = 0 ");
            $bloodSugarService = new BloodSugarService();
            $pregnancyState = $isPregnancy ? 'pregnancy' : 'non-pregnancy';
            foreach ($blood as $v) {
                $new = $bloodSugarService->addMarkAndProperties($v['value'], $v['indicatorCode'], $pregnancyState);
                if (!empty($new)) {
                    $v['mark'] = $new['mark'];
                    $v['property'] = empty($new['property']) ? '' : $new['property'];
                }
                $bloodList[$v['indicatorCode']] = $v;
            }
        } else {
            //有cgm或新的指尖血数据 需要返回医院设置的cgm范围
            $hospitalInfo = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            $hospitalBounds = $this->getHospitalBounds($hospitalInfo['id']);
            $cgmBounds = $hospitalBounds[$isPregnancy ? 'pregnancy' : 'nonpregnancy'];
        }

        return ['code' => 200, 'msg' => 'success', 'data' => ['consumerId' => $consumerId, 'brandTypes' => $brandTypes, 'cgmList' => $cgmData, 'fingerTipList' => $fingertipData, 'oldData' => $bloodList, 'cgmBounds' => $cgmBounds]];
    }

    public function deleteGrant($consumerId, $type, $bizId)
    {
        if (empty($type) || empty($bizId)) {
            return ['code' => 4400, 'msg' => '传参不能为空'];
        }
        $config = $this->cgmConfig[$type];
        $response = curlRequest($config['host'] . '/open/grant', "DELETE", [$this->sisensingRequestHeader()], ['bizId' => $bizId]);
        $response = json_decode($response, TRUE);
        if ($response && $response['code'] == 200 && $response['data'] == "SUCCESS") {
            (new Weixin())->updateCommon('t_glucometer_bind', ['consumer_id' => $consumerId, 'type' => $type], ['state' => 1]);
        }
        return ['code' => $response['code'], 'msg' => $response['msg']];
    }

    private function getRecordTable($consumerId)
    {
        $name = 't_glucometer_record_';
        if (empty($consumerId)) {
            return $name . '1';
        }
        $num = intval(substr((string)$consumerId, -1));
        return $name . ($num % 3 + 1);
    }

    /*
     * 获取最后一条cgm 或 指尖记录
     */
    public function getLastRecord($consumerId, $date)
    {
        $wx = new Weixin();
        $table = $this->getRecordTable($consumerId);
        if (empty($date)) {
            $cgmData = $wx->queryBySql("SELECT `value`, `ast`, `time` FROM {$table} WHERE consumer_id = {$consumerId} AND `value` > 0 order by `time` desc limit 1");
            $fingertipData = $wx->queryBySql("SELECT `value`, record_time `time` FROM t_cgm_fingertip_record WHERE consumer_id = {$consumerId} AND is_delete = 0 order by record_time desc limit 1");
        } else {
            $startTime = $date . ' 00:00:00';
            $endTime = $date . ' 23:59:59';
            $cgmData = $wx->queryBySql("SELECT `value`, `ast`, `time` FROM {$table} WHERE consumer_id = {$consumerId} AND `time` >= '{$startTime}' AND `time` <= '{$endTime}' AND `value` > 0 order by `time` desc limit 1");
            $fingertipData = $wx->queryBySql("SELECT `value`, record_time `time` FROM t_cgm_fingertip_record WHERE consumer_id = {$consumerId} AND is_delete = 0 AND record_time >= '{$startTime}' AND record_time <= '{$endTime}' order by record_time desc limit 1");
        }
        if (empty($cgmData)) {
            return $fingertipData;
        } else if (empty($fingertipData)) {
            return $cgmData;
        }
        return strtotime($cgmData[0]['time']) > strtotime($fingertipData[0]['time']) ? $cgmData : $fingertipData;
    }

    public function getHospitalBounds($hospitalId)
    {
        $sqlData = (new Weixin())->queryCommonsOrder('t_hospital_cgm_bound', ['hospital_id' => $hospitalId], 'lower_limit lowerLimit, upper_limit upperLimit, type, warning_permissions warningPermissions, warning, warning_lower warningLower, warning_upper warningUpper', 'type');
        $result = [];
        if (!empty($sqlData)) {
            foreach ($sqlData as $data) {
                if ($data['type'] == 0) {
                    $result['pregnancy'] = $data;
                } else if ($data['type'] == 1) {
                    $result['nonpregnancy'] = $data;
                }
            }
        }
        if (!isset($result['pregnancy'])) {
            $result['pregnancy'] = ['lowerLimit' => 3.9, 'upperLimit' => 7.8, 'type' => 0, 'warning' => 0, 'warningLower' => 0, 'warningUpper' => 0];
        }
        if (!isset($result['nonpregnancy'])) {
            $result['nonpregnancy'] = ['lowerLimit' => 3.9, 'upperLimit' => 7.8, 'type' => 1, 'warning' => 0, 'warningLower' => 0, 'warningUpper' => 0];
        }
        return $result;
    }

    public function isPregnancyByDate($date, $consumerId)
    {
        $delivers = (new Weixin())->queryCommonsOrder('t_delivery_result', ['consumer_id' => $consumerId, 'is_delete' => 0], 'pregnancy_date pregnancyDate, delivery_time deliveryTime, is_born isBorn', 'is_born, delivery_time desc, pregnancy_date desc, id desc');
        //根据分娩记录 查看当前时间是不是孕期
        if (!empty($delivers)) {
            $curTime = strtotime($date);
            foreach ($delivers as $delivery) {
                if ($delivery['isBorn'] === 0 && !empty($delivery['pregnancyDate']) && $curTime > strtotime('+280 day', strtotime($delivery['pregnancyDate']))) {
                    // 比未出生的预产期 还大 是非孕期
                    break;
                }
                if (!empty($delivery['deliveryTime']) && $curTime > strtotime($delivery['deliveryTime'])) {
                    break;
                }
                if (!empty($delivery['pregnancyDate']) && $curTime > strtotime($delivery['pregnancyDate'])) {
                    // 孕期
                    return true;
                }
            }
        }
        return false;
    }

    public function hasCGMWarningByDate($consumerId, $date, $min, $max)
    {
        $wx = new Weixin();
        $startTime = $date . ' 00:00:00';
        $endTime = $date . ' 23:59:59';
        $table = $this->getRecordTable($consumerId);
        $cgmData = $wx->queryBySql("SELECT `value`, `ast`, `time` FROM {$table} WHERE consumer_id = {$consumerId} AND `time` >= '{$startTime}' AND `time` <= '{$endTime}' AND `value` > 0 AND (`value` > {$max} OR `value` < {$min}) LIMIT 1");
        return !empty($cgmData);
    }
}