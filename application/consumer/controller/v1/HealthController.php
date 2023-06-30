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

use app\admin\model\HospitalModel;
use app\common\model\ConsumerVisitModel;
use app\common\model\LogGroupModel;
use app\common\model\TeachHospitalModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\LogGroupRepo;
use app\common\service\DeliveryService;
use app\common\service\EvaluationService;
use app\common\service\HospitalStoreService;
use app\common\service\StudioService;
use app\consumer\model\ConsumerPayLogModel;
use app\consumer\model\EvaluationModel;
use app\consumer\model\MyModel;
use app\consumer\model\QuestionnaireModel;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\repo\WxUserInfoRepo;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\RemarkUtil;
use app\utils\RequestUtil;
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
     * @param Request $request
     * @param EvaluationService $evaluationService
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @author   Dylan
     * @datetime 2019-08-06 20:34
     *
     */
    public function index(Request $request, EvaluationService $evaluationService)
    {
        $starttimes = DateUtil::getMsecTime();
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        //用户关闭 - 医院患者人数套餐
        if ($userInfo['is_close'] == 1) self::returnMsg(10000, []);

        $birthId = $request->param('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        /* 1.基础信息 */
        $wxUser = WxUserInfoRepo::getWxUserByConsumerId($consumerId);
        $avatar = ($wxUser['head_img_url'] && $wxUser['head_img_url'] != Constant::DOCTOR_CHAT_HEAD_IMAGE)
            ? $wxUser['head_img_url'] : Constant::CONSUMER_DEFAULT_AVATAR;

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        /* 5.医院信息 */
        $field          = ['hospital.id, hospital.name, hospital.version_type'];
        $hospital       = (new HospitalModel())->findConsumerHospitalIfo($consumerId, $field);
        $vipServiceTime = (new ConsumerPayLogModel())->fetchConsumerServiceTime($hospital['id'], $consumerId);

        //付费用户权限标识
        $consumerServiceFlag = 1;

        switch ($hospital['version_type']) {
            case HospitalModel::VERSION_TYPE_CLOSE:             //服务关闭
                self::returnMsg(10000, []);
                break;
            case HospitalModel::VERSION_TYPE_CONSUMER_PAY:      //用户付费版本
                if ( !$vipServiceTime) $consumerServiceFlag = 0;
                break;
        }

        $realName   = $consumer->real_name;
        $groupLabel = '';
        if ($consumer->group_label != '') {
            $groupLabel = WxConsumerInfoModel::GROUP_LABELS[$consumer->group_label];
        }
        $gestationalAge = gestationalWeek($consumer->last_menstrual);

        /* @var LogGroupModel $logGroup */
        $logGroup = LogGroupRepo::getLogGroup($consumerId);

        if (empty($logGroup)) {
            $isGroupChange = 0;
        } else {
            $isGroupChange = $logGroup->is_group_change ? 1 : 0;
        }

        // 2.健康指导
        $txt              = '';
        $keyword          = [];
        $evaluationResult = $evaluationService->getResult($consumer);
        if ( !empty($evaluationResult)) {
            $txt     = $evaluationResult->evaluation_txt;
            $keyword = $evaluationResult->evaluation_keyword ?: [];
        }
        $evaluation = [
            'txt'     => $txt,
            'keyword' => $keyword
        ];

        /* 3.随访记录 */
        $evaluationModel = new EvaluationModel();
        $consumerVisits  = $evaluationModel->getVisitList($consumerId, FALSE, $birthId);

        $visit = [];
        if ( !empty($consumerVisits)) {
            foreach ($consumerVisits as $item => $consumerVisit) {
                $remark                                          = $consumerVisit['remark'] != '' ? $consumerVisit['remark'] : '随访';
                $visit[$consumerVisit['hospitalId']]['hospital'] = $consumerVisit['hospitalName'];
                $visit[$consumerVisit['hospitalId']]['list'][]   = '您预约的' . $consumerVisit['appointmentDate'] . ' ' . $remark;
            }
        }

        $visit = array_values($visit);

        /* 4.体重信息 */
        $weightArray = ConsumerWeightRepo::get7DayWeight($consumerId, $birthId);
        $weights     = array_column($weightArray, 'weight');
        $weight      = isset($weights[0]) ? $weights[0] : '';
        $weightDate  = isset($weightArray[0]['record_date']) ? $weightArray[0]['record_date'] : '';

        $pregnancyWeight = $userInfo['pregnancy_weight'] ? $userInfo['pregnancy_weight'] : $userInfo['now_weight'];
        $weightStatus    = (new ConsumerWeightRepo())->checkConsumerWeightStatus($userInfo['pregnancy_state'], $weight, $userInfo['last_menstrual'], $userInfo['height'], $pregnancyWeight);

        $countWeights = count($weights);
        if ($countWeights < 7) {
            for ($i = 0; $i < 7 - $countWeights; $i++) {
                array_unshift($weights, 0);
            }
        }

        //家医小程序入口标识
        $fmMiniProgramFlag = 0;
        $config            = config('family_doctor_config');
        $hospitalIdArr     = !empty($config['consumer_open_hospital']) ? explode(',', $config['consumer_open_hospital']) : [];
        if ($hospitalIdArr && in_array($hospital['id'], $hospitalIdArr)) $fmMiniProgramFlag = 1;

        //商城标识
        $store = (new HospitalStoreService())->findStoreByHospital($hospital['id'], 'home');

        //是否有未读消息
        $model     = new Weixin();
        $is_remind = 0;
        $msgWhere  = ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_review' => 0, 'is_delete' => 0];
        if ($model->countCommon('t_message_center', $msgWhere)) $is_remind = 1;

        //胎次状态
        list($haveDelivery, $deliveryAge, $deliveryDate) = (new DeliveryService())->fetchConsumerDeliveryStatus($consumerId);

        //会员到期时间
        //$vipExpireTime = strtotime($consumer->vip_expire_time) > 0 ? date('Y-m-d', strtotime($consumer->vip_expire_time)) : '';

        $data = [
            'baseInfo' => [
                'avatar'          => $avatar,
                'real_name'       => $realName,
                'gestational_age' => $gestationalAge,
                'group_label_key' => $consumer->group_label,
                'isVip'           => $vipServiceTime ? 1 : 0,
                'vipExpireTime'   => $vipServiceTime,
                'group_label'     => $groupLabel,
                'is_group_change' => $isGroupChange,
                'pregnancyState'  => $userInfo['pregnancy_state'],
                'unionId'         => $userInfo['unionid'],
                'hospitalId'      => $hospital['id'],
                'hospitalName'    => $hospital['name']
            ],

            'evaluation'          => $evaluation,
            'visit'               => $visit,
            'isRemind'            => $is_remind,
            'consumerServiceFlag' => $consumerServiceFlag,
            'weights'             => [
                'weight'       => $weight,
                'list'         => $weights,
                'recordDate'   => $weightDate,
                'weightStatus' => $weightStatus == '增重合理' ? sprintf(Constant::GREEN_TEXT, $weightStatus) : sprintf(Constant::RED_TEXT, $weightStatus),
            ],
            'fmMiniProgramFlag'   => $fmMiniProgramFlag,
            'store'               => $store,
            'haveDelivery'        => $haveDelivery,
            'deliveryAge'         => $deliveryAge,
            'lastDeliveryDate'    => $deliveryDate
        ];

        $logArr = [
            'route'      => $request->url(),
            'role_id'    => $consumerId,
            'params'     => json_encode($request->param()),
            'return'     => json_encode($data),
            'starttimes' => $starttimes,
        ];
        RequestUtil::log($logArr);

        self::returnMsg(200, $data);
    }


    /**
     * 获取医院商城配置
     */
    public function getHospitalStore(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $field    = ['hospital.id'];
        $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, $field);

        $store = [];
        if ($hospital) $store = (new HospitalStoreService())->findStoreByHospital($hospital['id'], 'home');

        self::returnMsg(200, ['store' => $store]);
    }

    /**
     * 获取医院的商品列表
     */
    public function getHospitalGoodsList(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $field    = ['hospital.id'];
        $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, $field);

        $data = [];
        if ($hospital) $data = (new HospitalStoreService())->findStoreByHospital($hospital['id'], 'home');
        // 没有开通服务
        if (!$data) self::returnMsg(70001,[],'所在医院未开通商城服务');

        $data = (new HospitalStoreService())->selectGoodsListByHospital($hospital['id']);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 获取健康中心列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-03 15:44:30
     * @name time
     */
    public function getHealthCenterList(Request $request)
    {

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        //判断用户状态
        if (isset($userInfo['is_close']) && $userInfo['is_close'] == 1) self::returnMsg(10000, []);

        /* 5.医院信息 */
        $field    = ['hospital.id, hospital.name, hospital.version_type, outpatient.id outpatientId'];
        $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, $field);
        if ($hospital['version_type'] == HospitalModel::VERSION_TYPE_CLOSE) self::returnMsg(10000);

        $vipServiceTime = (new ConsumerPayLogModel())->fetchConsumerServiceTime($hospital['id'], $consumerId);
        $isVip          = $vipServiceTime ? 1 : 0;

        $studioService = new StudioService();
        $data          = $studioService->getConsumerDictList($consumerId, $userInfo, $hospital['id'], $hospital['version_type'], $isVip, $hospital['outpatientId'], $userInfo['birthId']);

        $data['isVip'] = $isVip;

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 获取健康中心状态
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-02-01 15:44:30
     * @name time
     */
    public function getHealthCenterStatus(Request $request)
    {

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];
        $birthId    = $userInfo['birthId'];

        $weiXin = new Weixin();

        $questionnaireModel = new QuestionnaireModel();
        $pregnancy          = $questionnaireModel->getGroupFfq($consumerId, ['state' => 1], $birthId);
        // 统计是否完成过孕期ffq文件
        $ffqStatus = isset($pregnancy[Constant::PREGNANCY_STATE[1]]) ? $pregnancy[Constant::PREGNANCY_STATE[1]] === 0 ? 0 : 1 : 0;

        // 统计是否完成过孕前ffq文件
        $pregnancyFfqCount = isset($pregnancy[Constant::PREGNANCY_STATE[0]]) ? $pregnancy[Constant::PREGNANCY_STATE[0]] === 0 ? 0 : 1 : 0;

        // 查看驳回的ffq问卷
        $rejectFfq          = $questionnaireModel->getGroupFfq($consumerId, ['state' => 2], $birthId);
        $rejectFfqStatus    = isset($rejectFfq[Constant::PREGNANCY_STATE[1]]) ? $rejectFfq[Constant::PREGNANCY_STATE[1]] === 0 ? 0 : 1 : 0;
        $rejectPregnancyFfq = isset($rejectFfq[Constant::PREGNANCY_STATE[0]]) ? $rejectFfq[Constant::PREGNANCY_STATE[0]] === 0 ? 0 : 1 : 0;

        $riskWhere = ['consumer_id' => $consumerId, 'is_delete' => 0, 'delivery_id' => $birthId];
        $riskCount = $weiXin->countCommon('t_risk_screening_result', $riskWhere);

        $risk = $riskCount == 0 ? 0 : 1;

        $result['screening'] = [
            'ffq'                 => $ffqStatus,
            'gdm'                 => $userInfo['is_evaluation'],
            'risk'                => $risk,
            'pregnancyState'      => $userInfo['pregnancy_state'],
            'pregnancyEvaluation' => $userInfo['pregnancy_evaluation'],
            'pregnancyFfq'        => $pregnancyFfqCount,
            'rejectFfqStatus'     => $rejectFfqStatus,
            'rejectPregnancyFfq'  => $rejectPregnancyFfq,
            'isAudit'             => $userInfo['is_audit']
        ];

        $myModel = new MyModel();
        $list    = $myModel->getSignStatus($consumerId);
        foreach (Constant::SIGH_LIST as $item => $value) {
            $result['report'][$value] = 1;
        }

        if ( !empty($list)) {
            foreach ($list as $item => $value) {
                $result['report'][Constant::SIGH_LIST[$value['signType']]] = $value['isSign'];
            }
        }

        if ($result['report'][Constant::SIGH_LIST[1]] == 0 || $result['report'][Constant::SIGH_LIST[2]] == 0) {
            $result['report']['pregnancy'] = 0;
        } else {
            $result['report']['pregnancy'] = 1;
        }

        self::returnMsg(200, $result);
    }


    /**
     * 首页随访 - 最近的一次随访
     */
    public function findNextVisit(Request $request)
    {
        $userInfo = $request->userInfo;

        $visitInfo = (new StudioService())->findConsumerNextVisit($userInfo['id']);

        self::returnMsg(200, $visitInfo);
    }


    /**
     * 获取用户指定日期数据记录
     */
    public function getRecordByDate(Request $request)
    {
        $userInfo = $request->userInfo;

        //判断用户状态
        if (isset($userInfo['is_close']) && $userInfo['is_close'] == 1) self::returnMsg(10000, []);

        $date = $request->get("date", date('Y-m-d', time()));

        $params  = [
            'consumerId' => $userInfo['id'],
            'date'       => $date,
            'userInfo'   => $userInfo,
        ];
        $birthId = $request->get("deliveryId", $userInfo['birthId']);
        $result  = (new StudioService())->getConsumerRecordByDate($params, $birthId);
        $data    = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取工具列表
     */
    public function getToolList(Request $request)
    {
        $result = (new StudioService())->getConsumerToolList($request->userInfo);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取用户记录列表（我的记录）
     */
    public function getConsumerRecords(Request $request)
    {
        $consumer = $request->userInfo;
        $birthId  = $request->param('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = $consumer['birthId'];
        $result = (new StudioService())->getRecordsByConsumer($consumer, $birthId);

        self::returnMsg(200, $result);
    }

    /**
     * 用户已读所有通知
     */
    public function readAllMsg(Request $request)
    {
        $userInfo = $request->userInfo;

        $birthId = $userInfo['birthId'];
        $where   = ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0];
        (new Weixin())->updateCommon('t_message_center', $where, ['is_review' => 1]);

        self::returnMsg(200, []);
    }
}
