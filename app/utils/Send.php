<?php
namespace app\utils;

trait Send
{

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-11 11:14:30
     * @param    * @param int $code
     * @param string $message
     * @param array  $data
     * @param array  $header
     * @name         time
     * @param int    $code
     * @param string $message
     * @param array  $data
     * @param array  $header
     * @return \think\response\Json
     */
	public static function returnMsg($code = 200,$data = [],$message = '',$header = [])
	{	
		http_response_code($code);    //设置返回头部
        $return['code'] = (int)$code;
        $return['message'] = $message == '' && $code != null ? Error::message($code) :  $message;
        $return['content'] = empty($data) ? $data : margeArray($data);
        // 发送头部信息
        foreach ($header as $name => $val) {
            if (is_null($val)) {
                header($name);
            } else {
                header($name . ':' . $val);
            }
        }
        return json($return,JSON_UNESCAPED_UNICODE);
	}

    /**
     * 方法描述 请求不通过 中断请求
     *
     * @author   zhd
     * @date     2019-07-11 11:14:30
     * @param    * @param $code
     * @name  time
     * @param $code
     */
    public static function errorDie($code,$message = '',$data = []){
        $error = [
            'code' => $code,
            'message' => $message == null ? Error::message($code) : $message,
            'data' => empty($data) ? [] : ['info'=>$data]
        ];

        header("Content-type: application/json; charset=utf-8");
        die(json_encode($error, 320));
    }

}

