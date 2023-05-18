<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: 流年 <liu21st@gmail.com>
// +----------------------------------------------------------------------

// 应用公共文件
use app\common\logic\wechat\WechatUtilNew;
use \app\common\model\Weixin;
use app\consumer\service\BirthService;
use app\common\service\DeliveryService;
use app\utils\Constant;
use phpmailer\PHPMailer;
use think\facade\Cache;
use think\facade\Log;

/**
 * http请求
 * @param string $url
 * @param string $method
 * @param string|array $fields
 * @return string
 */
function httpRequest($url, $method = 'GET', $fields = [])
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 100);

    $method = strtoupper($method);
    if ($method == 'GET' && !empty($fields)) {
        is_array($fields) && $fields = http_build_query($fields);
        $url = $url . (strpos($url, "?") === FALSE ? "?" : "&") . $fields;
    }
    curl_setopt($ch, CURLOPT_URL, $url);

    if ($method != 'GET') {
        $hadFile = FALSE;
        curl_setopt($ch, CURLOPT_POST, TRUE);
        if ( !empty($fields)) {

            if (is_array($fields)) {
                /* 支持文件上传 */
                if (class_exists('\CURLFile')) {

                    curl_setopt($ch, CURLOPT_SAFE_UPLOAD, TRUE);
                    foreach ($fields as $key => $value) {
                        if ($this->isPostHasFile($value)) {
                            $fields[$key] = new \CURLFile(realpath(ltrim($value, '@')));
                            $hadFile      = TRUE;
                        }
                    }
                } else if (defined('CURLOPT_SAFE_UPLOAD')) {
                    foreach ($fields as $key => $value) {
                        if ($this->isPostHasFile($value)) {

                            curl_setopt($ch, CURLOPT_SAFE_UPLOAD, FALSE);
                            $hadFile = TRUE;
                            break;
                        }
                    }
                }
            }
            $fields = ( !$hadFile && is_array($fields)) ? http_build_query($fields) : $fields;
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        }
    }

    /* 关闭https验证 */
    if ("https" == substr($url, 0, 5)) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
    }

    $content = curl_exec($ch);
    curl_close($ch);

    //return curl_error($ch);
    return $content;
}

/**
 * curl get 请求
 */
function curlGet($url, $header = "")
{

    $headerFinal = (is_array($header)) ? $header : [$header];
    $curl        = curl_init();
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'GET');
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headerFinal);
    curl_setopt($curl, CURLOPT_FAILONERROR, FALSE);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($curl, CURLOPT_HEADER, FALSE);

    if (1 == strpos("$" . $url, "https://")) {
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
    }
    $out_put = curl_exec($curl);
    curl_close($curl);

    return $out_put;
}

function curlFile($url, $data, $file, $header = [], $timeOut = 20)
{
    $data = array_merge($data, ['file' => new CURLFILE($file)]);
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => TRUE,
        CURLOPT_ENCODING       => "",
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => $timeOut,
        CURLOPT_FOLLOWLOCATION => TRUE,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => "POST",
        CURLOPT_POSTFIELDS     => $data,
        CURLOPT_HTTPHEADER     => $header
    ]);

    $data  = curl_exec($curl);
    $error = curl_errno($curl);
    if ($error) {
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";url:" . $url . ";return:" . $error, 'log');

        return "";
    }

    curl_close($curl);

    return $data;
}

/**
 * 通过curl post数据
 *
 * @param type $url
 * @param type $post_data
 * @param type $timeout
 * @param type $header
 * @param type $data_type
 * @return type
 */
function curlPost($url, $post_data = [], $header = "", $data_type = "", $timeout = 5)
{
    $ch = curl_init();

    $header = empty($header) ? [] : $header;
    //支持json数据数据提交
    if ($data_type == 'json') {
        $post_data   = json_encode($post_data);
        $header      = array_merge(
            $header,
            [
                'Content-Type: app/json; charset=utf-8',
                'Content-Length: ' . strlen($post_data),
            ]
        );
        $post_string = $post_data;
    } else {
        if ($data_type == 'raw') {
            $header      = array_merge(
                $header,
                [
                    'X-AjaxPro-Method:ShowList',
                    'Content-Type: app/json; charset=utf-8',
                    'Content-Length: ' . strlen($post_data),
                ]
            );
            $post_string = $post_data;
        } else {
            if ($data_type == 'raw+json') {
                $post_data   = json_encode($post_data);
                $header      = array_merge(
                    $header,
                    [
                        'X-AjaxPro-Method:ShowList',
                        'Content-Type: app/json; charset=utf-8',
                        'Content-Length: ' . strlen($post_data),
                    ]
                );
                $post_string = $post_data;
            } else {
                if (is_array($post_data)) {
                    $post_string = http_build_query($post_data, '', '&');
                } else {
                    $post_string = $post_data;
                }
            }
        }
    }
    //var_dump($post_string);
    //var_dump($header);exit;
    curl_setopt($ch, CURLOPT_POST, TRUE);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_string);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);    // https请求 不验证证书和hosts
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $header); //模拟的header头
    $result  = curl_exec($ch);
    $errorno = curl_errno($ch);

    if ($errorno) {
        return ['error' => 'curl请求错误', 'errorno' => $errorno, 'errmsg' => curl_error($ch)];
    }

    curl_close($ch);

    //return the response
    if (stristr($result, 'HTTP 404') || $result == '') {
        return ['error' => 'curl请求错误'];
    }

    return $result;
}

if ( !function_exists('curlByPost')) {
    function curlByPost($url, $param, $header = [], $timeOut = 20)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeOut);

        if (strpos($url, 'https') === TRUE) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        }

        if ( !empty($header)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        }

        curl_setopt($ch, CURLOPT_POSTFIELDS, $param);
        $data = curl_exec($ch);

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($httpCode != 200) {
            \Log::error(['url' => $url, 'param' => $param, 'err' => curl_error($ch)]);

            return "";
        }

        curl_close($ch);

        return $data;
    }
}

/**
 * 提交数据
 *
 * @param string $url 请求Url
 * @param string $method 请求方式
 * @param array   /string $headers Headers信息
 * @param array   /string $params 请求参数
 * @return 返回的
 */
function curlRequest($url, $method, $headers, $params)
{
    if (is_array($params)) {
        $requestString = http_build_query($params);
    } else {
        $requestString = $params ?: '';
    }
    if (empty($headers)) {
        $headers = ['Content-type: text/json'];
    } else {
        if ( !is_array($headers)) {
            parse_str($headers, $headers);
        }
    }
    // setting the curl parameters.
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    // turning off the server and peer verification(TrustManager Concept).
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    // setting the POST FIELD to curl
    switch ($method) {
        case "GET" :
            curl_setopt($ch, CURLOPT_HTTPGET, 1);
            break;
        case "POST":
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $requestString);
            break;
        case "PUT" :
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $requestString);
            break;
        case "DELETE":
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $requestString);
            break;
    }
    // getting response from server
    $response = curl_exec($ch);
    $errorno  = curl_errno($ch);
    if ($errorno) {
        return ['error' => '请求错误', 'errorno' => $errorno, 'errmsg' => curl_error($ch)];
    }

    //close the connection
    curl_close($ch);

    //return the response
    if (stristr($response, 'HTTP 404') || $response == '') {
        return ['error' => '请求错误'];
    }

    return $response;
}

/**
 * 方法描述 组装data数组
 *
 * @param
 * @name time
 * @return array|null
 * @author   zhd
 * @date     2019-07-11 14:05:30
 */
function margeArray($arr)
{

    if ( !empty($arr)) {
        if (is_array($arr)) {
            $data = $arr;

        } else {
            $array = $arr->toArray();
            $data  = [
                'page' => [
                    'page'      => isset($array['current_page']) ? $array['current_page'] : NULL,
                    'pageSize'  => isset($array['per_page']) ? (int)$array['per_page'] : NULL,
                    'total'     => isset($array['total']) ? $array['total'] : NULL,
                    'totalPage' => isset($array['last_page']) ? $array['last_page'] : NULL,
                ],
                'data' => $array['data'],
            ];
        }

        return $data;
    } else {
        return NULL;
    }
}

/**
 * 方法描述 组装data数组
 *
 * @param
 * @name time
 * @return array|null
 * @author   zhd
 * @date     2019-07-11 14:05:30
 */
function margeArrayToCamelCase($arr)
{

    if ( !empty($arr)) {
        if (is_array($arr)) {
            $data = $arr;

        } else {
            $array = $arr->toArray();
            $data  = [
                'page' => [
                    'page'      => isset($array['current_page']) ? $array['current_page'] : NULL,
                    'pageSize'  => isset($array['per_page']) ? (int)$array['per_page'] : NULL,
                    'total'     => isset($array['total']) ? $array['total'] : NULL,
                    'totalPage' => isset($array['last_page']) ? $array['last_page'] : NULL,
                ],
                'data' => \app\utils\CommonUtil::camelCase($array['data']),
            ];
        }

        return $data;
    } else {
        return NULL;
    }
}

/*
 * 获取待推送的文本内容
 * */
function querySendMsg($openid, $paramsArr)
{
    // 继续组装查询参数
    $array      = [
        ['wechat_code', '=', $paramsArr['wechat_code']],
        ['push_type', '=', $paramsArr['push_type']],
        ['is_delete', '=', 0],
        ['is_close', '=', 0],
        ['push_start_time', '<=', date('Y-m-d H:i:s', time())],
        ['push_end_time', '>=', date('Y-m-d H:i:s', time())],
    ];
    $contentRes = model('Weixin')->queryCommon('t_wx_push_rule', $array, 'id,push_content', 1);
    if ( !empty($contentRes) && $contentRes['push_content'] != NULL) { // 查得到
        $content = $contentRes['push_content'];
    } else {
        $content = ' ';
    }

    // 待回复文本记录log，也可写在该方法外记录log
    model('Weixin')->insertPushLogs($openid, 1, $content, 0);

    return $content;
}

function getPage($page, $pageSize, $total)
{
    return $pageObj = [
        'page'      => $page,
        'pageSize'  => $pageSize,
        'total'     => (int)$total,
        'totalPage' => ceil($total / $pageSize),
    ];
}

/**
 * 方法描述
 *
 * @param    * @param $birthday
 * @param $symbol
 * @name  time
 * @param $birthday
 * @param $symbol
 * @author   zhd
 * @date     2019-07-24 10:16:30
 */
function birthday($birthday, $symbol = '-', $currentTime = '')
{
    $unixTime = strtotime($birthday);
    if ( !$unixTime) return '';

    list($by, $bm, $bd) = explode($symbol, $birthday);

    if ($currentTime) {
        $cm  = date('n', $currentTime);
        $cd  = date('j', $currentTime);
        $age = date('Y', $currentTime) - $by - 1;
    } else {
        $cm  = date('n');
        $cd  = date('j');
        $age = date('Y') - $by - 1;
    }

    if ($cm > $bm || $cm == $bm && $cd > $bd) {
        $age++;
    }

    return $age;
}

/**
 * 方法描述
 *
 * @param    * @param $birthday
 * @param $symbol
 * @name  time
 * @param $birthday
 * @param $symbol
 * @param $targetDate
 * @author   zhd
 * @date     2019-07-24 10:16:30
 */
function birthdayAccurate($birthday, $targetDate, $symbol = '-')
{
    list($by, $bm, $bd) = explode($symbol, $birthday);

    list($age, $cm, $cd) = explode($symbol, $targetDate);

    $age = $age - $by - 1;
    if ($cm > $bm || $cm == $bm && $cd > $bd) {
        $age++;
    }

    return $age;
}

/**
 * 方法描述 获取孕周
 *
 * @param $lastMenstrual : 最后生理期
 * @return string
 * @author   zhd
 * @date     2019-07-24 13:45:30
 */
function gestationalWeek($lastMenstrual, $currTime = '', $isStr = TRUE)
{
    if ($lastMenstrual == '') {
        return $isStr ? '0' . Constant::WEEK_DAY . '0' . Constant::DAY : [0, 0];
    }
    $curr = $currTime == '' ? strtotime(date('Y-m-d', time())) : $currTime;
    $last = strtotime($lastMenstrual);
    if ($last == $curr) {
        return $isStr ? '0' . Constant::WEEK_DAY . '1' . Constant::DAY : [0, 0];
    }
    $time   = $curr - $last;
    $dayAll = $time / Constant::TWO_HOURS + 1; //17
    $day    = $dayAll % Constant::WEEK; //3
    if ($day == 0) $day = 7;
    $week = ($dayAll - $day) / Constant::WEEK; //2

    if ($week < 1) {
        $week = 0;
    }
    if ($day == 7) {
        $week++;
        $day = 0;
    }
    if ($week >= 42) {
        $week = 42;
        $day  = 0;
    }

    if ($isStr) return $week . Constant::WEEK_DAY . $day . Constant::DAY;

    return [$week, $day];
}

function gestationalAge($birthDay, $targetDate)
{
    $confinementTime = strtotime($birthDay);
    $targetTime      = strtotime($targetDate);
    if ($confinementTime > $targetTime) {
        return [0, 0, 0];
    }

    if ($confinementTime == $targetTime) {
        return [0, 0, 1];
    }

    $confinementDay   = date('d', $confinementTime);
    $confinementMonth = date('m', $confinementTime);
    $confinementYear  = date('Y', $confinementTime);

    $targetDay   = date('d', $targetTime);
    $targetMonth = date('m', $targetTime);
    $targetYear  = date('Y', $targetTime);

    $days   = 0;
    $months = 0;
    //计算年
    $years = $targetYear - $confinementYear;

    //计算月
    if ($targetMonth < $confinementMonth) {
        $months = (12 - $confinementMonth) + $targetMonth;
        $years  -= 1;
    } else {
        $months = $targetMonth - $confinementMonth;
    }

    //计算日
    //目标日数 大于 起始日数
    if ($confinementDay <= $targetDay) {
        $days = $targetDay - $confinementDay;
    } else {
        //起始当月天数
        $confinemenMonthDay = date('t', strtotime($birthDay));

        //目标上月天数
        if ($targetMonth == 1) {
            $targetMonthDay = 31;
        } else {
            $lastmonth      = ($targetMonth - 1);
            $targetMonthDay = date('t', strtotime(date('Y-' . $lastmonth . '-01')));
        }

        //起始月份日数 < 目标上月天数
        if ($confinementDay < $targetMonthDay) {
            $days = ($targetMonthDay - $confinementDay) + $targetDay;
        } else {
            $days = ($confinemenMonthDay - $confinementDay) + $targetDay;
        }
        $months -= 1;
    }

    if ($months < 0) {
        $months = 12 + $months;
        $years  -= 1;
    }

    //首月天数+1
    if ($years == 0 && $months == 0) {
        $days += 1;
    }

    return [$years, $months, $days];
}

function week($lastMenstrual, $currTime = '', $flag = 0)
{
    $curr = $currTime == '' ? strtotime(date('Y-m-d', time())) : $currTime;
    $last = strtotime($lastMenstrual);
    if ($last == $curr) {
        return 1;
    }
    $time   = $curr - $last;
    $dayAll = $time / Constant::TWO_HOURS + 1; //17
    $day    = $dayAll % Constant::WEEK; //3
    if ($day == 0) $day = 7;
    $week = ($dayAll - $day) / Constant::WEEK; //2

    if ($week < 1) {
        $week = 0;
    }
    if ($day == 7) {
        $week++;
        $day = 0;
    }
    if ($week >= 42) {
        $week = 42;
        $day  = 0;
    }
    if ($day !== 0 && $flag == 0) {
        $week++;
    }

    return $week;
}

/**
 * 获得预产期
 *
 * @param $date
 * @return false|string
 * @author   Dylan
 * @datetime 2019-08-17 14:22
 *
 */
function dueDate($date)
{
    return date("Y-m-d", strtotime("+280 days", strtotime($date)));
}

/**
 *  将xml转换为数组
 *
 * @param string $xml xml字符串
 * @return array         转换过后的数组
 */
function xml2Array($xml)
{
    //禁止引用外部xml实体
    libxml_disable_entity_loader(TRUE);
    $xmlstring = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
    $val       = json_decode(json_encode($xmlstring), TRUE);

    return $val;

}

/**
 * 随机数函数
 */
function randomkeys($length = 20, $number = FALSE)
{
    $pattern = $number ? '1234567890' : '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    $key     = '';
    for ($i = 0; $i < $length; $i++) {
        $key .= $pattern[mt_rand(0, strlen($pattern) - 1)];
    }

    return $key;
}

/**
 * 数组下标加一
 */
function arrayPlusOne($array)
{
    $arrayNum = count($array);
    $i        = 1;
    $j        = 0;
    $target   = [];
    while ($i <= $arrayNum) {
        $target[$arrayNum - $j] = $array[$arrayNum - $i];
        $i++;
        $j++;
    }

    return $target;
}

function uuid()
{
    $chars = md5(uniqid(mt_rand(), TRUE) . time());
    $uuid  = substr($chars, 0, 8) . '-';
    $uuid  .= substr($chars, 8, 4) . '-';
    $uuid  .= substr($chars, 12, 4) . '-';
    $uuid  .= substr($chars, 16, 4) . '-';
    $uuid  .= substr($chars, 20, 12);

    return $uuid;
}

/**
 * 方法描述 发送微信客服消息
 *
 * @param    * @param $openid
 * @param $content  推送的文本信息
 * @param $openid
 * @param $content
 * @param $userType 0:推送给医生 1:推送给消费者
 * @return bool|mixed|type
 * @author   zhd
 * @date     2019-08-05 15:25:30
 */
function subSendCustomMsg($openid, $content, $userType = 0)
{
    if ($userType == 1) {
        $config    =
            model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0], '*');
        $wechatObj = new WechatUtilNew($config);
    } else {
        $wechatObj = new WechatUtilNew();
    }

    $access_token = $wechatObj->getAccessToken(); // 获取公众号的基础access_token

    $url     = sprintf(\app\utils\WxUrlConstant::SEND_CUSTOM_MESSAGE, $access_token);
    $params  = [
        "touser"  => $openid,
        "msgtype" => "text",
        "text"    => ["content" => $content],
    ];
    $sendRes = curlPost($url, json_encode($params, JSON_UNESCAPED_UNICODE));

    $sendRes = json_decode($sendRes, TRUE);
    if ($sendRes && $sendRes['errcode'] == 0) {
        return TRUE;
    } else {
        return $sendRes;
    }
}

if ( !function_exists('get_client_ip')) {
    /**
     * 获得ip
     *
     * @param int $type
     * @return mixed
     * @author   Dylan
     * @datetime 2019/11/15 10:59
     *
     */
    function get_client_ip($type = 0)
    {
        $type = $type ? 1 : 0;
        static $ip = NULL;
        if ($ip !== NULL) {
            return $ip[$type];
        }
        if (isset($_SERVER['HTTP_X_REAL_IP']) && $_SERVER['HTTP_X_REAL_IP']) {//nginx 代理模式下，获取客户端真实IP
            $ip = $_SERVER['HTTP_X_REAL_IP'];
        } else if (isset($_SERVER['HTTP_CLIENT_IP'])) {//客户端的ip
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } else if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {//浏览当前页面的用户计算机的网关
            $arr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $pos = array_search('unknown', $arr);
            if (FALSE !== $pos) {
                unset($arr[$pos]);
            }
            $ip = trim($arr[0]);
        } else if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];//浏览当前页面的用户计算机的ip地址
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        // IP地址合法验证
        $long = sprintf("%u", ip2long($ip));
        $ip   = $long ? [$ip, $long] : ['0.0.0.0', 0];

        return $ip[$type];
    }

    function getGestationalWeek($lastMenstrual, $currentDate, $gestationalWeek = '')
    {
        if ($gestationalWeek == '') {
            if ($lastMenstrual == '') {
                return 'early';
            }
            $gestationalWeek = week($lastMenstrual, strtotime($currentDate), 1);
        }

        if ($gestationalWeek < 14) {
            return 'early';
        }
        if ($gestationalWeek >= 14 && $gestationalWeek < 28) {
            return 'mid';
        }
        if ($gestationalWeek >= 28) {
            return 'late';
        }
    }

    function switchWeightException($type)
    {
        switch ($type) {
            case 0 :
                return '增重合理';
                break;
            case 1 :
                return '增重过多';
                break;
            case 2 :
                return '增重过少';
                break;
            case 3 :
                return '增重过快';
                break;
        }
    }

    function restore_array($arr)
    {
        if ( !is_array($arr)) {
            return $arr;
        }
        $c   = 0;
        $new = [];
        foreach ($arr as $key => $value) {
            $new[$c] = $value;
            $c++;
        }

        return $new;
    }

    function switchAmPm($type)
    {
        switch ($type) {
            case 1 :
                return '上午';
                break;
            case 2 :
                return '下午';
                break;
            default :
                return '';
        }
    }

    function plusWeightValue($bmi)
    {

        switch ($bmi) {
            case $bmi < 18.5 :
                return '11-16';
                break;
            case 18.5 <= $bmi && $bmi < 24 :
                return '8-14';
                break;
            case 24 <= $bmi && $bmi < 28 :
                return '7-11';
                break;
            case $bmi >= 28 :
                return '5-9';
                break;
        }
    }

    function getBmiRangeValue($bmi)
    {

        switch ($bmi) {
            // bmi小于18.5
            case $bmi < Constant::LIMIT_BIM:
                return '消瘦';
                break;
            // bmi大于30
            case $bmi >= 28:
                return '肥胖';
                break;
            // bmi大于18.5 小于 25
            case $bmi >= Constant::LIMIT_BIM && $bmi < 24:
                return '正常';
                break;
            // bmi大于25 小于 30
            case $bmi >= 24 && $bmi < 28:
                return '超重';
                break;
        }
    }

    function sendMail($data, $mailTitle = '服务错误邮件')
    {
        $mail = new PHPMailer();
        $mail->isSMTP();// 使用SMTP服务
        $mail->CharSet    = "utf8";
        $mail->Host       = "smtp.exmail.qq.com";// 发送方的SMTP服务器地址
        $mail->SMTPAuth   = TRUE;// 是否使用身份验证
        $mail->Username   = 'itservice@doctopia.com.cn';/// 发送方的邮箱用户名
        $mail->Password   = 'Shanghai2018';// 发送方的邮箱密码
        $mail->SMTPSecure = "ssl";// 使用ssl协议方式
        $mail->Port       = 465;

        $mail->setFrom("itservice@doctopia.com.cn", "admin");// 设置发件人信息

        $mail->addAddress('Kirito.zhang@doctopia.com.cn', 'Kirito');

        $mail->Subject = $mailTitle;

        $mail->IsHTML(TRUE);
        $mail->Body = $data;

        if ( !$mail->send()) {
            return FALSE;
        } else {
            return TRUE;
        }
    }

    function convertGestational($num)
    {

        $end   = ($num - 1) * 7;
        $start = $num * 7 - 1;
        $s     = (date('Y-m-d', strtotime("- {$start} days", time())));
        $e     = date('Y-m-d', strtotime("- {$end} days", time()));

        return [$s, $e];
    }

    function pregnancyPhase($phase)
    {

        switch ($phase) {
            case 1 :
                $start = 7 * 14 - 1;
                $end   = 0;
                break;
            case 2 :
                $start = 7 * 28 - 1;
                $end   = 7 * 14 - 1;
                break;
            case 3 :
                $start = 7 * 42;
                $end   = 7 * 28 - 1;
                break;
        }

        $s = date('Y-m-d', strtotime("- {$start} days", time()));
        $e = date('Y-m-d', strtotime("- {$end} days", time()));

        return [$s, $e];
    }

    function pregnancyPhaseStr($weeks = 0)
    {
        if ($weeks < Constant::EARLY_PREGNANCY) return '孕早期';
        if ($weeks >= Constant::LATE_PREGNANCY) return '孕晚期';

        return '孕中期';
    }

    function consumerState($pregnancyState, $lastMenstrual)
    {

        if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {
            return '孕前';
        }
        if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {
            return gestationalWeek($lastMenstrual);
        }
    }

    function splitWeek($gestationalWeek)
    {
        return $gestationalWeek == '' ? '' : explode('周', $gestationalWeek)[0];
    }

    function findConsumerLastDeliveryId($consumerId = 0)
    {
        if ( !$consumerId) return FALSE;

        $birthId = Cache::store('redis')->get(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $consumerId));
        if (is_numeric($birthId) && $birthId >= 0) return $birthId;

        $consumer = (new Weixin())->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'pregnancy_state');
        if ( !$consumer || $consumer['pregnancy_state'] == Constant::PREGNANCY_STATE[0]) return 0;

        (new BirthService())->initConsumerBirth($consumerId);
        $birth = (new DeliveryService())->findLastBirth($consumerId, 'id');

        return $birth ? $birth['id'] : 0;
    }

    function getAssetInfo($url = '')
    {
        $result = [];

        $fileType = getFileType($url);
        if (strstr($fileType, 'image')) {
            $img = getimagesize($url);

            $result['width']    = $img['0'];
            $result['height']   = $img['1'];
            $result['duration'] = 0;
            $result['cover']    = $url;
            $result['parsable'] = 0;
        } else if (strstr($fileType, 'video')) {
            $result = getVideoInfo($url);
        }

        if ($result) $result['fileType'] = $fileType;

        return $result;
    }

    function getVideoInfo($url = '')
    {
        $result = [];
        // ff 分析url
        if ($url) {
            $cmd    = "ffprobe -v error -select_streams v:0 -show_entries stream=width,height,duration,bit_rate -of default=nw=1 " . $url . ' 2>&1';
            $output = [];
            exec($cmd, $output, $return_var);

            if ($return_var != 0) {
                return []; //$this->json(500, $result, $return_var);
            }

            if (empty($output)) {
                return []; //$this->json(500, $result, $return_var);
            }

            //生成cover
            //$cover = getVideoCover($url);

            //$result['cover'] = $cover;

            $result['width']    = stringToInteger($output[0]);
            $result['height']   = stringToInteger($output[1]);
            $result['duration'] = stringToInteger($output[2]);
        }

        return $result;
    }

    function getFileType($url)
    {
        // 取文件后缀名
        $str = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        // 图片格式
        $image = ['webp', 'jpg', 'png', 'ico', 'bmp', 'gif', 'tif', 'pcx', 'tga', 'bmp', 'pxc', 'tiff', 'jpeg', 'exif', 'fpx', 'svg', 'psd', 'cdr', 'pcd', 'dxf', 'ufo', 'eps', 'ai', 'hdri'];
        // 视频格式
        $video = ['mp4', 'avi', '3gp', 'rmvb', 'gif', 'wmv', 'mkv', 'mpg', 'vob', 'mov', 'flv', 'swf', 'mp3', 'ape', 'wma', 'aac', 'mmf', 'amr', 'm4a', 'm4r', 'ogg', 'wav', 'wavpack', "ts", "m3u8"];
        // 压缩格式
        $zip = ['rar', 'zip', 'tar', 'cab', 'uue', 'jar', 'iso', 'z', '7-zip', 'ace', 'lzh', 'arj', 'gzip', 'bz2', 'tz'];
        // 文档格式
        $text = ['exe', 'doc', 'ppt', 'xls', 'wps', 'txt', 'lrc', 'wfs', 'torrent', 'html', 'htm', 'java', 'js', 'css', 'less', 'php', 'pdf', 'pps', 'host', 'box', 'docx', 'word', 'perfect', 'dot', 'dsf', 'efe', 'ini', 'json', 'lnk', 'log', 'msi', 'ost', 'pcs', 'tmp', 'xlsb'];
        // 匹配不同的结果
        if ($str) {
            switch ($str) {
                case in_array($str, $image):
                    return 'image/' . $str;
                    break;
                case in_array($str, $video):
                    return 'video/' . $str;
                    break;
                case in_array($str, $zip):
                    return 'zip/' . $str;
                    break;
                case in_array($str, $text):
                    return 'text/' . $str;
                    break;
                default:
                    return 'not find';
                    break;
            }
        } else {
            return 'not find';
        }
    }

    function stringToInteger($str)
    {
//        $string = 'Nrs 89,994,874.0098';
//        output: 89994874.0098
        $result = preg_replace("/[^0-9\.]/", '', $str);

        return intval($result);
    }

    function getVideoCover($url)
    {
        $cover       = '';
        $path_prefix = '/upload/asset/';
        $md_url      = md5($url);
        if ($md_url) {
            $md_path = substr($md_url, 0, 2);

            $root_path = $_SERVER['DOCUMENT_ROOT'];

            if ( !$root_path) {
                $root_path = realpath(__DIR__ . '/../../..') . '/www/admin';
            }

            $cover_file_path = $root_path . $path_prefix . $md_path;
            if ( !is_dir(trim($cover_file_path))) {
                mkdir($cover_file_path);
            }

            $cover_file_path = $cover_file_path . '/' . $md_url . '.jpg';
            $time            = 1;

            $str = "ffmpeg -i " . $url . " -y -f mjpeg -ss 3 -t " . $time . " -s 320x240 " . $cover_file_path;
//            system($str);
            exec($str . ' > /dev/null 2>&1', $output, $return_var);
            $cover = $path_prefix . $md_path . '/' . $md_url . '.jpg';
        }

        return $cover;
    }

    function uploadFileByGw($filename)
    {
        $gwConfig = config("app.uploadConf");
        $url      = $gwConfig['host'] . '/yly-system/v1/oss/uploadFile';
        $param    = ['bucket' => $gwConfig['uploadBucket'], 'type' => $gwConfig['uploadType']];
        $header   = ["Authorization:Basic {$gwConfig['uploadBasic']}"];

        $result = curlFile($url, $param, $filename, $header);

        if (empty($result)) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . json_encode($param) . ";return:中台上传图片失败", 'log');

            return FALSE;
        }

        $urlResult = json_decode($result, TRUE);
        if (empty($urlResult['data']['url'])) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . json_encode($param) . ";return:中台上传图片失败2", 'log');

            return FALSE;
        }

        return $urlResult['data']['url'];
    }

    function downAndSaveFile($url, $savePath)
    {
        ob_start();
        readfile($url);
        $img = ob_get_contents();
        ob_end_clean();
        $size = strlen($img);
        $fp   = fopen($savePath, 'a');
        fwrite($fp, $img);
        fclose($fp);
    }

    /*
     * AES-128-ECB 加密
     * @parem data              数据
     * @parem $key              密钥
     *
     * @return string
     */
    function aesEncrypt($data, $key = '')
    {
        if ( !$data || !$key) return NULL;

        if (is_array($data)) $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        $data = openssl_encrypt($data, 'AES-128-ECB', $key, OPENSSL_RAW_DATA);

        return base64_encode($data);
    }

    /*
     * AES-128-ECB 解密
     * @parem data              加密数据
     * @parem $key              密钥
     *
     * @return string
     */
    function aesDecrypt($data, $key = '')
    {
        if ( !$data || !$key) return NULL;

        $encrypted = base64_decode($data);

        return openssl_decrypt($encrypted, 'AES-128-ECB', $key, OPENSSL_RAW_DATA);
    }
}