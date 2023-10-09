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
                $expires = intval($data['expires_in'] / 1000) - time() - 5 * 60;
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ":" . json_encode($data), 'log');
                $redis->set('cgm:sisensing:auth:access_token', $data['access_token'], $expires);
                $accessToken = $data['access_token'];
            }
        }
        return $accessToken;
    }


}