<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/9 17:00
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 * @desc        访问IP的白名单控制
 */

namespace app\common\logic\whitelist;

use think\Controller;

class WhiteList extends Controller
{
    /**
     * 验证访问者IP是否在白名单内
     * */
    public static function verifyClientIp()
    {
        $ip      = self::getClientIp();
        $ipValid = self::validateIP($ip);
        if ( !$ipValid) {
            http_response(['requestIP' => $ip], 70007, 403);
        }
    }

    /**
     * 获取用户IP地址
     */
    public static function getClientIp()
    {
        if ( !empty($_SERVER["HTTP_CLIENT_IP"])) {
            $cip = $_SERVER["HTTP_CLIENT_IP"];
        } else if ( !empty($_SERVER["HTTP_X_FORWARDED_FOR"])) {
            $cip = $_SERVER["HTTP_X_FORWARDED_FOR"];
        } else if ( !empty($_SERVER["REMOTE_ADDR"])) {
            $cip = $_SERVER["REMOTE_ADDR"];
        } else {
            $cip = '';
        }
        preg_match("/[\d\.]{7,15}/", $cip, $cips);
        $cip = isset($cips[0]) ? $cips[0] : 'unknown';
        unset($cips);

        return $cip;
    }

    /**
     * 查询白名单
     */
    public static function validateIP($ip)
    {
        $ipArr = model('WechatUtil')->queryCommon('t_whitelist', [
            'client_ip' => $ip,
            'is_delete' => 0,
        ], 'id');

        return (empty($ipArr)) ? FALSE : TRUE;
    }
}