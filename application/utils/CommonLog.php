<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    CommonLog.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 0:22
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\utils;

/**
 * Class CommonLog
 *
 * @datetime    2019/7/29 0:23
 * @description : 通用的接口访问日志
 * @package     app\common
 */
class CommonLog
{

    /**
     * 方法描述
     *
     * @param $requestParam : 请求参数
     * @param $url : url 地址
     * @param $requestRes : 返回信息
     * @author   rule
     * @datetime 2019/7/29 0:23
     *
     */
    public function addLog($requestParam, $url, $requestRes) {
        $log_path = APP_PATH . 'log/';
        $log_file = date("Y-m-d") . '.log';
        if (!is_dir($log_path)) {
            mkdir($log_path, 0777, true);
        }

        \Seaslog::info();

        $log_data = 'request_time: ' . date('Y-m-d H:i:s') . PHP_EOL . 'request_url: ' . $url . PHP_EOL . 'request_param: ' . json_encode($requestParam, JSON_UNESCAPED_SLASHES) . PHP_EOL . 'request_res: ' . $requestRes . PHP_EOL .PHP_EOL;
        file_put_contents($log_path . $log_file, $log_data, FILE_APPEND);
    }
}