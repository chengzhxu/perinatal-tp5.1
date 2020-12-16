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

class WeightController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 体重首页
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:48
     *
     * @param  Request  $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function index(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $params = $request->param();
        // TODO 校验参数
        isset($params['date']) || $params['date'] = null;

        $list = ConsumerWeightRepo::getMonthWeight($consumerId, $params['date']);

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
     * @author   Dylan
     * @datetime 2019-08-06 20:49
     *
     * @param  Request  $request
     * @param  WeightService  $weightService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function day(Request $request, WeightService $weightService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();

        $validate = new ConsumerWeightValidate;
        if (!$validate->scene('day')->check($params)) {
            self::returnMsg(6100, [], $validate->getError());
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);


        $remark = isset($params['remark']) ? $params['remark'] : '';

        $resMsg = $weightService->day($consumer, $params['date'], $params['weight'], $remark);

        if (isset($params['weightMethod'])) {
            $weiXin = new Weixin();
            $flag = 0;
            if ($params['weightMethod'] == true) {
                $flag = 1;
            }
            $weiXin->updateCommon('t_log_weight_method', ['consumer_id' => $consumerId], ['weight_method' => $flag]);
        }

        self::returnMsg(200, ['warning' => $resMsg], '记录成功');
    }

    /**
     * 体重曲线
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:50
     *
     * @param  Request  $request
     * @param  \app\common\service\WeightService  $weightService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function curve(Request $request, \app\common\service\WeightService $weightService)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $data = $weightService->weightCurves('consumer', $consumer);

        // 检查是否体重异常
        $bmi = round(CalculatUtil::bmi($userInfo['height']  / 100, $userInfo['pregnancy_weight']), 2);
        $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumer->id, 'bmi' => $bmi]);
        $weightDate['weightFlag'] = $exception['type'];
        $weightDate['message'] = $exception['message'];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 获取体重记录列表
     *
     * @author   zhd
     * @date 2020-12-10 16:21:30
     * @name time
     * @param Request $request
     */
    public function getWeightReportList(Request $request)
    {
        $userInfo = $request->userInfo;
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__)
        );

        $WeightModel = new WeightModel();
        $data = $WeightModel->getWeightReportList(['report.consumer_id' => $userInfo['id'], 'report.is_send' => 1], $page, $pageSize);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 查询体重报告详情
     *
     * @author   zhd
     * @date 2020-12-10 16:51:30
     * @name time
     * @param Request $request
     */
    public function getWeightReportInfo(Request $request)
    {

        $userInfo = $request->userInfo;
        $reportId = $request->get('reportId', '');

        if ($reportId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weightService = new WeightService();
        $result = $weightService->getWeightReportInfo($userInfo['id'], $reportId);

        self::returnMsg(200, $result);
    }
}