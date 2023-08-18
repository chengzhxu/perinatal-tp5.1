<?php

namespace app\consumer\controller\v1;

use app\common\logic\redis\RedisManager;
use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\common\service\WechatService;
use app\consumer\service\PartnerService;
use app\consumer\service\UserService;
use app\utils\Constant;
use app\utils\Send;
use think\Controller;
use think\facade\Cache;
use think\facade\Log;
use think\Request;
use think\facade\Cookie;
use app\utils\YlySignService;

class WechatController extends Controller
{
    use Send;

    public $userInfo = [];
    public $weixin_config;
    public $mp_config;

    /*
     * 初始化操作
     */
    public function __construct()
    {
        $this->weixin_config = model('Weixin')->queryCommon('t_wx_config',
            ['wechat_code' => "perinatal_consumer", 'is_delete' => 0], '*');
    }

    public function wechatAuth(Request $request)
    {
        $defaultUrl = config('app.location.web_host') . "/consumer.html#/home";
        $targeturl  = $request->get("targeturl", urlencode($defaultUrl));

        $callbackUrl = config('app.location.api_host') . "/v1/consumer/wechat/callback";
        $callbackUrl .= "?targeturl=" . base64_encode($targeturl);

        $url = (new WechatService())->getAuthUrl($callbackUrl);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";url:" . $url, 'log');
        trace("wechatAuth: " . $url);

        return $this->redirect($url);
    }

    public function wechatAuthCallback(Request $request)
    {
        $params = $request->param();
        $user   = (new WechatService())->getAuthUserInfo($params['code']);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";paramCode:" . $params['code'] . ";return:" . json_encode($user), 'log');
        $params['targeturl'] = base64_decode($params['targeturl']);
        trace("targeturl: " . $params['targeturl']);

        if ($user['code'] == 200) {
            $wxUser      = $user['data'];
            $parService  = new PartnerService();
            $userService = new UserService();
            $consumerId  = $userService->createUser($wxUser);

            $model   = new Weixin();
            $mpToken = $request->param('type');
            if ( !$mpToken) $mpToken = 'perinatal_consumer_manage';
            $mpConWhere = [
                'mp_token'  => $mpToken,
                'is_delete' => 0
            ];
            $mpConfig   = $model->queryCommon('t_wx_mp_config', $mpConWhere, '*');
            $mpUser     = [];
            if ($mpConfig) {
                $mpUserWhere = [
                    'consumer_id' => $consumerId,
                    'mp_id'       => $mpConfig['id'],
                    'is_delete'   => 0
                ];
                $mpUser      = $model->queryCommon('t_wx_mp_user_info', $mpUserWhere, '*');
            }

            $pathQuery = parse_url($params['targeturl']);
            trace($pathQuery);
            if ( !empty($pathQuery['query'])) {
                parse_str($pathQuery['query'], $pathArr);
                !empty($pathArr['relOutpatientId']) && $userService->saveAttention($consumerId, $pathArr['relOutpatientId']);
            }

            if ( !empty($pathQuery['fragment']) && strpos($pathQuery['fragment'], '?')) {
                $query = explode('?', $pathQuery['fragment'])[1];
                parse_str($query, $pathArr);
                !empty($pathArr['relOutpatientId']) && $userService->saveAttention($consumerId, $pathArr['relOutpatientId']);
            }

            $liveTimes  = 30 * 24 * 60 * 60;
            Cookie::set('token', $parService->createUserToken($wxUser['openid'], 1, $liveTimes), 86000);
            Cookie::set('consumerUnionid', $wxUser['unionid'], 86000);
            if ($mpUser) Cookie::set('mpOpenid', $mpUser['openid'], 86000);
        }

        return $this->redirect($params['targeturl']);
    }

    /** 获取微信userInfo 信息 */
    public function getWeixinUserInfo(Request $request)
    {
        $relOutpatientId = $request->param("relOutpatientId", '');
        $code            = $request->param('code');

        $weiXin = new Weixin();
        $data   = $this->getOpenidFromMp($code);
        if (isset($data['errcode'])) {
            self::returnMsg(400, [], $data['errmsg']);
        }

        // 从数据库获取用户信息
        $userInfo = $weiXin->queryCommon(
            't_wx_user_info',
            ['openid' => $data['openid'], 'user_type' => 1, 'is_delete' => 0],
            'id, unionid, openid, nickname, head_img_url headimgurl, sex'
        );
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";weiXinUserInfo:", 'log', json_encode($userInfo));

        if (empty($userInfo)) {
            //获取微信用户信息
            $data2 = $this->getUserInfoTwo($data['access_token'], $data['openid']);
            if (empty($data2)) {
                self::returnMsg(4411);
            }
        } else {
            $data2 = [
                'unionid'    => $userInfo['unionid'],
                'openid'     => $userInfo['openid'],
                'nickname'   => $userInfo['nickname'],
                'headimgurl' => $userInfo['headimgurl'],
                'sex'        => $userInfo['sex'],
            ];
        }

        //TODO 看后期是否允许只授权进入
        if ($userInfo == NULL && $data != NULL) {
            $params     = [
                'openid'       => $data2['openid'],
                'unionid'      => $data2['unionid'],
                'sex'          => $data2['sex'],
                'nickname'     => $data2['nickname'],
                'province'     => $data2['province'],
                'city'         => $data2['city'],
                'country'      => $data2['country'],
                'head_img_url' => $data2['headimgurl'],
                'user_type'    => 1,
            ];
            $userId     = $weiXin->insertCommon('t_wx_user_info', $params);
            $consumerId = $weiXin->insertCommon('t_wx_consumer_info', ['user_id' => $userId]);
        }

        if ($userInfo != NULL && $data != NULL) {
            $conId = $weiXin->queryCommon(
                't_wx_consumer_info',
                ['user_id' => $userInfo['id'], 'is_delete' => 0],
                'id'
            );
            if (empty($conId) || $conId['id'] == NULL) {
                $consumerId = $weiXin->insertCommon(
                    't_wx_consumer_info',
                    ['user_id' => $userInfo['id'], 'sex' => $data2['sex']]
                );
            } else {
                $consumerId = $conId['id'];
            }
        }

        $uuid = str_replace('-', '', uuid());
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_CONSUMER_TOKEN, $uuid),
            $data2['openid'],
            86395
        );

        $weiXin->insertCommon(
            't_log_token',
            ['token' => $uuid, 'openid' => $data2['openid'], 'user_type' => 1]
        );

        // 若存在门诊id 则进行授权记录患者与门诊的绑定关系
        if ($relOutpatientId != '') {
            $count = $weiXin->countCommon('t_attention', ['attention_user' => $consumerId, 'user_type' => 2, 'is_delete' => 0, 'attention_source' => $relOutpatientId, 'source_type' => 3]);

            if ($count == 0) {
                $weiXin->insertCommon('t_attention', ['attention_user' => $consumerId, 'user_type' => 2, 'attention_source' => $relOutpatientId, 'source_type' => 3]);
            }

            $weiXin->insertCommon('t_attention_all', ['attention_user' => $consumerId, 'user_type' => 2, 'attention_source' => $relOutpatientId, 'source_type' => 3]);
        }

        self::returnMsg(
            200,
            [
                'token'      => $uuid,
                'unionid'    => isset($data2['unionid']) ? $data2['unionid'] : "",
                'openid'     => $data2['openid'],
                'nickname'   => $data2['nickname'],
                'headImgUrl' => $data2['headimgurl'],
            ]
        );
    }


    /**
     * 获取微信小程序用户信息 【兼容之前（:code）未更新用户】
     */
    public function getWxMpUserInfo(Request $request, $code)
    {
        $params         = $request->param();
        $params['code'] = $code;

        $this->getWechatMpUser($params);
    }


    /**
     * 获取微信小程序用户信息
     */
    private function getWechatMpUser(array $params)
    {
        try {
            $mpToken = !empty($params['type']) ? $params['type'] : 'perinatal_consumer_manage';

            if (empty($params['code'])) self::returnMsg(400, [], 'code 传入失败');

            $code  = $params['code'];
            $model = new Weixin();

            $mpConWhere      = [
                'mp_token'  => $mpToken,
                'is_delete' => 0
            ];
            $this->mp_config = $model->queryCommon('t_wx_mp_config', $mpConWhere, '*');
            if ( !$this->mp_config) self::returnMsg(400, [], '小程序配置异常，请联系管理员');

            $data = $this->GetMpUserInfoByCode($code);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";data:" . json_encode($data), 'log');

            if (isset($data['errcode'])) self::returnMsg(400, [], $data['errmsg']);

            $consumer = $model->findConsumerByUnionid($data['unionid'], 'consumer.id, wx.openid');
            if ( !$consumer) self::returnMsg(400, [], '请先关注公众号');

            //记录 token
            $parService = new PartnerService();
            $liveTimes  = 30 * 24 * 60 * 60;           //有效期30天
            $token      = $parService->createUserToken($consumer['openid'], 1, $liveTimes);

            $mpUserWhere = [
                'consumer_id' => $consumer['id'],
                'mp_id'       => $this->mp_config['id'],
                'is_delete'   => 0
            ];
            $mpUser      = $model->queryCommon('t_wx_mp_user_info', $mpUserWhere, '*');
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";mpUser:" . json_encode($mpUser), 'log');
            if ($mpUser) {
                if ($mpUser['openid'] != $data['openid']) {
                    $model->updateCommon('t_wx_mp_user_info', $mpUserWhere, ['openid' => $data['openid']]);
                }
            } else {
                $mpUserWhere['openid'] = $data['openid'];
                if ( !empty($data['unionid'])) $mpUserWhere['unionid'] = $data['unionid'];
                $mpUserWhere['extension'] = json_encode($data, JSON_UNESCAPED_UNICODE);
                $model->insertCommon('t_wx_mp_user_info', $mpUserWhere);
            }

            Cookie::set('mpOpenid', $data['openid'], 86000);
            $result = ['openid' => $data['openid'], 'unionid' => $data['unionid'], 'token' => $token];
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";return:" . json_encode($result), 'log');

            self::returnMsg(200, $result);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            self::returnMsg($e->getCode(), [], $e->getMessage());
        }
    }

    /**
     * 获取微信小程序用户信息
     */
    public function getWechatMpUserInfo(Request $request)
    {
        $this->getWechatMpUser($request->param());
    }


    /**
     * 获取用户 token
     */
    public function consumerToken(Request $request)
    {
        try {
            $isRefresh      = $request->post('isRefresh');
            $token          = $request->header('token');
            $newToken       = '';
            $expirationTime = '';
            $status         = 1;            //状态 - 1：无效；2：有效期低于三天；3：有效期超过三天

            $log = ['isRefresh' => $isRefresh, 'token' => $token];
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";params:" . json_encode($log), 'log');

            if ($token) {
                $redis    = RedisManager::getRedisConn();
                $redisKey = sprintf(Constant::REDIS_CONSUMER_TOKEN, $token);

                $openid = $redis->get($redisKey);
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";openid:" . $openid, 'log');
                if ($openid) {
                    $userInfo = model('Weixin')->selectConInfo($openid);
                    Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";userInfo:" . json_encode($userInfo), 'log');
                    if ($userInfo) {
                        $ttl            = $redis->ttl($redisKey);              //有效剩余时长（秒）
                        $consumer       = $userInfo[0];
                        $diffTimes      = 3 * 24 * 60 * 60;                  //有效期小于3天刷新
                        $expirationTime = date('Y-m-d H:i:s', time() + $ttl);
                        if ($ttl < $diffTimes) {
                            $status = 2;
                            if ($isRefresh) {
                                $parService     = new PartnerService();
                                $liveTimes      = $diffTimes * 10;           //有效期30天
                                $newToken       = $parService->createUserToken($consumer['openid'], 1, $liveTimes);
                                $expirationTime = date('Y-m-d H:i:s', time() + $liveTimes);
                            }
                        } else {
                            $status = 3;
                        }
                    }
                }
            }

            $result = [
                'status'         => $status,
                'token'          => $newToken ? $newToken : $token,
                'expirationTime' => $expirationTime
            ];
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";return:" . json_encode($result), 'log');

            self::returnMsg(200, $result);
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";errorInfo:" . $e, 'log');

            self::returnMsg($e->getCode(), [], $e->getMessage());
        }
    }


    // 网页授权登录获取 OpendId
    public function GetOpenid()
    {
        //通过code获得openid
        if ( !isset($_GET['code'])) {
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
            if (isset($data2['unionid'])) {
                $data['unionid'] = $data2['unionid'];
            }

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
     * 通过小程序授权 code 获取用户信息
     */
    public function GetMpUserInfoByCode($code)
    {
        if ( !$code || !$this->mp_config) return [];

        $paramStr = "appid={$this->mp_config['appid']}&secret={$this->mp_config['appsecret']}&js_code={$code}&grant_type=authorization_code";
        $url      = "https://api.weixin.qq.com/sns/jscode2session?" . $paramStr;

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";url:" . $url, 'log');

        $ch = curl_init();//初始化curl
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
