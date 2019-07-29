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
use app\utils\Constant;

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

    //curl_setopt($curl, CURLOPT_HEADER, true);   如不输出json, 请打开这行代码，打印调试头部状态码。

    if (1 == strpos("$" . $url, "https://")) {
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
    }
    $out_put = curl_exec($curl);
    curl_close($curl);

    return $out_put;
}

/**
 * 通过curl post数据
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
        $header      = array_merge($header, [
            'Content-Type: app/json; charset=utf-8',
            'Content-Length: ' . strlen($post_data)
        ]);
        $post_string = $post_data;
    } else if ($data_type == 'raw') {
        $header      = array_merge($header, [
            'X-AjaxPro-Method:ShowList',
            'Content-Type: app/json; charset=utf-8',
            'Content-Length: ' . strlen($post_data)
        ]);
        $post_string = $post_data;
    } else if ($data_type == 'raw+json') {
        $post_data   = json_encode($post_data);
        $header      = array_merge($header, [
            'X-AjaxPro-Method:ShowList',
            'Content-Type: app/json; charset=utf-8',
            'Content-Length: ' . strlen($post_data)
        ]);
        $post_string = $post_data;
    } else if (is_array($post_data)) {
        $post_string = http_build_query($post_data, '', '&');
    } else {
        $post_string = $post_data;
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

/**
 * 提交数据
 * @param  string $url 请求Url
 * @param  string $method 请求方式
 * @param  array /string $headers Headers信息
 * @param  array /string $params 请求参数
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
    } else if ( !is_array($headers)) {
        parse_str($headers, $headers);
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
 * @author   zhd
 * @date     2019-07-11 14:05:30
 * @param
 * @name time
 */
function margeArray($arr){

    if (!empty($arr)){
        if (is_array($arr)){
            $data = $arr;

        } else {
            $array = $arr->toArray();
            $data = [
                'page' => [
                    'page' => isset($array['current_page']) ? $array['current_page'] : null,
                    'pageSize' => isset($array['current_page']) ? count($array['data']) : null,
                    'total' => isset($array['total']) ? $array['total'] : null,
                    'totalPage' => isset($array['last_page']) ? $array['last_page'] : null,
                ],
                'data' => $array['data']
            ];
        }
        return $data;
    } else {
        return null;
    }
}

/**
 * 接口授权验证
 */
function validToken($token)
{
    if (empty($token)) {
        header("Content-type: application/json; charset=utf-8");
        die(json_encode(['code' => 407,'message' => \app\utils\Error::message(407)], 320));
    }

    // 验证 token 是否存在或有效
    $validResObj = new \app\v1\model\Token();
    $validRes = $validResObj->validateToken($token);

    if (!$validRes) {
        header("Content-type: application/json; charset=utf-8");
        die(json_encode(['code' => 408, 'message' => \app\utils\Error::message(408)], 320));
    }
}

/*
     * 获取待推送的文本内容
     * */
function querySendMsg($openid, $paramsArr)
{
    // 继续组装查询参数
    $paramsArr['is_delete']       = 0;
    $paramsArr['is_close']        = 0;
    $paramsArr['push_start_time'] = ['<=', date('Y-m-d H:i:s', time())];
    $paramsArr['push_end_time']   = ['>=', date('Y-m-d H:i:s', time())];
    $contentRes                   = model('Weixin')->queryCommon('t_wx_push_rule', $paramsArr, 'id,push_content', 1);
    if ( !empty($contentRes) && $contentRes['push_content'] != NULL) { // 查得到
        $content = $contentRes['push_content'];
    } else {
        $content = ' ';
    }

    // 待回复文本记录log，也可写在该方法外记录log
    model('Weixin')->insertPushLogs($openid, 1, $content, 0);

    return $content;
}

function getPage($page,$pageSize,$total){
    return $pageObj = [
        'page' => $page,
        'pageSize' => $pageSize,
        'total' => (int)$total,
        'totalPage' => ceil($total/$pageSize),
    ];
}

/**
 * 方法描述
 *
 * @author   zhd
 * @date     2019-07-24 10:16:30
 * @param    * @param $birthday
 * @param $symbol
 * @name  time
 * @param $birthday
 * @param $symbol
 */
function birthday($birthday,$symbol)
{
    list($by,$bm,$bd)=explode($symbol,$birthday);
    $cm=date('n');
    $cd=date('j');
    $age=date('Y')-$by-1;
    if ($cm>$bm || $cm==$bm && $cd>$bd) $age++;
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
function gestationalWeek($lastMenstrual){
    $curr = strtotime(date('Y-m-d',time()));
    $last =  strtotime($lastMenstrual);
    $time = $curr - $last;
    $dayall = $time / Constant::TWO_HOURS ;
    $day = $dayall % Constant::WEEK;
    $week = floor($dayall / Constant::WEEK);

    return $week.Constant::WEEK_DAY.$day.Constant::DAY;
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
 * 数组下标加一
 */
function arrayPlusOne($array){
    $arrayNum = count($array);
    $i = 1;
    $j = 0;
    $target = [];
    while ($i <= $arrayNum){
        $target[$arrayNum-$j] = $array[$arrayNum-$i];
        $i++;
        $j++;
    }

    return $target;
}

/**
 *
 * 生成带参数的永久二维码
 * Author Kevin
 * @param  $expSec      [int]   有效期时长，单位秒
 * @param  $sceneVal    [int or string]   具体场景值
 * @param  $isNum       [int]   场景值是否为数字；(默认)0=不为数字，即字符串；1=为数字；
 *
 * @return json
 */
function createParamTempQRCode($sceneVal,$obj,$isNum = 0)
{
    // 组装二维码场景值
    if ($isNum == 0) { // 字符串场景值
        $paramData = '{"action_name": "QR_LIMIT_STR_SCENE", "action_info": {"scene": {"scene_str": "'.$sceneVal.'"}}}';
    } else { // 数字场景值
        $paramData = '{"action_name": "QR_LIMIT_SCENE", "action_info": {"scene": {"scene_id": "'.$sceneVal.'"}}}';
    }
    // 0 生成要求医生的二维码 ，否则为生成妈妈二维码
    if ($obj == 0) {
        $wechat = new \app\common\logic\wechat\WechatUtilNew();
    } else {
        //TODO 医院
    }

    $access_token = $wechat->getAccessToken(); // 获取消费者公众号的基础access_token
    $url = sprintf(\app\utils\WxUrlConstant::CREATE_QRCODE,$access_token);
    $qrcodeRes=json_decode(curlPost($url,$paramData));//获取ticket
    $qrUrl=sprintf(\app\utils\WxUrlConstant::SHOW_QRCODE,$qrcodeRes->ticket);
    return json_encode(array('qrcode_url' => $qrUrl));
}