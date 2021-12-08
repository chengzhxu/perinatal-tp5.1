<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  sign.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/12/6 19:20
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace app\utils;

final class YlySignService
{
    private $encryptKey = '';
    private $signKey = '';

    /**
     * ylySignService constructor
     * $config= ['encryptKey'=>'1564BB30561FCCDB7A6A193B5FE49BB8','signKey'=>'74794556921C9B89A642BFE8DEDF9219']
     *
     * @param array $config
     */
    public function __construct(array $config = [])
    {
        $this->encryptKey = !empty($config['encryptKey']) ? $config['encryptKey'] : '';
        $this->signKey    = !empty($config['signKey']) ? $config['signKey'] : '';
    }

    /**
     * 加密
     * @param $str
     * @param $method
     * @param $key
     * @return string
     */
    function encrypt($str, $key = '', $method = 'AES-128-ECB')
    {
        $encryptKey = $key ? $key : $this->encryptKey;

        return openssl_encrypt($str, $method, $encryptKey);
    }

    function decrypt($str, $key = '', $method = 'AES-128-ECB')
    {
        $encryptKey = $key ? $key : $this->encryptKey;

        return openssl_decrypt($str, $method, $encryptKey);
    }

    /**
     * 生成签名
     *
     * @param $params
     * @return array|string
     */
    public function getSign($params)
    {
        $params = array_filter($params, function ($item) {
            return (is_null($item) || $item === '') ? FALSE : TRUE;
        });

        if (isset($params['sign'])) {
            unset($params['sign']);
        }

        ksort($params);
        $stringA = '';
        $glue    = '';

        foreach ($params as $k => $v) {
            $stringA .= $glue . $k . '=' . $v;
            $glue    = '&';
        }

        $sign = strtoupper(md5($stringA . '&signKey=' . $this->signKey));

        return $sign;
    }

    /**
     * 校验签名
     * @param $params
     * @return array
     */
    public function checkSign($params)
    {
        $params = array_filter($params, function ($item) {
            return (is_null($item) || $item === '') ? FALSE : TRUE;
        });

        $sign = $params['sign'];

        if (isset($params['sign'])) {
            unset($params['sign']);
        }

        ksort($params);
        $stringA = '';
        $glue    = '';

        foreach ($params as $k => $v) {
            $stringA .= $glue . $k . '=' . $v;
            $glue    = '&';
        }

        $stringSign = strtoupper(md5($stringA . '&signKey=' . $this->signKey));

        if ($stringSign !== $sign) {
            return FALSE;
        }

        return TRUE;
    }

}