<?php

/**
 * tpshop
 * ============================================================================
 * 版权所有 2017-2027 深圳搜豹网络科技有限公司，并保留所有权利。
 * 网站地址: http://www.tp-shop.cn
 * ----------------------------------------------------------------------------
 * 这不是一个自由软件！您只能在不用于商业目的的前提下对程序代码进行修改和使用 .
 * 不允许对程序代码以任何形式任何目的的再发布。
 * 如果商业用途务必到官方购买正版授权, 以免引起不必要的法律纠纷.
 * ============================================================================
 * author: lhb
 * Date: 2017-5-8
 */

namespace app\common\logic\wechat;

use app\common\model\Weixin;
use app\utils\Constant;
use think\Db;
use think\Facade\Cache;
use app\common\logic\redis\RedisManager;
use app\utils\WxUrlConstant;
use think\facade\Env;
use think\facade\Log;

/**
 * 说明：此类只进行微信公众号的接口封装，不实现业务逻辑！
 * 接口统一错误返回false，错误信息由getError()获取
 * 业务逻辑请前往 WechatLogic
 */
class WechatUtilNew extends WxCommon
{
    private $config = [];    //微信公众号配置
    private $tagsMap = NULL; //粉丝标签映射
    private $events = [];

    //事件类型
    const EVENT_ALL = 0; //有事件就处理
    const EVENT_TEXT = 1; //文本输入事件
    const EVENT_SUBSCRIBE = 2; //关注事件
    const EVENT_UNSUBSCRIBE = 3; //取消关注事件
    const EVENT_SCAN = 4; //已关注的扫描二维码事件
    const EVENT_LOCATION = 5; //上报二维码时间
    const EVENT_CLICK = 6; //点击菜单事件
    const EVENT_VIEW = 7; //点击菜单跳转链接事件


    public function __construct($config = NULL)
    {
        if ($config === NULL) {
            $config =
                Weixin::getInstance()->queryCommon('t_wx_config', ['wechat_code' => 'perinatal', 'is_delete' => 0], '*');
        }
        $this->config = $config;

    }

    /**
     * 获取access_token
     *
     * @return string
     */
    public function getAccessToken()
    {
        $wechat = $this->config;
        if (empty($wechat)) {
            $this->setError("公众号不存在！");

            return FALSE;
        }

        // 连接Redis
        $redis   = RedisManager::getRedisConn();
        $resData = $redis->get(
            $wechat['wechat_code'] == 'perinatal'
                ? config("app.yly_wxoauth.doctor_wechat_code")
                : config("app.yly_wxoauth.consumer_wechat_code")
        );
        if ($resData) {
            if ( !$this->validateAccessToken($resData)) { // 验证token是否有效
                return $this->getAccessTokenTwice(); // 在有效期却无效，则二次获取token
            }

            return $resData;
        }

        $access_token = $this->queryAccessToken($wechat); // 获取基础access_token
        $redis->set(
            $wechat['wechat_code'] == 'perinatal'
                ? config("app.yly_wxoauth.doctor_wechat_code")
                : config("app.yly_wxoauth.consumer_wechat_code"),
            $access_token,
            7000
        );

        return $access_token;
    }

    /**
     * 二次获取access_token--在上次token无效时再次调用,获取后立刻更新Redis
     *
     * @return string
     */
    public function getAccessTokenTwice()
    {
        $wechat = $this->config;
        if (empty($wechat)) {
            $this->setError("公众号不存在！");

            return FALSE;
        }
        $access_token = $this->queryAccessToken($wechat); // 获取基础access_token
        $redis        = RedisManager::getRedisConn();
        $redis->set(
            $wechat['wechat_code'] == 'perinatal'
                ? config("app.yly_wxoauth.doctor_wechat_code")
                : config("app.yly_wxoauth.consumer_wechat_code"),
            $access_token,
            7000
        );

        return $access_token;
    }

    /**
     * 调用微信接口获取基础access_token
     *
     * @return string
     */
    private function queryAccessToken($wechat)
    {
        $appid     = $wechat['appid'];
        $appsecret = $wechat['appsecret'];
        $url       =
            "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid={$appid}&secret={$appsecret}";
        $return    = $this->requestAndCheck($url, 'GET');
        if ( !isset($return['access_token'])) {
            $this->config['web_expires'] = 0;
            //Db::connect('db_conf1')->table('t_wx_config')->isUpdate(true,['id' => $wechat['id']])->save(['web_expires' => 0]);
            //Db::name('config')->name('t_wx_config')->where('id', $wechat['id'])->save(['web_expires' => 0]);
            Weixin::getInstance()->updateCommon('t_wx_config', ['id' => $wechat['id']], ['web_expires' => 0]);

            return FALSE;
        }
        $web_expires = time() + 7000; // 提前200秒过期
        Weixin::getInstance()->updateCommon(
            't_wx_config',
            ['id' => $wechat['id']],
            ['web_access_token' => $return['access_token'], 'web_expires' => $web_expires]
        );

        //Db::connect('config')->table('t_wx_config')->where('id', $wechat['id'])->update(['web_access_token'=>$return['access_token'], 'web_expires'=>$web_expires]);
        $this->config['web_access_token'] = $return['access_token'];
        $this->config['web_expires']      = $web_expires;

        return $return['access_token'];
    }

    /**
     * 验证AccessToken是否有效
     *
     * @return bool
     */
    private function validateAccessToken($access_token)
    {
        $url        = "https://api.weixin.qq.com/cgi-bin/getcallbackip?access_token={$access_token}";
        $returnJson = $this->httpRequest($url, 'GET');
        //Log::record('[ '.date('Y-m-d H:i:s')." ][ LOG:TokenVerify ][ ".__METHOD__." ]".$returnJson,'log');
        $arrJson = json_decode($returnJson, TRUE);
        if (isset($arrJson['errcode']) && $arrJson['errcode'] != '') {
            return FALSE;
        } else {
            return TRUE;
        }
    }

    /**
     * 获取粉丝详细信息
     *
     * @param string $openid
     * @param string $access_token 如果为null，自动获取
     * @return array|bool
     */
    public function getFanInfo($openid, $access_token = NULL)
    {
        if (NULL === $access_token) {
            if ( !$access_token = $this->getAccessToken()) {
                return FALSE;
            }
        }
        $url    = sprintf(WxUrlConstant::GET_FANS_INFO, $access_token, $openid);
        $return = $this->requestAndCheck($url, 'GET');
        if ($return === FALSE) {
            return FALSE;
        }

        $return['sex_name'] = $this->sexName($return['sex']);

        return $return;
    }

    /**
     * sex_id 用户的性别，值为1时是男性，值为2时是女性，值为0时是未知
     */
    public function sexName($sex_id)
    {
        if ($sex_id == 1) {
            return '男';
        } else {
            if ($sex_id == 2) {
                return '女';
            }
        }

        return '未知';
    }

    /**
     * 获取粉丝标签
     *
     * @return mixed
     */
    public function getAllFanTags()
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $url    = "https://api.weixin.qq.com/cgi-bin/tags/get?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'GET');
        if ($return === FALSE) {
            return FALSE;
        }

        //$wxdata数据样例：{"tags":[{"id":1,"name":"每天一罐可乐星人","count":0/*此标签下粉丝数*/}, ...]}
        return $return['tags'];
    }

    /**
     * 获取所有用户标签
     *
     * @return array|bool
     */
    public function getAllFanTagsMap()
    {
        if ($this->tagsMap !== NULL) {
            return $this->tagsMap;
        }

        $user_tags = $this->getAllFanTags();
        if ($user_tags === FALSE) {
            return FALSE;
        }

        $this->tagsMap = [];
        foreach ($user_tags as $tag) {
            $this->tagsMap[$tag['id']] = $this->tagsMap[$tag['name']];
        }

        return $this->tagsMap;
    }

    /**
     * 获取粉丝标签名
     *
     * @param array $tagid_list
     * @param array $tagsMap
     * @return array|bool
     */
    public function getFanTagNames($tagid_list)
    {
        if ($this->tagsMap === NULL) {
            $tagsMap = $this->getAllFanTagsMap();
            if ($tagsMap === FALSE) {
                return FALSE;
            }
            $this->tagsMap = $tagsMap;
        }

        $tag_names = [];
        foreach ($tagid_list as $tag) {
            $tag_names[] = $this->tagsMap[$tag];
        }

        return $tag_names;
    }

    /**
     * 获取粉丝id列表
     *
     * @param string $next_openid 下一次拉取的起始id的前一个id
     * @return array|bool
     */
    public function getFanIdList($next_openid = '')
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $url    =
            "https://api.weixin.qq.com/cgi-bin/user/get?access_token={$access_token}&next_openid={$next_openid}";//重头开始拉取，一次最多拉取10000个
        $return = $this->requestAndCheck($url, 'GET');
        if ($return === FALSE) {
            return FALSE;
        }

        //$list[]元素：
        //total	关注该公众账号的总用户数
        //count	拉取的OPENID个数，最大值为10000
        //data	列表数据，OPENID的列表
        //next_openid	拉取列表的最后一个用户的OPENID
        //样本数据：{"total":2,"count":2,"data":{"openid":["OPENID1","OPENID2"]},"next_openid":"NEXT_OPENID"}
        return $return;
    }

    /**
     * 设置粉丝备注
     */
    public function setFanRemark($openid, $remark)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson(['openid ' => $openid, 'remark' => $remark]);
        $url    = "https://api.weixin.qq.com/cgi-bin/user/info/updateremark?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /*
     * 向一个粉丝发送消息
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1421140547#2
     * @param $type string (text,news,image,voice,video,music,mpnews,wxcard)
     */
    public function sendMsgToOne($openid, $type, $content)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $data = [
            'touser'  => $openid,
            'msgtype' => $type,
        ];

        if ($type == 'text') {
            $data[$type]['content'] = $content; //text
        } else if (in_array($type, ['image', 'voice', 'mpnews'])) {
            $data[$type]['media_id'] = $content; //media_id
        } else if ($type == 'wxcard') {
            $data[$type]['card_id'] = $content; //card_id
        } else if ($type == 'news') {
            //$content = [{
            //     "title":"Happy Day",
            //     "description":"Is Really A Happy Day",
            //     "url":"URL",
            //     "picurl":"PIC_URL"
            //}, ...]
            $data[$type]['articles'] = $content;
        } else if ($type == 'video') {
            //$content = {
            //    "media_id":"MEDIA_ID",
            //    "thumb_media_id":"MEDIA_ID",
            //    "title":"TITLE",
            //    "description":"DESCRIPTION"
            //}
            $data[$type] = $content;
        } else if ($type == 'music') {
            //$content = {
            //    "title":"MUSIC_TITLE",
            //    "description":"MUSIC_DESCRIPTION",
            //    "musicurl":"MUSIC_URL",
            //    "hqmusicurl":"HQ_MUSIC_URL",
            //    "thumb_media_id":"THUMB_MEDIA_ID"
            //}
            $data[$type] = $content;
        }

        $post   = $this->toJson($data);
        $url    = "https://api.weixin.qq.com/cgi-bin/message/custom/send?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /**
     * 指定一部分人群发消息，只有服务号可用
     *
     * @param array|string $openids
     * @param              $type string (text,image,voice,mpvideo,mpnews,wxcard)
     * @return boolean|array
     */
    public function sendMsgToMass($openids, $type, $content)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        if (is_string($openids)) {
            $openids = explode(',', $openids);
        }
        $data = [
            'touser'  => $openids,
            'msgtype' => $type,
        ];

        if ($type == 'text') {
            $data[$type]['content'] = $content; //text
        } else if (in_array($type, ['image', 'voice'])) {
            $data[$type]['media_id'] = $content; //media_id
        } else if ($type == 'mpnews') {
            $data[$type]['media_id']            = $content; //media_id
            $data[$type]['send_ignore_reprint'] = 1;//图文消息被判定为转载时，是否继续群发。 1为继续群发（转载），0为停止群发
        } else if ($type == 'wxcard') {
            $data[$type]['card_id'] = $content; //card_id
        } else if ($type == 'mpvideo') {
            //$content = {
            //    "media_id":"MEDIA_ID",
            //    "title":"TITLE",
            //    "thumb_media_id":"MEDIA_ID",
            //    "description":"DESCRIPTION"
            //}
            $data[$type] = $content;
        }

        $post   = $this->toJson($data);
        $url    = "https://api.weixin.qq.com/cgi-bin/message/mass/send?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return [
            'type'        => $return['type'],//媒体文件类型，分别有图片（image）、语音（voice）、视频（video）和缩略图（thumb），次数为news，即图文消息
            'msg_id'      => $return['type'], //消息发送任务的ID
            'msg_data_id' => $return['msg_data_id'],//消息的数据ID,可以用于在图文分析数据接口中，获取到对应的图文消息的数据
        ];
    }

    /**
     * 给同一标签的所有粉丝发消息
     *
     * @param int $tag_id 群发到的标签的tag_id, 0则表示发送给所有粉丝
     * @param       $type   string (text,image,voice,mpvideo,mpnews,wxcard)
     * @param mixed $content
     * @return boolean|array
     */
    public function sendMsgToAll($tag_id, $type, $content)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $data = [
            'filter'  => ['is_to_all' => !boolval($tag_id), 'tag_id' => $tag_id],
            'msgtype' => $type,
        ];

        if ($type == 'text') {
            $data[$type]['content'] = $content; //text
        } else if (in_array($type, ['image', 'voice'])) {
            $data[$type]['media_id'] = $content; //media_id
        } else if ($type == 'mpnews') {
            $data[$type]['media_id']            = $content; //media_id
            $data[$type]['send_ignore_reprint'] = 1;//图文消息被判定为转载时，是否继续群发。 1为继续群发（转载），0为停止群发
        } else if ($type == 'wxcard') {
            $data[$type]['card_id'] = $content; //card_id
        } else if ($type == 'mpvideo') {
            //$content = {
            //    "media_id":"MEDIA_ID",
            //    "title":"TITLE",
            //    "thumb_media_id":"MEDIA_ID",
            //    "description":"DESCRIPTION"
            //}
            $data[$type] = $content;
        }

        $post   = $this->toJson($data);
        $url    = "https://api.weixin.qq.com/cgi-bin/message/mass/sendall?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return [
            'type'        => $return['type'],//媒体文件类型，分别有图片（image）、语音（voice）、视频（video）和缩略图（thumb），次数为news，即图文消息
            'msg_id'      => $return['type'], //消息发送任务的ID
            'msg_data_id' => $return['msg_data_id'],//消息的数据ID,可以用于在图文分析数据接口中，获取到对应的图文消息的数据
        ];
    }

    /**
     * 发送消息，自动识别id数
     *
     * @param string|array $openids
     * @param              $type string (text,image,voice,mpvideo,mpnews,wxcard)
     * @param mixed $content
     * @return boolean
     */
    public function sendMsg($openids, $type, $content)
    {
        if (empty($openids)) {
            return TRUE;
        }
        if (is_string($openids)) {
            $openids = explode(',', $openids);
        }

        if (count($openids) > 1) {
            $result = $this->sendMsgToMass($openids, $type, $content);
        } else {
            $result = $this->sendMsgToOne($openids[0], $type, $content);
        }
        if ($result === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /**
     * 新增媒质永久素材
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1444738729
     *
     * @parem  type $path 素材地址
     * @param string $type 类型有image,voice,video,thumb
     * @param array $param 目前是video类型需要
     * @return {"media_id":MEDIA_ID,"url":URL}
     */
    public function uploadMaterial($path, $type, $param = [])
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post_arr = ['media' => '@' . $path];
        if ($type == 'video') {
            $post_arr['description'] = $this->toJson(
                [
                    'title'        => $param['title'],
                    'introduction' => $param['introduction'],
                ]
            );
        }

        $url    = "https://api.weixin.qq.com/cgi-bin/material/add_material?access_token={$access_token}&type={$type}";
        $return = $this->requestAndCheck($url, 'POST', $post_arr);
        if ($return === FALSE) {
            return FALSE;
        }

        return $return;
    }

    /**
     * 上传图文素材。 说明：news里面的图片只能用news_image，封面用image
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1444738729
     *
     * @param array $articles
     *                                  [
     *                                  [
     *                                  "title"=> TITLE,
     *                                  "thumb_media_id"=> THUMB_MEDIA_ID, //封面图片素材id
     *                                  "author"=> AUTHOR,
     *                                  "digest"=> DIGEST, //图文消息的摘要，仅有单图文消息才有摘要，多图文此处为空。如果本字段为没有填写，则默认抓取正文前64个字。
     *                                  "show_cover_pic"=> SHOW_COVER_PIC(0 / 1), //是否显示封面，0为false，即不显示，1为true，即显示
     *                                  "content"=> CONTENT, //图文消息的具体内容，支持HTML标签，必须少于2万字符，小于1M，且此处会去除JS,
     *                                  涉及图片url必须来源"上传图文消息内的图片获取URL"接口获取。外部图片url将被过滤。
     *                                  "content_source_url"=> CONTENT_SOURCE_URL //图文消息的原文地址，即点击“阅读原文”后的URL
     *                                  ],
     *                                  //若新增的是多图文素材，则此处应还有几段articles结构(最多8段)
     *                                  ]
     * @return string|bool MEDIA_ID
     */
    public function uploadNews($articles)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson(["articles" => $articles]);
        $url    = "https://api.weixin.qq.com/cgi-bin/material/add_news?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return $return['media_id'];
    }

    /**
     * 上传图文消息中的图片
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1444738729
     *
     * @param string $path 图片地址
     * @return string|bool 图片的url
     */
    public function uploadNewsImage($path)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post_arr = ["media" => '@' . $path];
        $url      = "https://api.weixin.qq.com/cgi-bin/media/uploadimg?access_token={$access_token}";
        $return   = $this->requestAndCheck($url, 'POST', $post_arr);
        if ($return === FALSE) {
            return FALSE;
        }

        return $return['url'];
    }

    /**
     * 上传临时材料（3天内有效）
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1444738726
     *
     * @parem type $path 素材地址
     * @param string $type 类型有image,voice,video,thumb
     * @return array|bool {"type":"TYPE","media_id":"MEDIA_ID","created_at":123456789}
     */
    public function uploadTempMaterial($path, $type = 'image')
    {
        if ( !($access_token = $this->getAccessToken())) {
            return FALSE;
        }

        $post_arr = ['media' => '@' . $path];
        $url      = "https://api.weixin.qq.com/cgi-bin/media/upload?access_token={$access_token}&type={$type}";
        $return   = $this->requestAndCheck($url, 'POST', $post_arr);
        if ($return === FALSE) {
            return FALSE;
        }

        return $return;
    }

    /**
     * 更新一篇图文
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1444738732&t=0.5904919423628598
     *
     * @param string $mediaId MEDIA_ID
     * @param array $article INDEX
     *                        {
     *                        "title": TITLE,
     *                        "thumb_media_id": THUMB_MEDIA_ID,
     *                        "author": AUTHOR,
     *                        "digest": DIGEST,
     *                        "show_cover_pic": SHOW_COVER_PIC(0 / 1),
     *                        "content": CONTENT,
     *                        "content_source_url": CONTENT_SOURCE_URL
     *                        }
     * @param number $index 要更新的文章在图文消息中的位置（多图文消息时，此字段才有意义），第一篇为0
     * @return boolean
     */
    public function updateNews($mediaId, $article, $index = 0)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post = $this->toJson(
            [
                'media_id' => $mediaId,
                'index'    => $index,
                'articles' => $article,
            ]
        );

        $url    = "https://api.weixin.qq.com/cgi-bin/material/update_news?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /**
     * 获取图文素材
     *
     * @param string $mediaId
     * @return boolean|array
     */
    public function getNews($mediaId)
    {
        $wxdata = $this->getMaterial($mediaId);
        if ($wxdata === FALSE) {
            return FALSE;
        }

        //    [
        //        [
        //        title 图文消息的标题
        //        thumb_media_id	图文消息的封面图片素材id（必须是永久mediaID）
        //        show_cover_pic	是否显示封面，0为false，即不显示，1为true，即显示
        //        author	作者
        //        digest	图文消息的摘要，仅有单图文消息才有摘要，多图文此处为空
        //        content	图文消息的具体内容，支持HTML标签，必须少于2万字符，小于1M，且此处会去除JS
        //        url	图文页的URL
        //        content_source_url	图文消息的原文地址，即点击“阅读原文”后的URL
        //        ],
        //        //多图文消息有多篇文章
        //     ]
        return $wxdata['news_item'];
    }

    /**
     * 获取媒质素材
     *
     * @param string $mediaId
     * @return boolean
     * array video返回{
     * "title":TITLE,
     * "description":DESCRIPTION,
     * "down_url":DOWN_URL,
     * }
     */
    public function getMaterial($mediaId)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson(['media_id' => $mediaId]);
        $url    = "https://api.weixin.qq.com/cgi-bin/material/get_material?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /**
     * 获取临时素材
     */
    public function uploadVoice($mediaId)
    {
        try {
            if ( !$access_token = $this->getAccessToken()) {
                return FALSE;
            }

            $url = sprintf(WxUrlConstant::GET_MEDIA, $access_token, $mediaId);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";mediaUrl:" . $url, 'log');
            $fileName   = "wxupload_" . time() . rand(1111, 9999) . ".amr";
            $mpFileName = "wxupload_" . time() . rand(1111, 9999) . ".mp3";

            $rootPath   = $_SERVER['DOCUMENT_ROOT'];
            $pathPrefix = '/wechat/media/';

            $filePath = $rootPath . $pathPrefix;
            if ( !is_dir(trim($filePath))) mkdir($filePath, 0777, TRUE);

            $file = $filePath . "/" . $fileName;
            downAndSaveFile($url, $file);

            //amr to mp3
            $mpFile = $rootPath . $pathPrefix . $mpFileName;
            exec("ffmpeg -y -i $file $mpFile");

            if (filesize($mpFile) > 0) {
                unlink($file);
                $res = uploadFileByGw($mpFile);

                if ($res) {
                    unlink($mpFile);

                    return $res;
                }

                return Env::get('APP_ADMIN_URL') . $pathPrefix . $mpFileName;
            } else {
                $res = uploadFileByGw($file);

                if ($res) {
                    unlink($file);

                    return $res;
                }

                return Env::get('APP_ADMIN_URL') . $pathPrefix . $fileName;
            }
        } catch (\Exception $e) {
            if ( !empty($file) && file_exists($file)) unlink($file);
            if ( !empty($mpFile) && file_exists($mpFile)) unlink($mpFile);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "errMsg:" . $e->getMessage() . ";errLine:" . $e->getLine(), 'log');

            return FALSE;
        }
    }

    /**
     * 删除素材，包括图文
     *
     * @param string $mediaId
     * @return boolean
     */
    public function delMaterial($mediaId)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson(['media_id' => $mediaId]);
        $url    = "https://api.weixin.qq.com/cgi-bin/material/del_material?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /**
     * 获取素材总数
     *
     * @return array|bool
     * //voice_count    语音总数量
     * //video_count    视频总数量
     * //image_count    图片总数量
     * //news_count    图文总数量
     */
    public function getMaterialCount()
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $url    = "https://api.weixin.qq.com/cgi-bin/material/get_materialcount?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'GET');
        if ($return === FALSE) {
            return FALSE;
        }

        return $return;
    }

    /**
     * 获取素材列表
     *
     * @param string $type 素材的类型，图片（image）、视频（video）、语音 （voice）、图文（news）
     * @param int $offset 从全部素材的该偏移位置开始返回，0表示从第一个素材 返回
     * @param int $count 返回素材的数量，取值在1到20之间
     * @return array|bool
     */
    public function getMaterialList($type, $offset, $count)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post = $this->toJson(
            [
                'type'   => $type,
                'offset' => $offset,
                'count'  => $count,
            ]
        );

        $url    = "https://api.weixin.qq.com/cgi-bin/material/batchget_material?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        /* 返回图文消息结构 */
        //{
        //  "total_count": TOTAL_COUNT,
        //  "item_count": ITEM_COUNT,
        //  "item": [{
        //      "media_id": MEDIA_ID,
        //      "content": {
        //          "news_item": [{
        //              "title": TITLE,
        //              "thumb_media_id": THUMB_MEDIA_ID,
        //              "show_cover_pic": SHOW_COVER_PIC(0 / 1),
        //              "author": AUTHOR,
        //              "digest": DIGEST,
        //              "content": CONTENT,
        //              "url": URL,
        //              "content_source_url": CONTETN_SOURCE_URL
        //          },
        //          //多图文消息会在此处有多篇文章
        //          ]
        //       },
        //       "update_time": UPDATE_TIME
        //   },
        //   //可能有多个图文消息item结构
        // ]
        //}

        /*其他类型*/
        //{
        //  "total_count": TOTAL_COUNT,
        //  "item_count": ITEM_COUNT,
        //  "item": [{
        //      "media_id": MEDIA_ID,
        //      "name": NAME,
        //      "update_time": UPDATE_TIME,
        //      "url":URL
        //  },
        //  //可能会有多个素材
        //  ]
        //}
        return $return;
    }

    /**
     * 创建临时二维码
     *
     * @param int $expire 过期时间，单位秒，最大30天，即2592000秒
     * @param int $scene_id 场景id，用户自定义，目前支持1-100000
     * @return boolean
     */
    public function createTempQrcode($expire, $scene_id)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post = $this->toJson(
            [
                'expire_seconds' => $expire,
                'action_name'    => 'QR_SCENE',
                'action_info'    => [
                    'scene' => [
                        'scene_id' => $scene_id,
                    ],
                ],
            ]
        );

        $url    = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        //        返回数据格式：
        //        {
        //            "ticket":"gQH47joAAAAAAAAAASxodHRwOi8vd2VpeGluLnFxLmNvbS9xL2taZ2Z3TVRtNzJXV1Brb3ZhYmJJAAIEZ23sUwMEmm3sUw==",
        //            "expire_seconds":60,
        //            "url":"http:\/\/weixin.qq.com\/q\/kZgfwMTm72WWPkovabbI"
        //        }

        return $return;
    }

    /**
     * 获取用户所有模板消息
     *
     * @return bool|mixed|string
     */
    public function getAllTemplateMsg()
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $url    = "https://api.weixin.qq.com/cgi-bin/material/get_all_private_template?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'GET');
        if ($return === FALSE) {
            return FALSE;
        }

        //返回数据格式：
        //{"template_list": [{
        //    "template_id": "iPk5sOIt5X_flOVKn5GrTFpncEYTojx6ddbt8WYoV5s",
        //    "title": "领取奖金提醒",
        //    "primary_industry": "IT科技",
        //    "deputy_industry": "互联网|电子商务",
        //    "content": "{ {result.DATA} }\n\n领奖金额:{ {withdrawMoney.DATA} }\n领奖  时间:{ {withdrawTime.DATA} }\n银行信息:{ {cardInfo.DATA} }\n到账时间:  { {arrivedTime.DATA} }\n{ {remark.DATA} }",
        //    "example": "您已提交领奖申请\n\n领奖金额：xxxx元\n领奖时间：2013-10-10 12:22:22\n银行信息：xx银行(尾号xxxx)\n到账时间：预计xxxxxxx\n\n预计将于xxxx到达您的银行卡"
        //}, ...]}
        return $return;
    }

    /**
     * 添加消息模板
     *
     * @param $template_sn string 模板编号
     * @return bool|string 模板id
     */
    public function addTemplateMsg($template_sn)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson(['template_id_short' => $template_sn]);
        $url    = "https://api.weixin.qq.com/cgi-bin/template/api_add_template?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return $return['template_id'];
    }

    /**
     * 删除模板消息
     *
     * @param $template_id string 模板id
     * @return bool
     */
    public function delTemplateMsg($template_id)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson(['template_id' => $template_id]);
        $url    = "https://api.weixin.qq.com/cgi-bin/template/del_private_template?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    public function sendTemplateMsg($openid, $template_id, $url, $data)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }
        //var_dump($access_token);exit;
        $post = $this->toJson(
            [
                "touser"      => $openid,
                "template_id" => $template_id,
                "url"         => $url, //模板跳转链接
                //            "miniprogram" => [ //小程序跳转配置
                //                "appid" => "xiaochengxuappid12345",
                //                "pagepath" => "index?foo=bar"
                //            ],
                "data"        => $data, //模板数据
                //            [
                //                "first" =>  [
                //                    "value" => "恭喜你购买成功！",
                //                    "color" => "#173177"
                //                ],
                //                "keynote1" => [
                //                    "value" => "巧克力",
                //                    "color" => "#173177"
                //                ],
                //                "remark" => [
                //                    "value" => "欢迎再次购买！",
                //                    "color" => "#173177"
                //                ]
                //            ]
            ]
        );
        //注：url和miniprogram都是非必填字段，若都不传则模板无跳转；若都传，会优先跳转至小程序。
        //开发者可根据实际需要选择其中一种跳转方式即可。当用户的微信客户端版本不支持跳小程序时，将会跳转至url

        $url    = "https://api.weixin.qq.com/cgi-bin/message/template/send?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return $return;
    }

    /**
     * 创建自定义菜单
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1421141013
     *
     * @param $data array
     * @return bool
     */
    public function createMenu($data)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson($data);
        $url    = "https://api.weixin.qq.com/cgi-bin/menu/create?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }


    /**
     * 创建个性化菜单
     */
    public function createConMenu($data)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post   = $this->toJson($data);
        $url    = sprintf(WxUrlConstant::MENU_ADDCONDITIONAL, $access_token);
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        return TRUE;
    }

    /**
     * 获取ticket。 jsapi_ticket是公众号用于调用微信JS接口的临时票据
     * 文档 https://mp.weixin.qq.com/wiki?t=resource/res_main&id=mp1421141115
     *
     * @param string $type ticket类型（jsapi,wx_card）
     * @return bool
     */
    public function getTicket($type = 'jsapi')
    {
        $ticket = Cache::store('redis')->get(sprintf(Constant::WEIXIN_JS_TICKET, 'doctor'));
        if ($ticket != NULL && $ticket != '' && $ticket != FALSE) {
            return $ticket;
        }

        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }
        $url    = sprintf(WxUrlConstant::GET_JSAPI_TICKET, $access_token, $type);
        $return = $this->requestAndCheck($url, 'GET');

        if ($return === FALSE) {
            return FALSE;
        }
        Cache::store('redis')->set(sprintf(Constant::WEIXIN_JS_TICKET, 'doctor'), $return['ticket'], 7000);

        //Cache::set($key, $return['ticket'], 7000);
        return $return['ticket'];
    }

    public function getTicketConsumer($type = 'jsapi')
    {
        $ticket = Cache::store('redis')->get(sprintf(Constant::WEIXIN_JS_TICKET, 'consumer'));
        if ($ticket != NULL && $ticket != '' && $ticket != FALSE) {
            return $ticket;
        }

        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }
        $url    = sprintf(WxUrlConstant::GET_JSAPI_TICKET, $access_token, $type);
        $return = $this->requestAndCheck($url, 'GET');

        if ($return === FALSE) {
            return FALSE;
        }
        Cache::store('redis')->set(sprintf(Constant::WEIXIN_JS_TICKET, 'consumer'), $return['ticket'], 7000);

        //Cache::set($key, $return['ticket'], 7000);
        return $return['ticket'];
    }

    /**
     * 签名
     *
     * @param string $url
     * @return array|bool
     */
    public function getSignPackage($url = '')
    {
        $ticket = $this->getTicket();
        if ($ticket === FALSE) {
            return FALSE;
        }

        // 注意 URL 一定要动态获取，不能 hardcode.
        //        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        //        $url = $url ?: $protocol.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
        //        $timestamp = time();
        //        $nonceStr = $this->createNonceStr();
        //
        //        // 这里参数的顺序要按照 key 值 ASCII 码升序排序
        //        $string = "jsapi_ticket=$ticket&noncestr=$nonceStr&timestamp=$timestamp&url=$url";
        //        $signature = sha1($string);

        // 注意 URL 一定要动态获取，不能 hardcode.
        $protocol =
            ( !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://"
                : "http://";
        $url      = "$protocol$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        $timestamp = time();
        $nonceStr  = $this->createNonceStr();

        // 这里参数的顺序要按照 key 值 ASCII 码升序排序
        $string = "jsapi_ticket=$ticket&noncestr=$nonceStr&timestamp=$timestamp&url=$url";

        $signature = sha1($string);

        $signPackage = [
            "appId"     => $this->config['appid'],
            "nonceStr"  => $nonceStr,
            "timestamp" => $timestamp,
            "url"       => $url,
            "rawString" => $string,
            "signature" => $signature,
        ];

        return $signPackage;
    }


    public function getSignJsPackageNew($url = '', $list, $userType)
    {
        if ($userType == 0) {
            $ticket = $this->getTicket();
        } else {
            $ticket = $this->getTicketConsumer();
        }

        if ($ticket === FALSE) {
            return FALSE;
        }

        $timestamp = time();
        $nonceStr  = $this->createNonceStr();
        if (strpos($url, "#") !== FALSE) {
            $arr = explode("#", $url);
            $url = $arr[0];
        }

        // 这里参数的顺序要按照 key 值 ASCII 码升序排序
        $string    = "jsapi_ticket=$ticket&noncestr=$nonceStr&timestamp=$timestamp&url=$url";
        $signature = sha1($string);
        if ($list != NULL) {
            $jsApiList = $list;
        } else {
            $jsApiList = [
                "checkJsApi",
                "chooseImage",
                "downloadImage",
                "previewImage",
                "getNetworkType",
                "onMenuShareAppMessage",
                "onMenuShareTimeline",
                "hideMenuItems",
                "chooseWXPay",
                "startRecord",
                "stopRecord",
                "onVoiceRecordEnd",
                "playVoice",
                "stopVoice",
                "onVoicePlayEnd",
                "uploadVoice"
            ];
        }

        $signPackage = [
            "debug"     => FALSE,
            "appId"     => $this->config['appid'],
            "timestamp" => $timestamp,
            "nonceStr"  => $nonceStr,
            "signature" => $signature,
            "jsApiList" => $jsApiList,

        ];

        return $signPackage;
    }

    /**
     * 随机字符串
     *
     * @param int $length
     * @return string
     */
    private function createNonceStr($length = 16)
    {
        $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
        $str   = "";
        for ($i = 0; $i < $length; $i++) {
            $str .= substr($chars, mt_rand(0, strlen($chars) - 1), 1);
        }

        return $str;
    }

    /**
     * 订阅消息事件
     *
     * @param $event_type
     * @param $callback
     */
    public function registerMsgEvent($event_type, $callback)
    {
        $this->events[$event_type] = $callback;
    }

    /**
     * 创建文本回复消息
     *
     * @param string $fromUser
     * @param string $toUser
     * @param string $text
     * @return string
     */
    public function createReplyMsgOfText($fromUser, $toUser, $text)
    {
        $time     = time();
        $template =
            "<xml>
            <ToUserName><![CDATA[$toUser]]></ToUserName>
            <FromUserName><![CDATA[$fromUser]]></FromUserName>
            <CreateTime>$time</CreateTime>
            <MsgType><![CDATA[text]]></MsgType>
            <Content><![CDATA[$text]]></Content>
            </xml>";

        return $template;
    }

    /**
     * 创建图片回复消息
     *
     * @param string $fromUser
     * @param string $toUser
     * @param string $mediaId
     * @return string
     */
    public function createReplyMsgOfImage($fromUser, $toUser, $mediaId)
    {
        $time     = time();
        $template =
            "<xml>
            <ToUserName><![CDATA[$toUser]]></ToUserName>
            <FromUserName><![CDATA[$fromUser]]></FromUserName>
            <CreateTime>$time</CreateTime>
            <MsgType><![CDATA[image]]></MsgType>
            <Image>
            <MediaId><![CDATA[$mediaId]]></MediaId>
            </Image>
            </xml>";

        return $template;
    }

    /**
     * 创建图文回复消息
     *
     * @param string $fromUser
     * @param string $toUser
     * @param array $articles
     * @return string
     */
    public function createReplyMsgOfNews($fromUser, $toUser, $articles)
    {
        $articles = array_slice($articles, 0, 7);//最多支持7个
        $num      = count($articles);
        if ( !$num) {
            return '';
        }

        $itemTpl = '';
        foreach ($articles as $item) {
            $itemTpl .=
                "<item>
            <Title><![CDATA[{$item['title']}]]></Title> 
            <Description><![CDATA[{$item['description']}]]></Description>
            <PicUrl><![CDATA[{$item['picurl']}]]></PicUrl>
            <Url><![CDATA[{$item['url']}]]></Url>
            </item>";
        }

        $time     = time();
        $template =
            "<xml>
            <ToUserName><![CDATA[$toUser]]></ToUserName>
            <FromUserName><![CDATA[$fromUser]]></FromUserName>
            <CreateTime>$time</CreateTime>
            <MsgType><![CDATA[news]]></MsgType>
            <ArticleCount>$num</ArticleCount>
            <Articles>$itemTpl</Articles>
            </xml>";

        return $template;
    }

    /**
     * 创建临时二维码
     *
     * @param int $expire 过期时间，单位秒，最大30天，即2592000秒
     * @param int $scene_id 场景id，用户自定义，目前支持1-100000
     * @return boolean
     */
    public function createPermanentQrcode($expire, $scene_id)
    {
        if ( !$access_token = $this->getAccessToken()) {
            return FALSE;
        }

        $post = $this->toJson(
            [
                'expire_seconds' => $expire,
                'action_name'    => 'QR_SCENE',
                'action_info'    => [
                    'scene' => [
                        'scene_id' => $scene_id,
                    ],
                ],
            ]
        );

        $url    = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token={$access_token}";
        $return = $this->requestAndCheck($url, 'POST', $post);
        if ($return === FALSE) {
            return FALSE;
        }

        //        返回数据格式：
        //        {
        //            "ticket":"gQH47joAAAAAAAAAASxodHRwOi8vd2VpeGluLnFxLmNvbS9xL2taZ2Z3TVRtNzJXV1Brb3ZhYmJJAAIEZ23sUwMEmm3sUw==",
        //            "expire_seconds":60,
        //            "url":"http:\/\/weixin.qq.com\/q\/kZgfwMTm72WWPkovabbI"
        //        }

        return $return;
    }


    /**
     * 创建标签
     *
     * @param string $tagName
     * @param int $type 0:妈妈端；1：医生端
     *
     * @return tagId
     */
    public function createTag($tagName = '', $tagKey, $type = 0)
    {
        if ( !$tagName) return 0;

        $model    = new Weixin();
        $tagWhere = ['tag_name' => $tagName, 'type' => $type];
        $tagInfo  = $model->queryCommon('t_common_wechat_tag', $tagWhere, 'tag_id');
        if ( !empty($tagInfo['tag_id'])) return $tagInfo['tag_id'];

        $access_token = $this->getAccessToken(); // 获取公众号的基础access_token

        $url     = sprintf(WxUrlConstant::CREATE_USER_TAG, $access_token);
        $params  = ["tag" => ["name" => $tagName]];
        $sendRes = curlPost($url, json_encode($params, JSON_UNESCAPED_UNICODE));

        $sendRes = json_decode($sendRes, TRUE);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "res:" . json_encode($sendRes), 'log');
        if ($sendRes && !empty($sendRes['tag']['id'])) {
            $tagData = ['tag_name' => $tagName, 'tag_key' => $tagKey, 'tag_id' => $sendRes['tag']['id'], 'type' => $type];
            $model->insertCommon('t_common_wechat_tag', $tagData);

            return $sendRes['tag']['id'];
        } else {
            return 0;
        }
    }

    /**
     * 删除标签
     */
    public function delTag($tagId = '', $type = 0)
    {
        if ( !$tagId) return FALSE;

        $sql = "delete from t_common_wechat_tag where tag_id = " . $tagId . " and type = " . $type;
        (new Weixin())->queryBySql($sql);

        $access_token = $this->getAccessToken(); // 获取公众号的基础access_token

        $url     = sprintf(WxUrlConstant::DELETE_USER_TAG, $access_token);
        $params  = ["tag" => ["id" => $tagId]];
        $sendRes = curlPost($url, json_encode($params, JSON_UNESCAPED_UNICODE));
        $sendRes = json_decode($sendRes, TRUE);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "res:" . json_encode($sendRes), 'log');

        if ($sendRes && $sendRes['errcode'] == 0) {
            return TRUE;
        } else {
            return FALSE;
        }
    }


    /**
     * 批量给用户打标签
     */
    public function batchTagging($openidList = [], $tagId = 0)
    {
        if ( !$openidList || !$tagId) return FALSE;

        $access_token = $this->getAccessToken(); // 获取公众号的基础access_token

        $url     = sprintf(WxUrlConstant::BATCH_TAGS, $access_token);
        $params  = ["openid_list" => $openidList, "tagid" => $tagId];
        $sendRes = curlPost($url, json_encode($params, JSON_UNESCAPED_UNICODE));
        $sendRes = json_decode($sendRes, TRUE);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "res:" . json_encode($sendRes), 'log');

        if ($sendRes && $sendRes['errcode'] == 0) {
            return TRUE;
        } else {
            return FALSE;
        }
    }

    /**
     * 批量取消用户标签
     */
    public function batchUnTagging($openidList = [], $tagId = 0)
    {
        if ( !$openidList || !$tagId) return FALSE;

        $access_token = $this->getAccessToken(); // 获取公众号的基础access_token

        $url     = sprintf(WxUrlConstant::BATCH_UN_TAGS, $access_token);
        $params  = ["openid_list" => $openidList, "tagid" => $tagId];
        $sendRes = curlPost($url, json_encode($params, JSON_UNESCAPED_UNICODE));
        $sendRes = json_decode($sendRes, TRUE);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "res:" . json_encode($sendRes), 'log');

        if ($sendRes && $sendRes['errcode'] == 0) {
            return TRUE;
        } else {
            return FALSE;
        }
    }

}