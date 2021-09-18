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
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class DeliveryController
{
    use Send;
    use Checkout;

    /**
     * 方法描述 保存/修改分娩结局信息
     *
     * @author   zhd
     * @date 2021-08-19 18:52:30
     * @name time
     * @param Request $request
     * @param DeliveryService $deliveryService
     */
    public function operationDelivery(Request $request, DeliveryService $deliveryService)
    {

        $param = $request->post();
        $userInfo = $request->userInfo;

        if ($userInfo['pregnancy_state'] != Constant::PREGNANCY_STATE[1]) {
            self::returnMsg(4400, [], '非孕期不可添加分娩结局');
        }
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

    /**
     * 方法描述 分娩结局信息列表
     *
     * @author   zhd
     * @date 2021-08-19 18:53:30
     * @name time
     * @param Request $request
     * @param DeliveryService $deliveryService
     */
    public function deliveryList(Request $request, DeliveryService $deliveryService)
    {
        $userInfo = $request->userInfo;
        $deliveryId = $request->get('deliveryId', '');

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__)
        );

        $where = [
            'consumer_id' => $request->userInfo['id'],
            'is_delete' => 0
        ];

        if ($deliveryId != '') {
            $where['id'] = $deliveryId;
        }

        $result = $deliveryService->deliveryList($where);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 删除分娩结局
     *
     * @author   zhd
     * @date 2021-09-18 16:12:30
     * @param Request $request
     * @param DeliveryService $deliveryService
     * @name time
     */
    public function deleteDeliver(Request $request, DeliveryService $deliveryService)
    {

        $userInfo = $request->userInfo;
        $deliveryId = $request->put('deliverId', '');

        if ($deliveryId == '') {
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

        $deliveryService->deleteDeliver($deliveryId, $userInfo['id']);

        self::returnMsg();
    }
}