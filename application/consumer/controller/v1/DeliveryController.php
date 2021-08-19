<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/6/11 11:15
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\common\service\DeliveryService;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class DeliveryController
{
    use Send;
    use Checkout;

    public function operationDelivery(Request $request, DeliveryService $deliveryService)
    {

        $param = $request->post();
        $userInfo = $request->userInfo;

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__)
        );

        $deliveryService->operationDelivery($param, $userInfo['id'], $userInfo['last_menstrual']);

        self::returnMsg();
    }

    public function deliveryList(Request $request, DeliveryService $deliveryService)
    {
        $userInfo = $request->userInfo;
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__)
        );

        $result = $deliveryService->deliveryList($request->userInfo['id']);

        self::returnMsg(200, $result);
    }
}