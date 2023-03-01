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
use app\consumer\service\ReportCollectService;
use app\doctor\model\InterventionModel;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

class DeliveryController extends UserInfoController
{

    /**
     * 方法描述 保存/修改分娩结局信息
     *
     * @param Request $request
     * @param DeliveryService $deliveryService
     * @author   zhd
     * @date 2021-08-19 18:52:30
     * @name time
     */
    public function operationDeliveryByDoctor(Request $request, DeliveryService $deliveryService)
    {

        $param      = $request->post();
        $consumerId = $param['consumerId'];

        $interventionModel = new InterventionModel();
        $field             = "pregnancy_state pregnancyState, consumerInfo.last_menstrual lastMenstrual";
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId, $field);
        if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            self::returnMsg(4400, [], '孕前不可添加分娩结局');
        }

        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $result = $deliveryService->operationDelivery($param, $consumerId, $consumerInfo['lastMenstrual']);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 方法描述 分娩结局信息列表
     *
     * @param Request $request
     * @param DeliveryService $deliveryService
     * @author   zhd
     * @date 2021-08-19 18:53:30
     * @name time
     */
    public function deliveryListByDoctor(Request $request, DeliveryService $deliveryService)
    {

        $consumerId = $request->get('consumerId', '');
        $deliveryId = $request->get('deliveryId', '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $result = $deliveryService->deliveryList($consumerId, $deliveryId);

        self::returnMsg(200, $result);
    }

    /**
     * 获取指定胎次详情
     */
    public function info(Request $request)
    {
        $consumerId = $request->get('consumerId', '');

        if ($consumerId == '') self::returnMsg(4400);

        $deliveryId = $request->get('deliveryId', '');
        if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);

        $result = (new DeliveryService())->findDelivery($consumerId, $deliveryId, $this->userInfo);

        self::returnMsg(200, $result);
    }

    /**
     * 更新指定胎次信息
     */
    public function update(Request $request)
    {
        $params = $request->post();

        if (empty($params['deliveryId'])) self::returnMsg(4400);

        $result = (new DeliveryService())->updateDelivery($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    public function deleteDeliverByDoctor(Request $request, DeliveryService $deliveryService)
    {

        $deliveryId = $request->put('deliverId', '');
        $consumerId = $request->put('consumerId', '');

        if ($deliveryId == '' || $consumerId == '') {
            self::returnMsg(4400);
        }

        $deliveryService->deleteDeliver($deliveryId, $consumerId);

        self::returnMsg();
    }

    /**
     * 报告列表
     */
    public function reports(Request $request)
    {
        $params = $request->param();

        $result = (new ReportCollectService())->fetchReportListByDelivery($params);

        self::returnMsg(200, $result);
    }

    /**
     * 操作报告 - 发送/打印
     */
    public function doReport(Request $request)
    {
        $params = $request->param();

        $result = (new ReportCollectService())->doReport($params, $this->userInfo);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}