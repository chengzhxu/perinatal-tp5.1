<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/19 17:46
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\WxUserInfoModel;
use app\common\service\DeliveryService;
use app\doctor\model\InterventionModel;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

class DeliveryController extends UserInfoController
{

    /**
     * 方法描述 保存/修改分娩结局信息
     *
     * @author   zhd
     * @date 2021-08-19 18:52:30
     * @name time
     * @param Request $request
     * @param DeliveryService $deliveryService
     */
    public function operationDeliveryByDoctor(Request $request, DeliveryService $deliveryService)
    {

        $param = $request->post();
        $consumerId = $param['consumerId'];

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            self::returnMsg(4400, [], '孕前不可添加分娩结局');
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $deliveryService->operationDelivery($param, $consumerId, $consumerInfo['lastMenstrual']);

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
    public function deliveryListByDoctor(Request $request, DeliveryService $deliveryService)
    {

        $consumerId = $request->get('consumerId', '');
        $deliveryId = $request->get('deliveryId', '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $where = [
            'consumer_id' => $consumerId,
            'is_delete' => 0
        ];

        if ($deliveryId != '') {
            $where['id'] = $deliveryId;
        }

        $result = $deliveryService->deliveryList($where);

        self::returnMsg(200, $result);
    }

    public function deleteDeliverByDoctor(Request $request, DeliveryService $deliveryService)
    {

        $deliveryId = $request->put('deliverId', '');
        $consumerId = $request->put('consumerId', '');

        if ($deliveryId == '' || $consumerId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $deliveryService->deleteDeliver($deliveryId, $consumerId);

        self::returnMsg();
    }
}