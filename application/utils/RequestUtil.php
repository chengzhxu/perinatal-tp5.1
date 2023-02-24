<?php

namespace app\utils;

use app\common\model\Weixin;

class RequestUtil
{
    public static function log(array $data)
    {
        if ( !$data) return NULL;

        if (empty($data['endtimes'])) $data['endtimes'] = DateUtil::getMsecTime();
        $data['difftimes'] = $data['endtimes'] - $data['starttimes'];
        if ($data['difftimes'] > 300) {             //2023-02-24
            (new Weixin())->insertCommon('t_request_logs', $data);
        }
    }
}