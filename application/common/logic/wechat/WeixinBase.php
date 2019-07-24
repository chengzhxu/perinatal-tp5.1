<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/7 19:31
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 * @desc        微信基类，静默授权以获取用户openID
 */

namespace app\common\logic\wechat;

use think\Config;
use think\Controller;

class WeixinBase extends Controller
{
    private $token = '';    // 统一授权模块分配的101TOKEN
    protected $userInfo = []; // 用户信息

    /**
     * 构造函数
     */
    public function __construct($token = '')
    {
        // 获取openid并存SESSION
        if ( !session('?openid')) {
            // 获取统一授权中心分配的101TOKEN
            if ($token == '') {
                $this->token = Config::get('yly_wxoauth.default_token');
            } else {
                $this->token = $token;
            }
            $openID   = $this->getOpenid($this->token); // 从微信获取用户openid
            session('openid', $openID);

        } else {
            $openID = session('openid');
        }

        // 从数据库获取用户信息
        $userInfo = model('WechatUtil')->queryCommon('t_wx_sr_info', ['openid' => $openID], '*');
        $this->userInfo = $userInfo;

        parent::__construct();
    }

    /*
     * 根据用户状态跳转的统一判断函数
     * */
    public function redirectCenter()
    {
        switch ($this->userInfo['register_status']) {
            case 0: // 未注册 -- 去开卡注册
                // 查询当前可用的微信会员卡ID
                $memCardInfo = model('Weixin')->queryCommon('t_wx_memcard_info', [
                    'wechat_type' => 1,
                    'is_use'      => 1
                ], 'card_id');
                $cardId      = ($memCardInfo && $memCardInfo['card_id'] != NULL) ? $memCardInfo['card_id'] : '';
                $url = '/index.html#/register?cardID=' . $cardId . '&channelFlag=' . Config::get('yly_memcard.sr_reg_channel') . '&openid=' . $this->userInfo['openid'];
                break;
            case 1: // 已注册待审核
                $url = '/index.html#/registerSucc?openid=' . $this->userInfo['openid'];
                break;
            case 3: // 审核拒绝
                $url = '';
                break;
            default: // 其他
                $url = '';
                break;
        }
        if ($url != '') {
            $this->redirect($url);
        }
    }

    /**
     * 静默授权获取用户openid
     * @return array
     */
    public function getOpenid($token)
    {
        //通过code获得openid
        if ( !isset($_GET['code'])) { // 无code码--用户未授权
            $backurl = urlencode($this->get_url());
            $url     = $this->getCodeFromOauthCenter($token, $backurl);
            header("Location: " . $url);
            exit;
        } else { //由特定url获取到code后这里跳转回来
            $code   = $_GET['code'];
            $openid = $this->getOpenidFromOauthCenter($token, $code);

            return $openid;
        }

    }

    /**
     * 访问统一授权中心 -- 获取code链接
     * @return [string]
     */
    protected function getCodeFromOauthCenter($token, $backurl)
    {
        $queryParams = [
            'token'     => $token,
            'timestamp' => time(),
            'sign'      => randomkeys(8), // 特定101TOKEN无需验签，sign传任意值
            'backurl'   => $backurl,
            'gettype'   => 'BASE'
        ];
        $url         = Config::get('yly_wxoauth.url_prefix') . Config::get('yly_wxoauth.url_authcode') . '?' . http_build_query($queryParams);

        return $url;
    }

    /**
     * 访问统一授权中心 -- 获取openid
     * @return [string]
     */
    protected function getOpenidFromOauthCenter($token, $code)
    {
        $queryParams = [
            'token'     => $token,
            'timestamp' => time(),
            'noncestr'  => randomkeys(8),
            'sign'      => randomkeys(8),
            'params'    => [
                'code'    => $code,
                'gettype' => 'BASE',
            ]
        ];
        $url         = Config::get('yly_wxoauth.url_prefix') . Config::get('yly_wxoauth.url_userinfo');
        // 请求统一授权中心
        $res = curlPost($url, $queryParams, '', 'json');
        http_log($res, __METHOD__, __LINE__);
        if (isset($res['error'])) { // curl错误
            return FALSE;
        }
        $res = json_decode($res);
        if ($res->error_code != 0) {
            return FALSE;
        }

        return $res->data->openid;
    }

    /**
     * 获取当前的url 地址
     * @return [string]
     */
    private function get_url()
    {
        $sys_protocal = isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '443' ? 'https://' : 'http://';
        $php_self     = $_SERVER['PHP_SELF'] ? $_SERVER['PHP_SELF'] : $_SERVER['SCRIPT_NAME'];
        $path_info    = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '';
        $relate_url   = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : $php_self . (isset($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : $path_info);

        return $sys_protocal . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . $relate_url;
    }
}