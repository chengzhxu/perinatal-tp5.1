<?php

namespace app\doctor\controller\v1;

use app\common\logic\redis\RedisManager;
use app\common\logic\wechat\WechatUtilNew;
use app\utils\Constant;
use app\utils\Send;
use think\Controller;
use think\facade\Cache;
use think\facade\Log;
use think\Request;
use think\Session;

class WechatController extends Controller
{

    use Send;

    public $weixin_config;
    public $userInfo = [];

    /*
     * 初始化操作
     */
    public function __construct()
    {
        $this->weixin_config =
            model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => "perinatal", 'is_delete' => 0], '*');
    }
    /*public function _initialize() {
        $wxuser = null;
        if (!session("?openid")){
            $this->weixin_config = model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => "perinatal"], '*');
            $wxuser = $this->GetOpenid();
            session("openid",$wxuser['openid']);
            $openid = $wxuser['openid'];
        } else {
            $openid = session("openid");
        }
        // 从数据库获取用户信息
        $userInfo = model('Weixin')->queryCommon('t_wx_doctor_info', ['openid' => $openid], '*');

        //TODO 看后期是否允许只授权进入
        if ($userInfo == null && $wxuser != null){
            $params = [
                'wechat_id'        => '101doctor',
                'openid'           => $wxuser['openid'],
                'unionid'          => isset($wxuser['unionid']) ? $wxuser['unionid'] : "",
                'sex'              => $wxuser['sex'],
                'nickname'         => $wxuser['nickname'],
                'province'         => $wxuser['province'],
                'city'             => $wxuser['city'],
                'country'          => $wxuser['country'],
                'head_img_url'     => $wxuser['headimgurl'],
                'subscribe_status' => $wxuser['subscribe'],
                'subscribe_time'   => $wxuser['subscribe_time'] != null ? date('Y-m-d H:i:s', $wxuser['subscribe_time']) : null,
                'subscribe_scene'  => $wxuser['subscribe_scene'],
                'qr_scene'         => $wxuser['qr_scene'],
                'qr_scene_str'     => $wxuser['qr_scene_str'],
                'remark'           => $wxuser['remark'],
                'groupid'          => $wxuser['groupid'],
                'tagid_list'       => $wxuser['tagid_list'],

            ];
            model('Weixin')->insertCommon('t_wx_doctor_info',$params);
        }

        $this->userInfo = $userInfo;
    }*/
    /** 获取微信code */
    public function getWeixinCode()
    {
        if ( !isset($_GET['code'])) {
            $baseUrl = urlencode($this->get_url());
            $url     = $this->__CreateOauthUrlForCode($baseUrl); // 获取 code地址
            Header("Location: $url"); // 跳转到微信授权页面 需要用户确认登录的页面
            exit();
        } else {
            $code = $_GET['code'];
            self::returnMsg(200, ['code' => $code]);
        }
    }

    /** 获取微信userInfo 信息 */
    /*public function getWeixinUserInfo($code)
    {

        $data = $this->getOpenidFromMp($code);//获取网页授权access_token和用户openid
        if (isset($data['errcode'])) {

            self::returnMsg(400, [], $data['errmsg']);
        }
        $data2 = $this->GetUserInfo($data['access_token'], $data['openid']);//获取微信用户信息
        $data['nickname'] = empty($data2['nickname']) ? '微信用户' : trim($data2['nickname']);
        $data['sex'] = $data2['sex'];
        $data['headImgUrl'] = $data2['headimgurl'];
        $data['subscribeStatus'] = $data2['subscribe'];
        $data['province'] = $data2['province'];
        $data['city'] = $data2['city'];
        $data['country'] = $data2['country'];
        $data['subscribe_time'] = $data2['subscribe_time'];
        $data['subscribe_scene'] = $data2['subscribe_scene'];
        $data['qr_scene'] = $data2['qr_scene'];
        $data['qr_scene_str'] = $data2['qr_scene_str'];
        $data['remark'] = $data2['remark'];
        $data['groupid'] = $data2['groupid'];
        $data['tagid_list'] = $data2['tagid_list'];
        if (isset($data2['unionid'])) {
            $data['unionid'] = $data2['unionid'];
        }

        // 从数据库获取用户信息
        $userInfo = model('Weixin')->queryCommon('t_wx_user_info', ['openid' => $data['openid']], 'id');

        //TODO 看后期是否允许只授权进入
        if ($userInfo == null && $data != null) {
            $params = [
                'openid'           => $data['openid'],
                'unionid'          => isset($data['unionid']) ? $data['unionid'] : "",
                'sex'              => $data['sex'],
                'nickname'         => $data['nickname'],
                'province'         => $data['province'],
                'city'             => $data['city'],
                'country'          => $data['country'],
                'head_img_url'     => $data['headImgUrl'],
                'subscribe_status' => $data['subscribeStatus'],
                'subscribe_time'   => $data['subscribe_time'] != null ? date('Y-m-d H:i:s', $data['subscribe_time'])
                    : null,
                'subscribe_scene'  => $data['subscribe_scene'],
                'qr_scene'         => $data['qr_scene'],
                'qr_scene_str'     => $data['qr_scene_str'],
                'remark'           => $data['remark'],
                'groupid'          => $data['groupid'],
                'tagid_list'       => $data['tagid_list'],
                'user_type'        => 0,

            ];
            $userId = model('Weixin')->insertCommon('t_wx_user_info', $params);
            model('Weixin')->insertCommon('t_wx_doctor_info', ['user_id' => $userId]);
        }
        //$redis = RedisManager::getRedisConn();
        //$redis->set($uuid, $data['openid'], 86395);
        $uuid = str_replace('-', '', uuid());
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_DOCTOR_TOKEN, $uuid),
            $data['openid'],
            86395
        );
        model('Weixin')->insertCommon('t_log_token', ['token' => $uuid, 'openid' => $data['openid'], 'user_type' => 0]);
        self::returnMsg(
            200,
            [
                'token'      => $uuid,
                'unionid'    => $data['unionid'],
                'openid'     => $data['openid'],
                'nickname'   => $data['nickname'],
                'headImgUrl' => $data['headImgUrl'],
            ]
        );
    }*/

    /** 获取微信userInfo 信息 */
    public function getWeixinUserInfo(Request $request)
    {
        try {
            $code = $request->param('code');
            $data = $this->getOpenidFromMp($code);//获取网页授权access_token和用户openid
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";openData:" . json_encode($data), 'log');
            if (isset($data['errcode'])) {
                self::returnMsg(400, [], $data['errmsg']);
            }
            $data2 = $this->getUserInfoTwo($data['access_token'], $data['openid']);//获取微信用户信息
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";userInfo:" . json_encode($data2), 'log');
            if (empty($data2)) {
                self::returnMsg(4411);
            }
            // 从数据库获取用户信息
            $userInfo =
                model('Weixin')->queryCommon(
                    't_wx_user_info',
                    ['openid' => $data['openid'], 'user_type' => 0, 'is_delete' => 0],
                    'id'
                );
            //TODO 看后期是否允许只授权进入
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";wxUserInfo:" . json_encode($userInfo), 'log');
            if ($userInfo == NULL && $data != NULL) {
                $params = [
                    'openid'       => $data2['openid'],
                    'unionid'      => $data2['unionid'],
                    'sex'          => $data2['sex'],
                    'nickname'     => $data2['nickname'],
                    'province'     => $data2['province'],
                    'city'         => $data2['city'],
                    'country'      => $data2['country'],
                    'head_img_url' => $data2['headimgurl'],
                    'user_type'    => 0,
                ];
                $userId = model('Weixin')->insertCommon('t_wx_user_info', $params);
                model('Weixin')->insertCommon('t_wx_doctor_info', ['user_id' => $userId]);
            }
            if ($userInfo != NULL && $data != NULL) {
                $docId = model('Weixin')->queryCommon(
                    't_wx_doctor_info',
                    ['user_id' => $userInfo['id'], 'is_delete' => 0],
                    'id'
                );
                if (empty($docId) || $docId['id'] == NULL) {
                    model('Weixin')->insertCommon('t_wx_doctor_info', ['user_id' => $userInfo['id']]);
                }
            }
            $uuid = str_replace('-', '', uuid());
            Cache::store('redis')->set(
                sprintf(Constant::REDIS_DOCTOR_TOKEN, $uuid),
                $data2['openid'],
                86395
            );
            // 插入token分配表中
            model('Weixin')->insertCommon(
                't_log_token',
                ['token' => $uuid, 'openid' => $data2['openid'], 'user_type' => 0]
            );

            $result = [
                'token'      => $uuid,
                'unionid'    => isset($data2['unionid']) ? $data2['unionid'] : "",
                'openid'     => $data2['openid'],
                'nickname'   => $data2['nickname'],
                'headImgUrl' => $data2['headimgurl'],
            ];
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";return:" . json_encode($result), 'log');

            // 返回相关信息
            self::returnMsg(200, $result);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['errMessage:' => $e->getMessage()]);
        }
    }

    // 网页授权登录获取 OpendId
    public function GetOpenid()
    {
        //通过code获得openid
        if ( !isset($_GET['code'])) {
            //触发微信返回code码
            //$baseUrl = urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'].'?'.$_SERVER['QUERY_STRING']);
            $baseUrl = urlencode($this->get_url());
            $url     = $this->__CreateOauthUrlForCode($baseUrl); // 获取 code地址
            Header("Location: $url"); // 跳转到微信授权页面 需要用户确认登录的页面
            exit();
        } else {
            //上面获取到code后这里跳转回来
            $code = $_GET['code'];
            $data = $this->getOpenidFromMp($code);//获取网页授权access_token和用户openid

            $data2                   = $this->GetUserInfo($data['access_token'], $data['openid']);//获取微信用户信息
            $data['nickname']        = empty($data2['nickname']) ? '微信用户' : trim($data2['nickname']);
            $data['sex']             = $data2['sex'];
            $data['headImgUrl']      = $data2['headimgurl'];
            $data['subscribeStatus'] = $data2['subscribe'];
            $data['province']        = $data2['province'];
            $data['city']            = $data2['city'];
            $data['country']         = $data2['country'];
            $data['wechatId']        = "101doctor";
            //$_SESSION['openid'] = $data['openid'];
            if (isset($data2['unionid'])) {
                $data['unionid'] = $data2['unionid'];
            }

            //$_SESSION['data'] =$data;
            return $data;
        }
    }

    /**
     * 获取当前的url 地址
     *
     * @return type
     */
    private function get_url()
    {
        $sys_protocal = isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '443' ? 'https://' : 'http://';
        $php_self     = $_SERVER['PHP_SELF'] ? $_SERVER['PHP_SELF'] : $_SERVER['SCRIPT_NAME'];
        $path_info    = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '';
        $relate_url   = isset($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : $php_self . (isset($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING']
                : $path_info);

        return $sys_protocal . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . $relate_url;
    }

    /**
     *
     * 通过code从工作平台获取openid机器access_token
     *
     * @param string $code 微信跳转回来带上的code
     *
     * @return openid
     */
    public function GetOpenidFromMp($code)
    {
        //通过code获取网页授权access_token 和 openid 。网页授权access_token是一次性的，而基础支持的access_token的是有时间限制的：7200s。
        //1、微信网页授权是通过OAuth2.0机制实现的，在用户授权给公众号后，公众号可以获取到一个网页授权特有的接口调用凭证（网页授权access_token），通过网页授权access_token可以进行授权后接口调用，如获取用户基本信息；
        //2、其他微信接口，需要通过基础支持中的“获取access_token”接口来获取到的普通access_token调用。
        $url = $this->__CreateOauthUrlForOpenid($code);
        $ch  = curl_init();//初始化curl
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);//设置超时
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        $res  = curl_exec($ch);//运行curl，结果以jason形式返回
        $data = json_decode($res, TRUE);
        curl_close($ch);

        return $data;
    }


    /**
     *
     * 通过access_token openid 从工作平台获取UserInfo
     *
     * @return openid
     */
    public function GetUserInfo($access_token, $openid)
    {
        // 获取用户 信息
        $url = $this->__CreateOauthUrlForUserinfo($access_token, $openid);
        $ch  = curl_init();//初始化curl
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);//设置超时
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        $res  = curl_exec($ch);//运行curl，结果以jason形式返回
        $data = json_decode($res, TRUE);
        curl_close($ch);
        //获取用户是否关注了微信公众号， 再来判断是否提示用户 关注
        //if(!isset($data['unionid'])){
        $wechat = new WechatUtilNew($this->weixin_config);
        $fan    = $wechat->getFanInfo($openid);//获取基础支持的access_token
        if ($fan !== FALSE) {
            $data['subscribe']       = $fan['subscribe'];
            $data['subscribe_time']  = $fan['subscribe_time'];
            $data['subscribe_scene'] = $fan['subscribe_scene'];
            $data['qr_scene']        = $fan['qr_scene'];
            $data['qr_scene_str']    = $fan['qr_scene_str'];
            $data['remark']          = $fan['remark'];
            $data['groupid']         = $fan['groupid'];
            $data['tagid_list']      = $fan['tagid_list'];
        }

        //}
        return $data;
    }

    /**
     *
     * 通过access_token openid 从工作平台获取UserInfo
     *
     * @return openid
     */
    public function getUserInfoTwo($access_token, $openid)
    {
        // 获取用户 信息
        $url = $this->__CreateOauthUrlForUserinfo($access_token, $openid);
        $ch  = curl_init();//初始化curl
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);//设置超时
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        $res  = curl_exec($ch);//运行curl，结果以jason形式返回
        $data = json_decode($res, TRUE);
        curl_close($ch);

        //获取用户是否关注了微信公众号， 再来判断是否提示用户 关注

        return $data;
    }

    /**
     *
     * 构造获取code的url连接
     *
     * @param string $redirectUrl 微信服务器回跳的url，需要url编码
     *
     * @return 返回构造好的url
     */
    private function __CreateOauthUrlForCode($redirectUrl)
    {
        $urlObj["appid"]         = $this->weixin_config['appid'];
        $urlObj["redirect_uri"]  = "$redirectUrl";
        $urlObj["response_type"] = "code";
        //        $urlObj["scope"] = "snsapi_base";
        $urlObj["scope"] = "snsapi_userinfo";
        $urlObj["state"] = "STATE" . "#wechat_redirect";
        $bizString       = $this->ToUrlParams($urlObj);

        return "https://open.weixin.qq.com/connect/oauth2/authorize?" . $bizString;
    }

    /**
     *
     * 构造获取open和access_toke的url地址
     *
     * @param string $code，微信跳转带回的code
     *
     * @return 请求的url
     */
    private function __CreateOauthUrlForOpenid($code)
    {
        $urlObj["appid"]      = $this->weixin_config['appid'];
        $urlObj["secret"]     = $this->weixin_config['appsecret'];
        $urlObj["code"]       = $code;
        $urlObj["grant_type"] = "authorization_code";
        $bizString            = $this->ToUrlParams($urlObj);

        return "https://api.weixin.qq.com/sns/oauth2/access_token?" . $bizString;
    }

    /**
     *
     * 构造获取拉取用户信息(需scope为 snsapi_userinfo)的url地址
     *
     * @return 请求的url
     */
    private function __CreateOauthUrlForUserinfo($access_token, $openid)
    {
        $urlObj["access_token"] = $access_token;
        $urlObj["openid"]       = $openid;
        $urlObj["lang"]         = 'zh_CN';
        $bizString              = $this->ToUrlParams($urlObj);

        return "https://api.weixin.qq.com/sns/userinfo?" . $bizString;
    }

    /**
     *
     * 拼接签名字符串
     *
     * @param array $urlObj
     *
     * @return 返回已经拼接好的字符串
     */
    private function ToUrlParams($urlObj)
    {
        $buff = "";
        foreach ($urlObj as $k => $v) {
            if ($k != "sign") {
                $buff .= $k . "=" . $v . "&";
            }
        }

        $buff = trim($buff, "&");

        return $buff;
    }

    public function ajaxReturn($data)
    {
        exit(json_encode($data));
    }

    /**
     * http-post请求
     * Author Kevin
     *
     * @param string $url 请求的url
     * @param array|string $fields 请求参数
     * @return bool|mixed|string
     */
    public function httpPost($url, $data)
    {
        $ch  = curl_init();
        $arr = [
            // 要获取的 URL 地址
            CURLOPT_URL            => $url,
            CURLOPT_TIMEOUT        => 30,
            // 将curl_exec获取的信息，以字符串返回
            CURLOPT_RETURNTRANSFER => TRUE,
            // 禁止 CURL 验证对等证书
            CURLOPT_SSL_VERIFYPEER => FALSE,
            // 不检查服务器 SSL证书中是否存在一个仅用名
            CURLOPT_SSL_VERIFYHOST => FALSE,
            CURLOPT_POST           => 1,
            CURLOPT_POSTFIELDS     => $data,
        ];
        curl_setopt_array($ch, $arr);

        $res = curl_exec($ch);
        curl_close($ch);

        return $res;
    }
}
