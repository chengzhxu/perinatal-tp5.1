<?php
/**
 * Created by PhpStorm.
 * User: 1O1PC
 * Date: 2019/3/21
 * Time: 20:11
 */

use think\Db;
use think\Response;

/*回复函数单例*/

class Single
{
    private function __construct()
    {

    }

    static public $Response;

    static public function getinstance()
    {
        if ( !self::$Response) self::$Response = new Response;

        return self::$Response;
    }
}

/*日志函数*/

class LogHandler
{
    private function __construct()
    {

    }

    /**
     * 添加入参日志记录
     */
    static public function addInputParamRecord($content, $logTitle = '', $type = 'log')
    {
        trace('[ API HTTP REQUEST START : ' . getMsecToMescdate(getMsecTime()) . ' ]');
        trace($content);
        trace('[ API HTTP REQUEST END ]');
    }

    /**
     * 添加日志记录
     */
    static public function addRecord($content, $method, $line)
    {
        trace('[ INTERNAL METHOD LOG START : ' . getMsecToMescdate(getMsecTime()) . ' ]');
        trace('[ FUNC : ' . $method . ' ]');
        trace('[ LINE : ' . $line . ' ]');
        trace($content);
        trace('[ INTERNAL METHOD LOG END ]');
    }
}

/**
 * 统一日志函数
 * @param $data [array]       请求信息
 * @param $method [string]      方法名
 * @param $line [string]      所在行
 * @return              [null]        无
 */
function http_log($data = [], $method = __METHOD__, $line = __LINE__)
{
    LogHandler::addRecord($data, $method, $line);
}

/**
 * 统一请求参数记录
 * @param $data [array]       请求信息
 * @return              [null]        无
 */
function http_request($data = [])
{
    LogHandler::addInputParamRecord($data);
}

/**
 * 统一响应函数
 * @param $data [array]       响应信息 or 响应数据
 * @param $error_code [integer]     响应错误码
 * @param $status_code [integer]     HTTP请求状态码
 * @param $type [string]      响应类型
 * @return              [json]        响应数据
 */
function http_response($data = [], $error_code = 0, $status_code = 200, $type = 'json')
{
    // 响应数据体
    if ($data != []) {
        $data = [
            'data' => $data
        ];
    }

    // 响应错误码
    $data['error_code'] = $error_code;

    // 响应错误信息
    if ( !isset($data['message'])) {

        switch ($error_code) {
            case 0:
                $data['message'] = 'REQUEST_SUCCESSFULLY'; // 服务器已成功处理了请求；通常，这表示服务器提供了请求的网页
                break;
            /*case 201:
                $data['message'] = 'CREATED'; // 请求成功并且服务器创建了新的资源
                break;
            case 400:
                $data['message'] = 'INVALID REQUEST'; // 语义有误、请求参数有误
                break;
            case 401:
                $data['message'] = 'UNAUTHORIZED'; // 当前请求需要用户验证
                break;
            case 404:
                $data['message'] = 'NOT FOUND'; // 请求失败，请求所希望得到的资源未被在服务器上发现
                break;
            case 422:
                $data['message'] = 'UNPROCESABLE ENTITY'; // 请求格式正确，但是由于含有语义错误，无法响应
                break;
            case 403:
                $data['message'] = 'FORBIDDEN'; // 服务器已经理解请求，但是拒绝执行它
                break;
            case 408:
                $dataR['message'] = 'REQUEST TIMEOUT'; // 请求超时
                break;
            case 409:
                $data['message'] = 'CONFLICT'; // 由于和被请求的资源的当前状态之间存在冲突，请求无法完成
                break;
            case 500:
                $data['message'] = 'SYSTEM ERROR'; // 服务器遇到了一个未曾预料的状况，导致了它无法完成对请求的处理
                break;*/
            case 70001:
                $data['message'] = 'REQUEST_TYPE_ERROR'; // 业务错误代码：错误的请求方式
                break;
            case 70002:
                $data['message'] = 'PARAMS_ERROR'; // 业务错误代码：错误的请求参数
                break;
            case 70003:
                $data['message'] = 'REQUEST_EXPIRED'; // 业务错误代码：请求未在有效期
                break;
            case 70004:
                $data['message'] = 'SIGN_ERROR'; // 业务错误代码：签名错误
                break;
            case 70005:
                $data['message'] = 'TOKEN_INVALID'; // 业务错误代码：无效的TOKEN
                break;
            case 70006:
                $data['message'] = 'OPERATION_FAILED'; // 业务错误代码：业务操作失败
                break;
            case 70007:
                $data['message'] = 'IP_NOT_IN_WHITELIST'; // 业务错误代码：访问IP不在白名单
                break;
            case 70008:
                $data['message'] = 'NON_EXISTENT_RESOURCE'; // 业务错误代码：请求资源不存在
                break;
            default:
                break;
        }
    }

    $response = Single::getinstance();

    $response->create($data, $type, $status_code)->send();
    trace('[ API HTTP RESPONSE START : ' . getMsecToMescdate(getMsecTime()) . ' ]');
    trace($data);
    trace('[ API HTTP RESPONSE END ]');
    exit();
}

/**
 * 随机数函数
 */
function randomkeys($length = 20, $number = FALSE)
{
    $pattern = $number ? '1234567890' : '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    $key     = '';
    for ($i = 0; $i < $length; $i++) {
        $key .= $pattern{mt_rand(0, strlen($pattern) - 1)};
    }

    return $key;
}

/**
 * 获取毫秒级别的时间戳
 */
function getMsecTime()
{
    list($msec, $sec) = explode(' ', microtime());
    $msectime = (float)sprintf('%.0f', (floatval($msec) + floatval($sec)) * 1000);

    return $msectime;
}

/**
 * 毫秒转日期
 */
function getMsecToMescdate($msectime)
{
    $msectime = $msectime * 0.001;
    if (strstr($msectime, '.')) {
        sprintf("%01.3f", $msectime);
        list($usec, $sec) = explode(".", $msectime);
        $sec = str_pad($sec, 3, "0", STR_PAD_RIGHT);
    } else {
        $usec = $msectime;
        $sec  = "000";
    }
    $date = date("Y-m-d H:i:s.x", $usec);

    return $mescdate = str_replace('x', $sec, $date);
}

/**
 *  将xml转换为数组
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

if (!function_exists('M')) {
    /**
     * 采有TP5最新助手函数特性实现函数简写方式 M
     * @param string $name 表名
     * @return DB对象
     */
    function M($name = '')
    {
        if(!empty($name))
        {
            return Db::name($name);
        }
    }
}