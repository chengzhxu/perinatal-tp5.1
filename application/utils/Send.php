<?php
namespace app\utils;
use Single;
use think\Response;
trait Send
{

    static public $Response;
    static public function getinstance()
    {
        if ( !self::$Response) self::$Response = new Response;

        return self::$Response;
    }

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
        $return['code'] = (int)$code;
        $return['msg'] = $message == '' && $code != null ? Error::message($code) :  $message;
        $return['content'] = empty($data) ? $data : margeArray($data);
        // 发送头部信息
        foreach ($header as $name => $val) {
            if (is_null($val)) {
                header($name);
            } else {
                header($name . ':' . $val);
            }
        }

        $response = Single::getinstance();
        $response->create($return, 'json', $code == 200 ? 200 : 400)->send();
        exit();
	}

}

