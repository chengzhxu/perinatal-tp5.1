<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/2 10:19
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


use app\common\logic\wechat\WechatUtilNew;

class BaseUtil
{
    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-08-02 10:23:30
     * @param      $url    jssdk授权url
     * @param      $list   授权功能列表
     * @param null $config 加载的config
     * @name       time
     * @return array|bool
     */
    public static function jsSdk($url, $list, $config = null, $userType = 0)
    {

        if ($url == null || $url == "") {
            return false;
        }
        if ($list != null && $list != '') {
            $listArray = strpos($list, ",");
        } else {
            $listArray = null;
        }
        $wechat = new WechatUtilNew($config);
        $signPackage = $wechat->getSignJsPackageNew($url, $listArray, $userType);

        return $signPackage;
    }

}