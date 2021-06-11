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

class MessageService
{

    public static function insertMessageCenter($consumerId, $messageType, $messageTitle, $messageContent, $messageUrl = null)
    {

        $weiXin = new Weixin();
        return $weiXin->insertCommon('t_message_center', [
            'consumer_id' => $consumerId,
            'message_type' => $messageType,
            'message_title' => $messageTitle,
            'message_content' => $messageContent,
            'message_url' => $messageUrl
        ]);
    }

}