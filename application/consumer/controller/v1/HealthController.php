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
use app\common\model\HospitalModel;
use app\common\model\LogGroupModel;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxDoctorInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\LogGroupRepo;
use app\common\service\EvaluationService;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\repo\WxUserInfoRepo;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Collection;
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
//        self::checkSign(
//            $userInfo['unionid'],
//            $userInfo['openid'],
//            __METHOD__,
//            WxUserInfoModel::USER_TYPE_CONSUMER,
//            RemarkUtil::remark($request->moduleControllerAction)
//        );

        /* 1.基础信息 */
        $wxUser = WxUserInfoRepo::getWxUserByConsumerId($consumerId);
        $avatar = $wxUser['head_img_url'];

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        $realName = $consumer->real_name;
        $groupLabel = WxConsumerInfoModel::GROUP_LABELS[$consumer->group_label];
        $gestationalAge = dueDate($consumer->last_menstrual) < date('Y-m-d') ? '40周' : gestationalWeek($consumer->last_menstrual);;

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
        $evaluationResult  = $evaluationService->getResult($consumer);;

        if (!empty($evaluationResult)) {
            $txt = $evaluationResult->evaluation_txt;
            $keyword = $evaluationResult->evaluation_keyword;
            // GDM高危组加入无序列表
            if ($consumer->group_label === WxConsumerInfoModel::HIGH_RISK_GROUP) {
                $keyword = array_map(function ($item) {
                    return $item = '⋅' . $item;
                }, $keyword);
            }
        }
        $evaluation = [
            'txt' => $txt,
            'keyword' => $keyword
        ];

        /* 3.随访记录 */
        $visit = [];
        $visit['list'] = [];
        $visit['hospital'] = '';

        $consumerVisits = ConsumerVisitModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('op_status', 0)
            ->where('appointment_date', '>=', date('Y-m-d'))
            ->order(['appointment_date' => 'ASC'])
            ->select();

        if (!$consumerVisits->isEmpty()) {
            /* @var ConsumerVisitModel $consumerVisit  */
            foreach ($consumerVisits as $consumerVisit) {
                $remark = !empty($consumerVisit->remark) ? $consumerVisit->remark : '随访';
                $visit['list'][] = '您预约的' . $consumerVisit->appointment_date . ' ' . $remark;
            }

            //获取最新的随访记录的所在医院
            if (!$doctorId = $consumerVisits[0]['create_by']) {
                /* @var WxDoctorInfoModel $doctor */
                $doctor = WxDoctorInfoModel::where('id', '=', $doctorId)
                    ->where('is_delete', '=', 0)
                    ->find();

                if(!is_null($doctor) && $doctor->hospital_id) {
                    $visit['hospital'] = HospitalModel::find($doctor->hospital_id);
                }
            }
        }


        /* 4.体重信息 */
        $weights = ConsumerWeightRepo::get7DayWeight($consumerId);
        $weight = isset($weights[0]) ? $weights[0] : '';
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
                'list'   => $weights
            ]
        ];

        self::returnMsg(200, $data);
    }


}