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

class BaseUtil
{
    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-08-02 10:23:30
     * @param      $url    jssdk授权url
     * @param      $list   授权功能列表
     * @param null $config 加载的config
     * @name       time
     * @return array|bool
     */
    public static function jsSdk($url, $list, $config = null, $userType = 0)
    {

        if ($url == null || $url == "") {
            return false;
        }
        if ($list != null && $list != '') {
            $listArray = strpos($list, ",");
        } else {
            $listArray = null;
        }
        $wechat = new WechatUtilNew($config);
        $signPackage = $wechat->getSignJsPackageNew($url, $listArray, $userType);

        return $signPackage;
    }

    /**
     * 方法描述 随访推送微信模板消息
     *
     * @author   zhd
     * @date     2019-08-29 17:33:30
     * @param    $doctorRealName 医生注册姓名
     * @param    $appointmentDate 随访时间
     * @param    $consumerOpenid 用户openid
     */
    public function pushVisitTemplate($consumerId, $consumerOpenid, $doctorRealName, $appointmentDate, $consumerRealName, $visitRemark, $visitType = Constant::VISIT_TEMPLATE) {
        $intervention = new InterventionModel();
        $res = $intervention->queryDict(Constant::WX_TEMPLATE, $visitType);

        $template = $res['item_value'];
        $templateArray = json_decode($template, true);

        $message = Constant::TEMPLATE_MAPPER_TITLE[$visitType];

        if ($visitType == Constant::VISIT_TEMPLATE) {
            $templateArray['keyword2'] =
                str_replace('{keyword2}', $doctorRealName, $templateArray['keyword2']);
            $templateArray['keyword3'] =
                str_replace('{keyword3}', $appointmentDate, $templateArray['keyword3']);
            $templateArray['keyword1'] =
                str_replace('{keyword1}', $visitRemark, $templateArray['keyword1']);
            $templateArray['first'] =
                str_replace('{first}', $consumerRealName, $templateArray['first']);

            $message['content'] = sprintf($message['content'], $templateArray['keyword3']);
        } else {

            $templateArray['keyword2'] =
                str_replace('{keyword2}', $appointmentDate, $templateArray['keyword2']);
            $templateArray['keyword1'] =
                str_replace('{keyword1}', $consumerRealName, $templateArray['keyword1']);
            $templateArray['first'] =
                str_replace('{first}', $consumerRealName, $templateArray['first']);

            $message['content'] = sprintf($message['content'], $appointmentDate);
        }

        $postData = [];
        foreach ($templateArray as $key => $value) {
            $postData[$key]['value'] = $value;
            $postData[$key]['color'] = isset($rawDataArr['color']) ? $templateArray['color'] : '';
        }
        $param = json_encode(['touser' => $consumerOpenid, 'template_id' => $res['item_value1'], 'data' => $postData]);
        $config = model('Weixin')->queryCommon(
            't_wx_config',
            ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
            '*'
        );
        $wechat = new WechatUtilNew($config);
        $access_token = $wechat->getAccessToken();
        $return = httpRequest(sprintf(\app\utils\WxUrlConstant::SEND_TEMPLATE_MESSAGE, $access_token), 'POST', $param);

        MessageService::insertMessageCenter($consumerId, $visitType, $message['title'], $message['content']);

        if ($return === false) {
            return false;
        } else {
            return true;
        }
    }

    /**
     * 方法描述 发生干预指导报告 微信模板
     *
     * @author   zhd
     * @date     2019-10-08 14:01:30
     * @param
     * @name time
     * @return array
     */
    public static function sendInterventionInfo($array, $targetOpenid, $flag, $template, $consumerId = '', $url = '') {

        $result = [];
        $weiXinTemplate = $template;
        $intervention = new InterventionModel();
        $res = $intervention->queryDict(Constant::WX_TEMPLATE, $template);

        $template = $res['item_value'];
        $templateArray = json_decode($template, true);

        foreach ($array as $key => $value) {
            $templateArray[$key] = str_replace('{'.$key.'}', $value, $templateArray[$key]);
        }

        $postData = [];
        foreach ($templateArray as $key => $value) {
            $postData[$key]['value'] = $value;
            $postData[$key]['color'] = isset($rawDataArr['color']) ? $templateArray['color'] : '';
        }
        $data = [
            'touser' => $targetOpenid,
            'template_id' => $res['item_value1'],
            'data' => $postData
        ];
        if (isset($res['item_value2']) && $res['item_value2'] != null) {
            $data['url'] = $res['item_value2'].$url;
        }
        $param = json_encode($data);
        if ($flag == 0) {
            $weChatCode = 'perinatal';
        } else {
            $weChatCode = 'perinatal_consumer';
            $messageId = BaseUtil::switchMessageSetting($consumerId, $weiXinTemplate, $templateArray, isset($data['url']) ? $data['url'] : null);
            $result['messageId'] = $messageId;
        }
        $config = model('Weixin')->queryCommon(
            't_wx_config',
            ['wechat_code' => $weChatCode, 'is_delete' => 0],
            '*'
        );
        $wechat = new WechatUtilNew($config);
        $access_token = $wechat->getAccessToken();
        $return = httpRequest(sprintf(\app\utils\WxUrlConstant::SEND_TEMPLATE_MESSAGE, $access_token), 'POST', $param);
        if ($return === false) {
            return [];
        } else {
            return $result;
        }
    }

    /*
     * 获取待推送的文本内容
     * */
    public static function querySendMsg($pushType, $event, $code)
    {
        // 继续组装查询参数
        $paramsArr['is_delete'] = 0;
        $paramsArr['is_close'] = 0;
        $paramsArr['push_start_time'] = ['<=', date('Y-m-d H:i:s', time())];
        $paramsArr['push_end_time'] = ['>=', date('Y-m-d H:i:s', time())];
        $array = [
            ['wechat_code', '=', $code],
            ['wechat_event', '=', $event],
            ['push_type', '=', $pushType],
            ['is_delete', '=', $paramsArr['is_delete']],
            ['is_close', '=', $paramsArr['is_close']],
            ['push_start_time', '<=', date('Y-m-d H:i:s', time())],
            ['push_end_time', '>=', date('Y-m-d H:i:s', time())],
        ];

        $weiXin = new Weixin();
        $contentRes = $weiXin->queryCommon('t_wx_push_rule', $array, 'id,push_content');
        if (!empty($contentRes) && $contentRes['push_content'] != null) { // 查得到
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
            case Constant::AUDIT_TEMPLATE : $message['content'] = sprintf($message['content'], $templateArray['remark']);break;
            case Constant::FFQ_REJECT_TEMPLATE : $message['content'] = sprintf($message['content'], $templateArray['remark']);break;
        }

        $messageId = MessageService::insertMessageCenter($consumerId, $template, $message['title'], $message['content'], $url);
        if ($message['isSend'] == 1) {
            $weiXin = new Weixin();
            $sms = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'mobile');
            if (!empty($sms) && $sms['mobile'] != null) {
                (new SendSmsUtil())->sendSms($sms['mobile'], Constant::MESSAGE_TEMPLATE_ID);
            }
        }

        return $messageId;
    }
}