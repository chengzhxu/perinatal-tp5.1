<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/20 15:01
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\doctor\model\InterventionModel;
use app\utils\Constant;
use app\utils\SendSmsUtil;

class MessageService
{

    public static function insertMessageCenter($consumerId, $messageType, $messageTitle, $messageContent, $messageUrl = null)
    {

        $birthId = findConsumerLastDeliveryId($consumerId);
        $weiXin = new Weixin();
        return $weiXin->insertCommon('t_message_center', [
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId,
            'message_type' => $messageType,
            'message_title' => $messageTitle,
            'message_content' => $messageContent,
            'message_url' => $messageUrl
        ]);
    }

    public static function sendAndRecord($message, $messageTitle, $pushEvent, $consumerId, $messageUrl = null)
    {
        if (!empty($message)) {
            $interventionModel = new InterventionModel();
            $userInfo = $interventionModel->selectConsumerInfo($consumerId, 'userInfo.openid');

            foreach ($message as $item => $value) {
                subSendCustomMsg($userInfo['openid'], $value, WxUserInfoModel::USER_TYPE_CONSUMER);
                MessageService::insertMessageCenter($consumerId, $pushEvent, $messageTitle, $value, $messageUrl);
            }
        }
    }
}