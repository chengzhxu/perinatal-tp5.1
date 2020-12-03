<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HealthController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-06 20:31
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use app\common\model\ConsumerVisitModel;
use app\common\model\LogGroupModel;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\LogGroupRepo;
use app\common\service\EvaluationService;
use app\common\service\StudioService;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\repo\WxUserInfoRepo;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Controller;
use think\exception\DbException;
use think\Request;

class HealthController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 健康中心首页
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:34
     *
     * @param  Request  $request
     * @param  EvaluationService  $evaluationService
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function index(Request $request, EvaluationService $evaluationService)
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

        /* 1.基础信息 */
        $wxUser = WxUserInfoRepo::getWxUserByConsumerId($consumerId);
        $avatar = $wxUser['head_img_url'];

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        $realName = $consumer->real_name;
        $groupLabel = WxConsumerInfoModel::GROUP_LABELS[$consumer->group_label];
        $gestationalAge = gestationalWeek($consumer->last_menstrual);;

        /* @var LogGroupModel $logGroup */
        $logGroup = LogGroupRepo::getLogGroup($consumerId);

        if (empty($logGroup)) {
            $isGroupChange = 0;
        } else {
            $isGroupChange = $logGroup->is_group_change ? 1 : 0;
        }

        // 2.健康指导
        $txt = '';
        $keyword = [];
        $evaluationResult  = $evaluationService->getResult($consumer);
        if (!empty($evaluationResult)) {
            $txt = $evaluationResult->evaluation_txt;
            $keyword = $evaluationResult->evaluation_keyword ?: [];
        }
        $evaluation = [
            'txt' => $txt,
            'keyword' => $keyword
        ];

        /* 3.随访记录 */
        $consumerVisits = ConsumerVisitModel::with('doctor.hospital')
            ->where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('op_status', 0)
            ->where('appointment_date', '>=', date('Y-m-d'))
            ->order(['appointment_date' => 'ASC'])
            ->select();

        $visit = [];
        if (!$consumerVisits->isEmpty()) {
            /* @var ConsumerVisitModel $consumerVisit  */
            foreach ($consumerVisits as $consumerVisit) {
                $remark = !empty($consumerVisit->remark) ? $consumerVisit->remark : '随访';
                if (isset($consumerVisit->doctor) && !empty($consumerVisit->doctor) && isset($consumerVisit->doctor->hospital) && !empty($consumerVisit->doctor->hospital)) {
                    $hospitalId = $consumerVisit->doctor->hospital->id;
                    $visit[$hospitalId]['hospital'] = $consumerVisit->doctor->hospital->name;
                    $visit[$hospitalId]['list'][] = '您预约的' . $consumerVisit->appointment_date . ' ' . $remark;

                }
            }
        }

        $visit = array_values($visit);

        /* 4.体重信息 */
        $weightArray = ConsumerWeightRepo::get7DayWeight($consumerId);
        $weights = array_column($weightArray, 'weight');
        $weight = isset($weights[0]) ? $weights[0] : '';
        $weightDate = isset($weightArray[0]['record_date']) ? $weightArray[0]['record_date'] : '';

        $countWeights = count($weights);
        if ($countWeights < 7) {
            for ($i=0; $i<7-$countWeights; $i++) {
                array_unshift($weights, 0);
            }
        }

        $data = [
            'baseInfo' => [
                'avatar' => $avatar,
                'real_name' => $realName,
                'gestational_age' => $gestationalAge,
                'group_label_key' => $consumer->group_label,
                'group_label' => $groupLabel,
                'is_group_change' => $isGroupChange
            ],

            'evaluation' => $evaluation,
            'visit'   => $visit,
            'weights' => [
                'weight' => $weight,
                'list'   => $weights,
                'recordDate' => $weightDate,
                'weightStatus' => $userInfo['weightWarning'] == 1 ? sprintf(Constant::RED_TEXT, $userInfo['remark']) : sprintf(Constant::GREEN_TEXT, '增重合理'),
            ]
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 获取健康中心列表
     *
     * @author   zhd
     * @date 2020-12-03 15:44:30
     * @name time
     * @param Request $request
     */
    public function getHealthCenterList(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $studioService = new StudioService();
        $data = $studioService->getCenterList($consumerId);

        self::returnMsg(200, $data);
    }
}
