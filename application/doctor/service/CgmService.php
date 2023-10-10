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
                ['appKey' => $config['appKey'], 'secret' => $config['secret']], [], 10);
            if (!empty($response) && $response['code'] == 200) {
                $data = $response['data'];
                $expires = intval($data['expires_in'] / 1000) - time() - 10 * 60;
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ":" . json_encode($data), 'log');
                $redis->set('cgm:sisensing:auth:access_token', $data['access_token'], $expires);
                $accessToken = $data['access_token'];
            }
        }
        return $accessToken;
    }

    public function syncAllData($consumerId, $type = 'sisensing', $bizId ) {
        $accessToken = $this->checkAuth();
        if (empty($accessToken)) {
            // 出错了
            return ["code" => 400, "msg" => '获取设备列表失败'];
        }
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
        $response1 = curlGet($config['host'] . '/open/device/list?pageNum=1&pageSize=100&bizId' . $bizId);
        if (empty($response1) || $response1['code'] != 200) {
            // 出错退出
            return ["code" => 400, "msg" => '获取设备列表失败'];
        }
        if (!empty($response1['data']['records'])) {
            foreach ($response1['data']['records'] as $device) {
                $row = $wx ->queryCommon('t_glucometer_record',
                    ['consumer_id' => $consumerId, 'device_id' => $device['deviceId'], 'type' => $type],
                'MAX(index) maxIndex, MIN(index) minIndex');
                if (!empty($row)) {

                    $response2 = curlGet($config['host'] . '/open/device/glucose?pageNum=1&pageSize');
                }
            }
        }

    }

}