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


use app\common\exception\FailureException;
use app\common\model\ConsumerWeightModel;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\service\WeightService;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\validate\ConsumerWeightValidate;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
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


        $consumerWeight = ConsumerWeightModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('record_date', $params['date'])
            ->find();

        if (is_null($consumerWeight)) {
            $consumerWeight = new ConsumerWeightModel;
            $consumerWeight->consumer_id = $consumerId;
        }

        $consumerWeight->record_date = $params['date'];
        $consumerWeight->weight = $params['weight'];
        isset($params['remark']) && $consumerWeight->record_remark = $params['remark'];
        $consumerWeight->save();

        // TODO 更改孕妇体重表
        // 判断是孕几周
        $weightService->changePregnancyWeight($consumer, $params['date'], $params['weight']);

        self::returnMsg(200, [], '记录成功');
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

        $data = $weightService->weightCurves($consumer);

        self::returnMsg(200, $data);
    }
}