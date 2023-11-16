<?php

namespace app\doctor\service;

use app\utils\Constant;
use think\facade\Cache;

class TokenService
{
    /**
     * 检查医生端token
     */
    public function checkToken()
    {
        if (isset($_SERVER['HTTP_TOKEN'])) {
            $openid = Cache::store('redis')->get(sprintf(Constant::REDIS_DOCTOR_TOKEN, $_SERVER['HTTP_TOKEN']));
            if ($openid != false) {
                $userInfo = model('Weixin')->selectDocInfo($openid);
                if (empty($userInfo)) {
                    return ['data' => null, 'code' => 4409];
                }
                $data = $userInfo[0];
                if ($data['subscribe_status'] != 1) {
                    return ['data' => null, 'code' => 4410];
                }
                return ['data' => $data, 'code' => 200];
            } else {
                return ['data' => null, 'code' => 9999];
            }
        }
        return ['data' => null, 'code' => 4400];
    }
}