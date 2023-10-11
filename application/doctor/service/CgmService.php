<?php

namespace app\doctor\service;

use app\common\model\Weixin;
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
    public function checkAuth() {
        $redis    = Cache::store('redis');
        $accessToken   = $redis->get('cgm:sisensing:auth:access_token');
        if (empty($accessToken)) {
            //硅基配置
            $config = $this->cgmConfig['sisensing'];
            $response = curlByPost($config['host'] . '/open/merchant/token',
                json_encode(['appKey' => $config['appKey'], 'secret' => 'NNfhRBnACz3YQzhUV0r6Z0YHumMO2ecv']),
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

    public function syncAllData($consumerId, $type = 'sisensing', $bizId ) {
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
        $config = $this->cgmConfig['sisensing'];
        $response1 = curlGet($config['host'] . '/open/device/list?pageNum=1&pageSize=100&bizId=' . $bizId, $this->sisensingRequestHeader());
        $response1 = json_decode($response1, TRUE);
        if (empty($response1) || $response1['code'] != 200) {
            // 出错退出
            return ["code" => 400, "msg" => '获取设备列表失败'];
        }
        if (!empty($response1['data']['records'])) {
            foreach ($response1['data']['records'] as $device) {
                $row = $wx ->queryCommon('t_glucometer_record',
                    ['consumer_id' => $consumerId, 'device_id' => $device['deviceId'], 'type' => $type],
                'MAX(index) maxIndex, MIN(index) minIndex');
                print_r($row);exit();
                if (!empty($row)) {
                    $response2 = curlGet($config['host'] . '/open/device/glucose?pageNum=1&pageSize', $this->sisensingRequestHeader());
                }
            }
        }
        return ["code" => 200, "msg" => "成功"];
    }

    function sisensingRequestHeader() {
        return 'Authorization: ' . $this->checkAuth();
    }

}