<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  WechatService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2022/2/15 13:57
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace app\common\service;

use think\facade\Env;

class WechatService
{
    private $appId;
    private $appSecret;

    public function __construct(array $config = [])
    {
        $this->appId     = !empty($config['appId']) ? $config['appId'] : Env::get('CONSUMER_APPID');
        $this->appSecret = !empty($config['appSecret']) ? $config['appSecret'] : Env::get('CONSUMER_APPSECRET');
    }

    /**
     * 获取网页授权连接
     * @param $callbackUrl
     * @param string $state
     * @param string $scope
     * @return string
     */
    public function getAuthUrl($callbackUrl, $state = '', $scope = 'snsapi_userinfo')
    {
        $param                  = [];
        $param['appid']         = $this->appId;
        $param['redirect_uri']  = $callbackUrl;
        $param['scope']         = $scope;
        $param['response_type'] = 'code';
        $param['state']         = $state ? $state : time();

        $url = 'https://open.weixin.qq.com/connect/oauth2/authorize?' . http_build_query($param);
        $url .= '#wechat_redirect';

        return $url;
    }

    /**
     * 授权回调后通过code获取微信用户信息
     * @param $code
     * @return array
     */
    public function getAuthUserInfo($code)
    {
        $param = [
            'appid'      => $this->appId,
            'secret'     => $this->appSecret,
            'code'       => $code,
            'grant_type' => 'authorization_code'
        ];

        $url = 'https://api.weixin.qq.com/sns/oauth2/access_token?' . http_build_query($param);

        $token = json_decode(curlGet($url));

        if (isset($token->errcode) && boolval($token->errcode)) {
            return ['code' => $token->errcode, 'data' => [], 'msg' => '获取authToken失败'];
        }

        $userParam = [
            'access_token' => $token->access_token,
            'openid'       => $token->openid,
            'lang'         => 'zh_CN'
        ];

        $url  = 'https://api.weixin.qq.com/sns/userinfo?' . http_build_query($userParam);
        $user = json_decode(curlGet($url), TRUE);

        if (isset($user['errcode']) && boolval($user['errcode'])) {
            return ['code' => $user['errcode'], 'data' => [], 'msg' => '用户信息获取失败请重试'];
        }

        return ['code' => 200, 'data' => $user, 'msg' => 'success'];
    }

}

