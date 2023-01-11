<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/2 14:25
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\ConsumerWeightModel;
use app\common\model\Weixin;
use app\common\service\DoctorOperationService;
use app\common\service\ReportAnalyzeService;
use app\common\service\RiskScreeningService;
use app\common\service\SignService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\consumer\service\BirthService;
use app\consumer\service\ReportCollectService;
use app\doctor\model\InterventionModel;
use app\doctor\model\RiskScreeningModel;
use app\consumer\repo\WxConsumerInfoRepo;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

class RiskScreeningController extends UserInfoController
{

    /**
     * 方法描述 高危因素筛查列表
     *
     * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2021-04-02 16:55:30
     */
    public function riskScreeningList(Request $request)
    {

        $search     = $request->get('search', '');
        $groupLabel = $request->get('groupLabel', '');
        $startTime  = $request->get("startTime", '');
        $endTime    = $request->get("endTime", '');
        $page       = $request->get('page', 1);
        $pageSize   = $request->get('pageSize', 15);

        $raw = ' 1 = 1';
        if ($search != '') {
            $raw = 'consumerInfo.real_name like "%' . $search . '%"  or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $where[] = [
            'consumerInfo.pregnancy_state', '=', Constant::PREGNANCY_STATE[1]
        ];
        if ($groupLabel != '') {
            $where[] = ['result.group_label', '=', $groupLabel];
        }

        if ($startTime != '') {
            $where[] = ['result.update_time', '>=', $startTime];
        }
        if ($endTime != '') {
            $where[] = ['result.update_time', '<=', $endTime];
        }

        $riskScreeningModel = new RiskScreeningModel();
        $data               = $riskScreeningModel->riskScreeningList($raw, $where, $this->userInfo['relOutpatientId'], $page, $pageSize);
        $array              = $data->toArray();
        $res                = $array['data'];

        $total = $riskScreeningModel->countRiskScreeningList($raw, $where, $this->userInfo['relOutpatientId']);
        $page  = getPage($array['current_page'], $array['per_page'], $total[0]['total']);

        if ( !empty($res)) {
            $birthService = new BirthService();
            $model        = new Weixin();
            foreach ($res as $item => $value) {
                $res[$item]['age'] = birthday($value['birthDate'], '-');
                // 根据末次生理期算出孕周，预产期
                $gestationalWeek               = gestationalWeek($value['lastMenstrual']);
                $res[$item]['gestationalWeek'] = $gestationalWeek;
                $res[$item]['bmi']             = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);

                $birthService->initConsumerBirth($value['consumerId'], $value['pregnancyState'], $value['lastMenstrual'], $model);
            }
        }

        self::returnMsg(200, ['page' => $page, 'data' => $res]);
    }

    /**
     * 方法描述 查询高危因素筛查信息
     *
     * @param Request $request
     * @param WeightService $weightService
     * @param WeightService $weightService
     * @author   zhd
     * @date 2021-04-03 14:53:30
     */
    public function getRiskScreeningInfoByDoctor(Request $request, WeightService $weightService, RiskScreeningService $riskScreeningService)
    {

        $consumerId = $request->get('consumerId', '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weiXin = new Weixin();
        $count  = $weiXin->countCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0]);
        if ($count == 0) {
            self::returnMsg(5602, [], '该患者未完成高危筛查报告');
        }

        $userInfo = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $hospital = $weiXin->queryCommon('t_hospital', ['id' => $this->userInfo['hospital_id']], 'name');

        /* @var ConsumerWeightModel $lastWeight */
        $lastWeight = $weightService->lastWeight($consumerId, $birthId);

        $nowWeight = !is_null($lastWeight) ? $lastWeight->weight : floatval($userInfo['now_weight']);

        $baseInfo['height']           = floatval($userInfo['height']);
        $baseInfo['pregnancyWeight']  = floatval($userInfo['pregnancy_weight']);
        $baseInfo['nowWeight']        = $nowWeight;
        $baseInfo['bornWeight']       = $userInfo['born_weight'];
        $baseInfo['householdIncome']  = floatval($userInfo['household_income']);
        $baseInfo['birthDate']        = $userInfo['birth_date'];
        $baseInfo['lastMenstrual']    = $userInfo['last_menstrual'];
        $baseInfo['profession']       = $userInfo['profession'];
        $baseInfo['educationalLevel'] = $userInfo['educational_level'];

        $baseInfo['age']             = empty($userInfo['birth_date']) ? '' : birthday($userInfo['birth_date']);
        $baseInfo['gestationalWeek'] = empty($userInfo['last_menstrual']) ? '' : gestationalWeek($userInfo['last_menstrual']);

        $bmi = '';
        if ( !empty($userInfo['height']) && !empty($userInfo['pregnancy_weight'])) {
            $bmi = CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancy_weight']);
        }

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
        $answers = $riskScreeningService->getAnswerList($userInfo['id'], 1, $birthId);

        $bloodSugarModel = new BloodSugarModel();
        $standard        = $bloodSugarModel->selectCommon('t_screening_standard_record',
            ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0],
            'question_code code, answer, value_1 brand, value_2 timeLong, value_3 dose');
        $standardList    = [];
        if ( !empty($standard)) {
            foreach ($standard as $item => $value) {
                $standardList[$value['code']] = $value;
            }
            unset($standard);
        }

        // 查询报告结果信息
        $res                = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0],
            'group_label groupLabel, illness_list illnessList, is_send isSend, update_time updateTime');
        $res['illnessList'] = json_decode($res['illnessList'], TRUE);

        $isEarlyOverWeight        = $riskScreeningService->earlyOverWeight($baseInfo['lastMenstrual'], $nowWeight, $baseInfo['pregnancyWeight']);
        $res['isEarlyOverWeight'] = $isEarlyOverWeight;

        $baseInfo['pregnancy'] = '';
        if ( !empty($baseInfo['lastMenstrual'])) {
            $week                  = getGestationalWeek($baseInfo['lastMenstrual'], $res['updateTime']);
            $week                  = $week == 'mid' ? 'middle' : $week;
            $baseInfo['pregnancy'] = $week;
        }

        $data = [
            'baseInfo'     => $baseInfo,
            'questionList' => $answers,
            'standardList' => $standardList,
            'result'       => $res
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 发送高危筛查报告
     *
     * @param Request $request
     * @name time
     * @author   zhd
     * @date 2021-04-28 13:49:30
     */
    public function sendRiskScreening(Request $request, SignService $signService)
    {

        $consumerId = $request->put("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $consumerInfo = (new InterventionModel())->selectConsumerInfo($consumerId);
        if (empty($consumerInfo) || $consumerInfo == NULL) {
            self::returnMsg(5601);
        }
        $birthId = $request->put('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weiXin = new Weixin();
        $report = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], 'id');
        if ($report) {
            $weiXin->updateCommon('t_risk_screening_result', ['id' => $report['id']], ['is_save' => 1, 'is_send' => 1, 'sender' => $this->userInfo['id']]);
            (new ReportCollectService())->syncReport($consumerId, $report['id'], 'risk', ['isSave' => 1, 'isSend' => 1, 'sender' => $this->userInfo['id']]);
        }

        $array = [
            'first'    => CommonUtil::hideFirstWord($consumerInfo['realName']) . "的营养高危因素筛查报告已生成",
            'keyword1' => $this->userInfo['hospitalName'],
            'keyword2' => '营养高危因素筛查报告',
            'keyword3' => $this->userInfo['outpatientName'] . '医生',
            'keyword4' => date('Y-m-d H:i', time()),
        ];
        $send  = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::RISK_SCREENING_TEMPLATE, $consumerId);

        if ( !empty($send) && $send['messageId'] != '') {
            $signService->operationSign($consumerId, NULL, 3, 0, $send['messageId'], 1);
        }

//        $intervention = new InterventionModel();
//        $res = $intervention->queryDict(Constant::WX_TEMPLATE, 'risk_screening');
//        $messageId = BaseUtil::switchMessageSetting($consumerId, "risk_screening", [], $res['item_value2']);
//
//        $signService->operationSign($consumerId, null, 3, 0, $messageId, 1);
//        (new ReportAnalyzeService())->have($consumerId, $consumerInfo['pregnancyState'], 'risk');

        DoctorOperationService::doctorOperation(
            $consumerInfo,
            $this->userInfo['id'],
            'risk',
            Constant::INSTRUCT_TYPE[$consumerInfo['pregnancyState']]['risk'],
            $this->userInfo['relOutpatientId'],
            1);

        self::returnMsg();
    }


    /**
     * 方法描述 打印高危筛查报告
     *
     * @param Request $request
     * @name time
     * @author   zhd
     * @date 2021-04-28 13:49:30
     */
    public function printRiskScreening(Request $request)
    {

        $consumerId = $request->put("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $consumerInfo = (new InterventionModel())->selectConsumerInfo($consumerId);
        if (empty($consumerInfo) || $consumerInfo == NULL) {
            self::returnMsg(5601);
        }
        $birthId = $request->put('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weiXin = new Weixin();
        $report = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], 'id');
        if ($report) {
            $weiXin->updateCommon('t_risk_screening_result', ['id' => $report['id']], ['is_save' => 1, 'is_print' => 1]);
            (new ReportCollectService())->syncReport($consumerId, $report['id'], 'risk', ['isSave' => 1, 'isPrint' => 1]);

            $weiXin->insertCommon('t_log_print',
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'doctor_id'   => $this->userInfo['id'],
                    'report_type' => Constant::RISK,
                    'report_id'   => $report['id'],
                ]);
        }

        self::returnMsg();
    }
}