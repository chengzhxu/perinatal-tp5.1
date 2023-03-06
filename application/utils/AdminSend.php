<?php

namespace app\utils;

use Single;
use think\Response;

trait AdminSend
{

    static public $Response;

    static public function getinstance()
    {
        if (!self::$Response) {
            self::$Response = new Response;
        }

        return self::$Response;
    }

    /**
     * 方法描述
     *
     * @param int    $code    : 结果状态码
     * @param array  $data    : 结果数据
     * @param string $message : 结果状态信息
     * @param array  $header  : 请求头
     * @return void
     * @author   zhd
     * @date     2019-07-11 11:14:30
     */
    public static function returnMsg($code = 200, $data = [], $message = '', $header = [])
    {
        $return['code'] = (int)$code;
        $return['msg'] = $message == '' && $code != null ? Error::message($code) : $message;
        $return['content'] = empty($data) ? $data : margeArray($data);
        // 发送头部信息
        foreach ($header as $name => $val) {
            if (is_null($val)) {
                header($name);
            } else {
                header($name.':'.$val);
            }
        }
        //Access-Control-Allow-Origin
//        if ($code != 200) {
//            header('Access-Control-Allow-Origin:*');
//        }
        $response = Single::getinstance();
        $response->create($return, 'json', $code == 200 ? 200 : 400)->send();
        trace($return);
        exit();
    }


    /**
     * 方法描述 : 下划线转驼峰
     *
     * @param int    $code : 结果状态码
     * @param array  $data : 结果数据
     * @param string $message : 结果状态信息
     * @param array  $header : 请求头
     * @return void
     * @author   zhd
     * @date     2019-07-11 11:14:30
     */
    public static function returnMsgToCamelCase($code = 200, $data = [], $message = '', $header = [])
    {
        $return['code'] = (int)$code;
        $return['msg'] = $message == '' && $code != null ? Error::message($code) : $message;
        $return['content'] = empty($data) ? $data : margeArrayToCamelCase($data);
        // 发送头部信息
        foreach ($header as $name => $val) {
            if (is_null($val)) {
                header($name);
            } else {
                header($name.':'.$val);
            }
        }
        //Access-Control-Allow-Origin
//        if ($code != 200) {
//            header('Access-Control-Allow-Origin:*');
//        }
        $response = Single::getinstance();
        $response->create($return, 'json', $code == 200 ? 200 : 400)->send();
        trace($return);
        exit();
    }

    /**
     * 方法描述 : json校验信息
     *
     * @param $request : 请求参数校验
     * @return mixed
     * @author   rule
     * @datetime 2019/8/13 20:02
     *
     */
    public static function checkJson($request)
    {

        if ($request->contentType() !== 'application/json') {

            self::returnMsg(406, [], ' The Content-Type is not application/json');
        }
    }


    /**
     * 方法描述
     *
     * @param $check
     * @param $message
     * @author   rule
     * @datetime 2019/8/13 17:57
     *
     */
    public static function returnInfo($check, $message)
    {
        if ($check >= 1) {

            self::returnMsg(200, [], $message);
        } else {

            self::returnMsg(111);
        }
    }

}

