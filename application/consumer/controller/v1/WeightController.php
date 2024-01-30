<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WeightController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-06 20:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\service\BloodSugarService;
use app\common\service\EventService;
use app\common\service\WeightService;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\validate\ConsumerWeightValidate;
use app\doctor\model\WeightModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Controller;
use think\Request;
use app\doctor\service\WeightService as DWeightService;

class WeightController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 体重首页
     *
     * @param Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-06 20:48
     *
     */
    public function index(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();
        $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
            ? $params['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        // TODO 校验参数
        isset($params['date']) || $params['date'] = NULL;

        $list = ConsumerWeightRepo::getMonthWeight($consumerId, $params['date'], $birthId);

        $data = [
            'list' => $list
        ];

        /** 查询记体重方式 */
        $weiXin = new Weixin();
        $weightMethod = $weiXin->queryCommon('t_log_weight_method', ['consumer_id' => $consumerId], 'weight_method');
        if (!empty($weightMethod)) {
            $data['weightMethod'] = $weightMethod['weight_method'];
        } else {
            $weiXin->insertCommon('t_log_weight_method', ['consumer_id' => $consumerId]);
            $data['weightMethod'] = 0;
        }

        self::returnMsg(200, $data);
    }

    /**
     * 编辑体重
     *
     * @param Request $request
     * @param WeightService $weightService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   Dylan
     * @datetime 2019-08-06 20:49
     *
     */
    public function day(Request $request, WeightService $weightService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();

        $birthId = !empty($params['deliveryId']) ? $params['deliveryId'] : '';
        if (!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $validate = new ConsumerWeightValidate;
        if (!$validate->scene('day')->check($params)) {
            self::returnMsg(6100, [], $validate->getError());
        }

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $remark = isset($params['remark']) ? $params['remark'] : '';

        $resMsg = $weightService->day($consumer, $params['date'], $params['weight'], $remark, $birthId);

        if (isset($params['weightMethod'])) {
            $weiXin = new Weixin();
            $flag = 0;
            if ($params['weightMethod'] == TRUE) {
                $flag = 1;
            }
            $weiXin->updateCommon('t_log_weight_method', ['consumer_id' => $consumerId], ['weight_method' => $flag]);
        }

        self::returnMsg(200, ['warning' => $resMsg], '记录成功');
    }

    /**
     * 体重曲线
     *
     * @param Request $request
     * @param \app\common\service\WeightService $weightService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-06 20:50
     *
     */
    public function curve(Request $request, \app\common\service\WeightService $weightService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $date = $request->get('date', date('Y-m-d', time()));
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $data = $weightService->weightCurves('consumer', $consumer, $date, '', $birthId);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 获取体重记录列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-10 16:21:30
     * @name time
     */
    public function getWeightReportList(Request $request)
    {
        $userInfo = $request->userInfo;
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);
        $birthId = $request->get("deliveryId", '');
        if (!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $WeightModel = new WeightModel();
        $where = [
            'report.consumer_id' => $userInfo['id'],
            'report.delivery_id' => $birthId,
            'report.is_send' => 1
        ];
        $data = $WeightModel->getWeightReportList($where, $page, $pageSize);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 查询体重报告详情
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-10 16:51:30
     * @name time
     */
    public function getWeightReportInfo(Request $request)
    {

        $userInfo = $request->userInfo;
        $reportId = $request->get('reportId', '');

        if ($reportId == '') {
            self::returnMsg(4400);
        }

        $weightService = new WeightService();
        $result = $weightService->getWeightReportInfo($userInfo['id'], $reportId, TRUE);

        if (isset($result['weight']['weightInfo']['currentWeight'])) {
            $result['weight']['currentWeight'] = $result['weight']['weightInfo']['currentWeight'];
            unset($result['weight']['weightInfo']['currentWeight']);
        }

        self::returnMsg(200, $result);
    }


    /**
     * check 用户当前孕育阶段是否记录 & 获取当前体重管理建议
     */
    public function checkGestateRecord(Request $request)
    {
        $result = (new ConsumerWeightRepo())->checkGestateRecord($request->userInfo);

        self::returnMsg(200, $result);
    }

    /**
     * 更新用户身高/体重信息
     */
    public function updateWeight(Request $request)
    {
        $userInfo = $request->userInfo;

        $params = $request->param();
        $params['consumerId'] = $userInfo['id'];

        $result = (new ConsumerWeightRepo())->updateWeight($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 获取指定日期增重情况
     */
    public function getRecordByDate(Request $request)
    {
        $userInfo = $request->userInfo;
        $date = $request->param('date');

        $result = (new ConsumerWeightRepo())->getRecordByDate($userInfo, $date);

        self::returnMsg(200, $result);
    }

    /**
     * 获取增重折线图数据
     */
    public function getChartData(Request $request)
    {
        $userInfo = $request->userInfo;
        $date = $request->param('date');

        $result = (new ConsumerWeightRepo())->getChartData($userInfo, $date);

        self::returnMsg(200, $result);
    }

    /**
     * 获取增重记录
     */
    public function getRecords(Request $request)
    {
        $userInfo = $request->userInfo;
        $date = $request->param('date');

        $result = (new ConsumerWeightRepo())->getRecords($userInfo, $date);

        self::returnMsg(200, $result);
    }

    /**
     * 获取增重记录
     */
    public function delRecord(Request $request)
    {
        $userInfo = $request->userInfo;
        $date = $request->param('date');

        (new ConsumerWeightRepo())->delRecord($userInfo['id'], $date, $userInfo['birthId']);

        self::returnMsg(200);
    }


    /************************************************
     * 减重相关接口
     */

    public function getLoseWeightReportList(Request $request)
    {
        $userInfo = $request->userInfo;
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);

        $WeightModel = new WeightModel();
        $where = [
            ['report.consumer_id', '=', $userInfo['id']],
            ['report.is_send', '=', 1]
        ];
        $pregnancyData = (new BloodSugarService())->getPregnancyDataByDate($userInfo['id'], date('Y-m-d'));
        if ($pregnancyData['isPregnancy']) {
            self::returnMsg(200, []);
        }
        if (!empty($pregnancyData['preDate'])) {
            $where[] = ['report.create_time', '>', $pregnancyData['preDate']];
        }
        if (!empty($pregnancyData['nextDate'])) {
            $where[] = ['report.create_time', '<', $pregnancyData['nextDate']];
        }
        $data = $WeightModel->getLoseWeightReportList($where, $page, $pageSize);
        self::returnMsg(200, $data);
    }

    public function getLoseWeightReportDetail(Request $request)
    {
        $userInfo = $request->userInfo;
        $reportId = $request->get('reportId', '');
        if (empty($reportId)) {
            self::returnMsg(4400);
        }

        $result = (new DWeightService())->requestConsumerLoseWeightReport($reportId, $userInfo);
        self::returnMsg($result['code'], $result['data'], $result['message']);
    }
}