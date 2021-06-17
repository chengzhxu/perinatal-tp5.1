<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/20 11:09
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class MessageController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 获取消息中心列表
     *
     * @author   zhd
     * @date 2021-04-20 11:14:30
     * @name time
     * @param Request $request
     */
    public function messageList(Request $request)
    {
        $userInfo = $request->userInfo;

        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $result = $weiXin->selectCommon('t_message_center', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], 'id messageId, message_title messageTitle, message_content messageContent, message_url messageUrl, is_review isReview, DATE_FORMAT(create_time, "%Y-%m-%d") createTime', $page, $pageSize, 'id desc');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 消息审阅
     *
     * @author   zhd
     * @date 2021-04-20
     * @name time
     * @param Request $request
     */
    public function messageReview(Request $request)
    {

        $userInfo = $request->userInfo;
        $messageId = $request->put('messageId', '');
        if ($messageId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_message_center', ['id' => $messageId], ['is_review' => 1]);

        $sign = $weiXin->queryCommon('t_sign_center', ['message_id' => $messageId], 'id, is_sign isSign');
        if (!empty($sign) && $sign['isSign'] === 0) {
            $weiXin->updateCommon('t_sign_center', ['message_id' => $messageId], ['is_sign' => 1]);
        }

        self::returnMsg();
    }
}