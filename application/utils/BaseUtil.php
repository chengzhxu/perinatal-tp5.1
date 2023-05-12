<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/2 10:19
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;

use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\common\service\MessageService;
use app\doctor\model\InterventionModel;
use think\facade\Cache;
use think\facade\Log;

class BaseUtil
{
    /**
     * 方法描述
     *
     * @param      $url    jssdk授权url
     * @param      $list   授权功能列表
     * @param null $config 加载的config
     * @name       time
     * @return array|bool
     * @author   zhd
     * @date     2019-08-02 10:23:30
     */
    public static function jsSdk($url, $list, $config = NULL, $userType = 0)
    {

        if ($url == NULL || $url == "") {
            return FALSE;
        }
        if ($list != NULL && $list != '') {
            $listArray = strpos($list, ",");
        } else {
            $listArray = NULL;
        }
        $wechat      = new WechatUtilNew($config);
        $signPackage = $wechat->getSignJsPackageNew($url, $listArray, $userType);

        return $signPackage;
    }

    /**
     * 方法描述 随访推送微信模板消息
     *
     * @param    $doctorRealName 医生注册姓名
     * @param    $appointmentDate 随访时间
     * @param    $consumerOpenid 用户openid
     * @author   zhd
     * @date     2019-08-29 17:33:30
     */
    public function pushVisitTemplate($consumerId, $consumerOpenid, $doctorRealName, $appointmentDate, $consumerRealName, $visitRemark, $visitType = Constant::VISIT_TEMPLATE)
    {
        $intervention = new InterventionModel();
        $res          = $intervention->queryDict(Constant::WX_TEMPLATE, $visitType);

        $template      = $res['item_value'];
        $templateArray = json_decode($template, TRUE);

        $message = Constant::TEMPLATE_MAPPER_TITLE[$visitType];

        if ($visitType == Constant::VISIT_TEMPLATE) {
            $templateArray['keyword2'] =
                str_replace('{keyword2}', $doctorRealName, $templateArray['keyword2']);
            $templateArray['keyword3'] =
                str_replace('{keyword3}', $appointmentDate, $templateArray['keyword3']);
            $templateArray['keyword1'] =
                str_replace('{keyword1}', $visitRemark, $templateArray['keyword1']);
            $templateArray['first']    =
                str_replace('{first}', $consumerRealName, $templateArray['first']);

            $message['content'] = sprintf($message['content'], $templateArray['keyword3']);
        } else {

            $templateArray['keyword2'] =
                str_replace('{keyword2}', $appointmentDate, $templateArray['keyword2']);
            $templateArray['keyword1'] =
                str_replace('{keyword1}', $consumerRealName, $templateArray['keyword1']);
            $templateArray['first']    =
                str_replace('{first}', $consumerRealName, $templateArray['first']);

            $message['content'] = sprintf($message['content'], $appointmentDate);
        }

        $postData = [];
        foreach ($templateArray as $key => $value) {
            $postData[$key]['value'] = $value;
            $postData[$key]['color'] = isset($rawDataArr['color']) ? $templateArray['color'] : '';
        }
        $param        = json_encode(['touser' => $consumerOpenid, 'template_id' => $res['item_value1'], 'data' => $postData]);
        $config       = model('Weixin')->queryCommon(
            't_wx_config',
            ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
            '*'
        );
        $wechat       = new WechatUtilNew($config);
        $access_token = $wechat->getAccessToken();
        $return       = httpRequest(sprintf(\app\utils\WxUrlConstant::SEND_TEMPLATE_MESSAGE, $access_token), 'POST', $param);

        MessageService::insertMessageCenter($consumerId, $visitType, $message['title'], $message['content']);

        if ($return === FALSE) {
            return FALSE;
        } else {
            return TRUE;
        }
    }

    /**
     * 方法描述 发生干预指导报告 微信模板
     *
     * @param
     * @name time
     * @return array
     * @author   zhd
     * @date     2019-10-08 14:01:30
     */
    public static function sendInterventionInfo($array, $targetOpenid, $flag, $template, $consumerId = '', $url = '', $customColorArr = [])
    {

        $result         = [];
        $weiXinTemplate = $template;
        $intervention   = new InterventionModel();
        $res            = $intervention->queryDict(Constant::WX_TEMPLATE, $template);

        $template      = $res['item_value'];
        $templateArray = json_decode($template, TRUE);

        foreach ($array as $key => $value) {
            $templateArray[$key] = str_replace('{' . $key . '}', $value, $templateArray[$key]);
        }

        $postData = [];
        foreach ($templateArray as $key => $value) {
            $postData[$key]['value'] = $value;
            if (isset($customColorArr[$key])) {
                $postData[$key]['color'] = $customColorArr[$key];
            } else {
                $postData[$key]['color'] = isset($rawDataArr['color']) ? $templateArray['color'] : '';
            }
        }
        $data = [
            'touser'      => $targetOpenid,
            'template_id' => $res['item_value1'],
            'data'        => $postData
        ];
        if (isset($res['item_value2']) && $res['item_value2'] != NULL) {
            $data['url'] = $res['item_value2'] . $url;
        }

        $appid = config('app.miniProgramAppId');
        if ( !empty($appid) && !empty($data['url']) && $flag == 1) {
            $jumpUrl     = $data['url'];
            $redisMsgKey = sprintf(Constant::SUBSCRIBE_TEMPLATE_MES_JUMP_URL, $consumerId);
            $customUrl   = Cache::store('redis')->get($redisMsgKey);
            if ( !empty($customUrl)) {
                $jumpUrl = $customUrl;
                Cache::store('redis')->rm($redisMsgKey);
            }

            //防止参数丢失
            if (stripos($jumpUrl, 'https') !== FALSE) $jumpUrl = Constant::MINI_PROGRAM_MIDDLE_STR . urlencode($jumpUrl);

            $pagepath            = Constant::MINI_PROGRAM_PREFIX_STR . urlencode($jumpUrl);
            $data['miniprogram'] = [
                'appid'    => $appid,
                'pagepath' => $pagepath
            ];
        }

        $param = json_encode($data);
        if ($flag == 0) {
            $weChatCode = 'perinatal';
        } else {
            $weChatCode          = 'perinatal_consumer';
            $messageId           = BaseUtil::switchMessageSetting($consumerId, $weiXinTemplate, $templateArray, isset($data['url']) ? $data['url'] : NULL);
            $result['messageId'] = $messageId;
        }
        $config       = model('Weixin')->queryCommon(
            't_wx_config',
            ['wechat_code' => $weChatCode, 'is_delete' => 0],
            '*'
        );
        $wechat       = new WechatUtilNew($config);
        $access_token = $wechat->getAccessToken();
        $return       = httpRequest(sprintf(\app\utils\WxUrlConstant::SEND_TEMPLATE_MESSAGE, $access_token), 'POST', $param);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "accessToken:" . $access_token . ";param:" . $param . ";return:" . $return, 'log');
        if ($return === FALSE) {
            return [];
        } else {
            return $result;
        }
    }

    public static function massConsumerTemplateMsg($templateId = '', $openidArr = [], $wechatConfig = [], $postData = [], $url = '')
    {
        if ( !$templateId || !$openidArr || !$wechatConfig || !$postData) return FALSE;

        $data = [
            'template_id' => $templateId,
            'data'        => $postData,
            'url'         => $url
        ];

        $appid = config('app.miniProgramAppId');
        if ( !empty($appid) && !empty($data['url'])) {
            $jumpUrl = $data['url'];

            //防止参数丢失
            if (stripos($jumpUrl, 'https') !== FALSE) $jumpUrl = Constant::MINI_PROGRAM_MIDDLE_STR . urlencode($jumpUrl);

            $pagepath            = Constant::MINI_PROGRAM_PREFIX_STR . urlencode($jumpUrl);
            $data['miniprogram'] = [
                'appid'    => $appid,
                'pagepath' => $pagepath
            ];
        }
        $wechat       = new WechatUtilNew($wechatConfig);
        $access_token = $wechat->getAccessToken();

        foreach ($openidArr as $openid) {
            $data['touser'] = $openid;
            $param          = json_encode($data);

            $return = httpRequest(sprintf(\app\utils\WxUrlConstant::SEND_TEMPLATE_MESSAGE, $access_token), 'POST', $param);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "accessToken:" . $access_token . ";param:" . $param . ";return:" . $return, 'log');
        }
    }

    /*
     * 获取待推送的文本内容
     * */
    public static function querySendMsg($pushType, $event, $code)
    {
        // 继续组装查询参数
        $paramsArr['is_delete']       = 0;
        $paramsArr['is_close']        = 0;
        $paramsArr['push_start_time'] = ['<=', date('Y-m-d H:i:s', time())];
        $paramsArr['push_end_time']   = ['>=', date('Y-m-d H:i:s', time())];
        $array                        = [
            ['wechat_code', '=', $code],
            ['wechat_event', '=', $event],
            ['push_type', '=', $pushType],
            ['is_delete', '=', $paramsArr['is_delete']],
            ['is_close', '=', $paramsArr['is_close']],
            ['push_start_time', '<=', date('Y-m-d H:i:s', time())],
            ['push_end_time', '>=', date('Y-m-d H:i:s', time())],
        ];

        $weiXin     = new Weixin();
        $contentRes = $weiXin->queryCommon('t_wx_push_rule', $array, 'id,push_content');
        if ( !empty($contentRes) && $contentRes['push_content'] != NULL) { // 查得到
            $content = $contentRes['push_content'];
        } else {
            $content = '';
        }

        return $content;
    }

    public static function switchMessageSetting($consumerId, $template, $templateArray, $url)
    {

        $message = Constant::TEMPLATE_MAPPER_TITLE[$template];
        switch ($template) {
            case Constant::AUDIT_TEMPLATE :
                $message['content'] = sprintf($message['content'], $templateArray['remark']);
                break;
            case Constant::FFQ_REJECT_TEMPLATE :
                $message['content'] = sprintf($message['content'], $templateArray['remark']);
                break;
            case Constant::CONSUMER_VISIT_TEMPLATE :
                $message['content'] = sprintf($message['content'], $templateArray['keyword5'] . ' ' . Constant::WEEK_ARRAY[date("w", strtotime($templateArray['keyword5']))]);
                break;
        }

        $messageId = MessageService::insertMessageCenter($consumerId, $template, $message['title'], $message['content'], $url);

        return $messageId;
    }
}