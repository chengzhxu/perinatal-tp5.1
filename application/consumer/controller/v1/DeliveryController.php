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
use app\consumer\service\ReportCollectService;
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
     * @param Request $request
     * @param DeliveryService $deliveryService
     * @author   zhd
     * @date 2021-08-19 18:52:30
     * @name time
     */
    public function operationDelivery(Request $request, DeliveryService $deliveryService)
    {

        $param    = $request->post();
        $userInfo = $request->userInfo;

        if ($userInfo['pregnancy_state'] != Constant::PREGNANCY_STATE[1]) {
            self::returnMsg(4400, [], '非孕期不可添加分娩结局');
        }
        if (empty($param['deliveryId'])) $param['deliveryId'] = $userInfo['birthId'];

        $result = $deliveryService->operationDelivery($param, $userInfo['id'], $userInfo['last_menstrual']);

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
    public function deliveryList(Request $request, DeliveryService $deliveryService)
    {
        $userInfo   = $request->userInfo;
        $deliveryId = $request->get('deliveryId', '');

        $where = [
            'consumer_id' => $userInfo['id'],
            'is_delete'   => 0
        ];

        if ($deliveryId) $where['id'] = $deliveryId;

        $result = $deliveryService->deliveryList($userInfo['id'], $deliveryId, TRUE);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 删除分娩结局
     *
     * @param Request $request
     * @param DeliveryService $deliveryService
     * @name time
     * @author   zhd
     * @date 2021-09-18 16:12:30
     */
    public function deleteDeliver(Request $request, DeliveryService $deliveryService)
    {

        $userInfo   = $request->userInfo;
        $deliveryId = $request->put('deliverId', '');

        if ($deliveryId == '') {
            self::returnMsg(4400);
        }

        $deliveryService->deleteDeliver($deliveryId, $userInfo['id']);

        self::returnMsg();
    }


    /**
     * 胎次筛查报告
     */
    public function reports(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if ( !isset($params['deliveryId']) || !is_numeric($params['deliveryId'])) {
            $params['deliveryId'] = $userInfo['birthId'];
        }

        $data = (new ReportCollectService())->fetchReportListByDelivery($params, FALSE);

        self::returnMsg(200, $data);
    }

    /**
     * 获取胎次工具记录日期
     */
    public function recordsDate(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $data = (new DeliveryService())->getRecordsDateByDelivery($params);

        self::returnMsg(200, $data);
    }

    /**
     * 胎次工具记录
     */
    public function records(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $data = (new DeliveryService())->getRecordsByDelivery($params);

        self::returnMsg(200, $data);
    }

    /**
     * 指定胎次详情
     */
    public function info(Request $request)
    {
        $userInfo   = $request->userInfo;
        $deliveryId = $request->get('deliveryId', '');
        if ( !is_numeric($deliveryId)) $deliveryId = $userInfo['birthId'];

        $data = (new DeliveryService())->findDelivery($userInfo['id'], $deliveryId);

        self::returnMsg(200, $data);
    }
}