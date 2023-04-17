<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/12 16:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\ConsumerWeightModel;
use app\common\model\LogHandleModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\EvaluationService;
use app\common\service\RiskScreeningService;
use app\common\service\WeightService;
use app\consumer\service\BirthService;
use app\consumer\validate\ConsumerInfoValidate;
use app\doctor\model\InterventionModel;
use app\doctor\model\PregnancyModel;
use app\doctor\model\WeightModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

class PregnancyController extends UserInfoController
{

    /**
     * 方法描述 孕前孕妇列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-05-12 16:38:30
     * @name time
     */
    public function pregnancyList(Request $request)
    {

        $startTime = $request->get("startTime", "");
        $endTime   = $request->get("endTime", "");
        $page      = $request->get("page", 1);
        $pageSize  = $request->get("pageSize", 15);
        $search    = $request->get("search", "");

        $str = '1 = 1';
        if ($search != '') {
            $str = 'consumerInfo.real_name like "%' . $search . '%" or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $where = [];
        if ($startTime != '') {
            $where[] = ['consumerInfo.perfect_time', '>=', $startTime];
        }

        if ($endTime != '') {
            $where[] = ['consumerInfo.perfect_time', '<=', $endTime];
        }

        $pregnancyModel = new PregnancyModel();
        $result         = $pregnancyModel->pregnancyList($where, $str, $this->userInfo['relOutpatientId'], $page, $pageSize);
        $total          = $pregnancyModel->countPregnancyList($where, $str, $this->userInfo['relOutpatientId']);
        $resArray       = $result->toArray();
        $data           = $resArray['data'];
        if ( !empty($data)) {
            $ids = [];
            foreach ($data as $item => $value) {
                array_push($ids, $value['consumerId']);
            }
            $weightModel  = new WeightModel();
            $birthService = new BirthService();
            $model        = new Weixin();
            $weight       = $weightModel->selectLastWeightRecode($ids);

            foreach ($data as $item => $value) {

                if (isset($weight[$value['consumerId']])) {
                    $bmi = round(CalculatUtil::bmi($value['height'] / 100, $weight[$value['consumerId']]), 2);
                } else {
                    $bmi = 0;
                }

                $data[$item]['bmi'] = $bmi;
                $data[$item]['age'] = birthday($value['birthDate']);

                $birthService->initConsumerBirth($value['consumerId'], Constant::PREGNANCY_STATE[0], $value['lastMenstrual'], $model);
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $total[0]['total']), 'data' => $data]);
    }

    /**
     * 方法描述 保存孕前测评信息
     *
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2021-05-11 15:56:30
     */
    public function savePregnancyScreeningByDoctor(Request $request, EvaluationService $evaluationService, WeightService $weightService)
    {
        $data = $request->param();

        $baseInfo = isset($data['baseInfo']) ? $data['baseInfo'] : [];

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        if (empty($baseInfo)) {
            self::returnMsg(6130, [], '请输入测评信息');
        }

        $consumerId = $data['consumerId'];

        // 1.获取孕妇基本信息
        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        $birthId  = (isset($data['deliveryId']) && is_numeric($data['deliveryId']))
            ? $data['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        // 3.更新数据
        $consumerInfo = [
            'birth_date'          => $baseInfo['birthDate'],
            'height'              => $baseInfo['height'],
            'now_weight'          => $baseInfo['nowWeight'],
            'born_weight'         => $baseInfo['bornWeight'],
            'profession'          => $baseInfo['profession'],
            'educational_level'   => $baseInfo['educationalLevel'],
            'registration_number' => $baseInfo['registrationNumber'],
            'husband_birthday'    => $baseInfo['husbandBirthday'],
            'husband_height'      => $baseInfo['husbandHeight'],
            'husband_weight'      => $baseInfo['husbandWeight'],
            'attending_group'     => $baseInfo['attendingGroup']
        ];

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerInfo);
        LogHandleModel::consumerUpdate($consumerId, __METHOD__, $birthId, $consumer, $consumerInfo, $this->userInfo['id']);
        $deliverySet = [
            'now_weight'          => $baseInfo['nowWeight'],
            'registration_number' => $baseInfo['registrationNumber'],
        ];
        $weiXin->updateCommon('t_delivery_result', ['id' => $birthId], $deliverySet);

        // 插入测评答案数据
        $answerCount = $weiXin->countCommon('t_pregnancy_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0]);
        if ($answerCount == 0) {
            $evaluationService->answer($consumerId, $questions, 2, $birthId);
        } else {
            $weiXin->updateCommon('t_pregnancy_screening_result',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], ['is_delete' => 1]);
            $evaluationService->answer($consumerId, $questions, 2, $birthId);
        }

        // 问卷中的当前体重当作当天记体重的值
        $weightService->day($consumer, date('Y-m-d'), $baseInfo['nowWeight'], '', $birthId);

        self::returnMsg(200, [], '测评成功');
    }

    /**
     * 方法描述 驳回孕前筛查
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-1-13 16:15:30
     */
    public function rejectedPregnancy(Request $request)
    {

        $consumerId = $request->put("consumerId", '');
        $reasonType = $request->put("reasonType", '');
        $reason     = $request->put("reason", '');

        if ($reasonType == NULL || $consumerId == NULL) {
            self::returnMsg(4400);
        }

        if ($reasonType == Constant::REJECTED_OTHER_REASONS && $reason == NULL) {
            self::returnMsg(4400, [], '测评驳回原因必填');
        }

        $weiXin = new Weixin();

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);
        $birthId           = $request->put('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if (empty($consumerInfo)) {
            self::returnMsg(5601);
        }

        if ($consumerInfo['registerStatus'] == 0) {
            self::returnMsg(5001);
        }

        if ($consumerInfo['pregnancyEvaluation'] == 0) {
            self::returnMsg(6132);
        }

        // 修改用户表是否测评字段为未测评
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId, 'is_delete' => 0], ['pregnancy_evaluation' => 0]);

        // 推送驳回模板消息到用户端
        $array = [
            'keyword2' => date('Y-m-d H:i:s', time()),
        ];
        BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::PREGNANCY_EVALUATION_TEMPLATE, $consumerId);

        // 将驳回结果插入到 测评驳回表中
        $reject = [
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId,
            'reason_type' => $reasonType,
            'reason'      => $reason,
            'doctor_id'   => $this->userInfo['id'],
            'type'        => 3
        ];

        if ($reject['reason'] == '') {
            unset($reject['reason']);
        }
        $weiXin->insertCommon('t_log_evaluation_reject', $reject);

        self::returnMsg();
    }

    /**
     * 方法描述 获取孕前筛查信息
     *
     * @param Request $request
     * @param WeightService $weightService
     * @param RiskScreeningService $riskScreeningService
     * @name time
     * @author   zhd
     * @date 2021-05-14 14:28:30
     */
    public function getPregnancyScreeningInfoByDoctor(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {

        $consumerId = $request->get('consumerId', '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $userInfo = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if ($userInfo['pregnancy_evaluation'] != 1) {
            self::returnMsg(6132);
        }

        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weiXin   = new Weixin();
        $hospital = $weiXin->queryCommon('t_hospital', ['id' => $this->userInfo['hospital_id']], 'name');

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId, $birthId);

        $nowWeight = !is_null($lastWeight) ? $lastWeight->weight : floatval($userInfo['now_weight']);

        $baseInfo['height']           = floatval($userInfo['height']);
        $baseInfo['pregnancyWeight']  = floatval($userInfo['pregnancy_weight']);
        $baseInfo['nowWeight']        = $nowWeight;
        $baseInfo['bornWeight']       = floatval($userInfo['born_weight']);
        $baseInfo['householdIncome']  = floatval($userInfo['household_income']);
        $baseInfo['birthDate']        = $userInfo['birth_date'];
        $baseInfo['lastMenstrual']    = $userInfo['last_menstrual'];
        $baseInfo['profession']       = $userInfo['profession'];
        $baseInfo['educationalLevel'] = $userInfo['educational_level'];

        $baseInfo['age']                = birthday($userInfo['birth_date']);
        $baseInfo['gestationalWeek']    = gestationalWeek($userInfo['last_menstrual']);
        $bmi                            = CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancy_weight']);
        $baseInfo['bmi']                = round($bmi, 2);
        $baseInfo['registrationNumber'] = $userInfo['registration_number'];
        $baseInfo['husbandBirthday']    = $userInfo['husband_birthday'];
        $baseInfo['husbandHeight']      = $userInfo['husband_height'];
        $baseInfo['husbandWeight']      = $userInfo['husband_weight'];
        $baseInfo['attendingGroup']     = $userInfo['attending_group'];
        $baseInfo['realName']           = $userInfo['real_name'];
        $baseInfo['hospitalName']       = $hospital['name'];
        $baseInfo['outpatientName']     = $this->userInfo['outpatientName'];

        // 2.获取答案列表
        $answers = $riskScreeningService->getAnswerList($userInfo['id'], 2, $birthId);

        $data = [
            'baseInfo'     => $baseInfo,
            'questionList' => $answers,
        ];

        self::returnMsg(200, $data);
    }
}