<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/14 15:11
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\v1\controller;

use app\common\logic\wechat\WechatUtilNew;
use think\Controller;
use think\Validate;

class Wxmessage extends Controller
{
    const API_URL_PREFIX = 'https://api.weixin.qq.com';
    const SEND_CUSTOM_MESSAGE = '/cgi-bin/message/custom/send?access_token=';

    /**
     * 一、发送微信客服消息
     * Author：kirito
     * @return                 [json]
     */
    public function sendCustomMsg()
    {
        // 获取全部 POST 参数
        if (request()->isPost()) {
            $data = [
                'openid'  => input('openid'),
                'content' => input('content'),
            ];
        } else {
            http_response([], 70001, 403);
        }
        // 记录入参
        http_request($data);
        // 入参验证
        $validate = new Validate([
            'openid'  => 'require',
            'content' => 'require',
        ]);
        if ( !$validate->check($data)) {
            http_response([], 70002, 400);
        }

        $res = $this->subSendCustomMsg($data['openid'], $data['content']);
        if ($res === TRUE) {
            http_response([]);
        } else {
            http_response($res, 70006, 500);
        }
    }

    public function subSendCustomMsg($openid, $content)
    {
        $wechatObj    = new WechatUtilNew();
        $access_token = $wechatObj->getAccessToken(); // 获取公众号的基础access_token

        $url     = self::API_URL_PREFIX . self::SEND_CUSTOM_MESSAGE . $access_token;
        $params  = [
            "touser"  => $openid,
            "msgtype" => "text",
            "text"    => ["content" => $content]
        ];
        $sendRes = curlPost($url, json_encode($params, JSON_UNESCAPED_UNICODE));
        http_log([
            'openid' => $openid,
            'content' => $content,
            'result' => $sendRes
        ], __METHOD__, __LINE__);
        $sendRes = json_decode($sendRes, TRUE);
        if ($sendRes && $sendRes['errcode'] == 0) {
            return TRUE;
        } else {
            return $sendRes;
        }
    }
}