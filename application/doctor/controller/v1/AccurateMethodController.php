<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/10/10 14:18
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\service\AccurateMethodService;
use app\common\service\DoctorOperationService;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\QuestionnaireService;
use app\common\service\SignService;
use app\common\service\StandardRecordService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\consumer\service\ReportCollectService;
use app\doctor\model\AccurateMethodModel;
use app\doctor\model\InterventionModel;
use app\doctor\repo\WxConsumerInfoRepo;
use app\doctor\validate\AccurateValidate;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\SequenceUtil;
use think\Request;

class AccurateMethodController extends UserInfoController
{

    /**
     * 方法描述 获取精准法报告信息
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-10-10 14:20:30
     */
    public function queryAccurateReportInfo(Request $request)
    {

        $startDate  = $request->get("startDate", '');
        $endDate    = $request->get("endDate", '');
        $consumerId = $request->get("consumerId", '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        // 计算最近的饮食的开始时间和结束时间
        if ($startDate == '' && $endDate == '') {
            $accurateMethodModel = new AccurateMethodModel();
            $continuous          = $accurateMethodModel->queryRecordDate($consumerId, $birthId);
            if (empty($continuous)) {
                self::returnMsg(6401, [], '暂没有符合分析的数据');
            } else {
                $endDate   = $continuous[0]['recordDate'];
                $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
                if (isset($continuous[1]) && $yesterday == $continuous[1]['recordDate']) {

                    $beforeYesterday = date('Y-m-d', strtotime('-2 day', strtotime($endDate)));
                    if (isset($continuous[2]) && $beforeYesterday == $continuous[2]['recordDate']) {
                        $startDate = $continuous[2]['recordDate'];
                    } else {
                        $startDate = $continuous[1]['recordDate'];
                    }
                } else {
                    $startDate = $continuous[0]['recordDate'];
                }
            }
        }

        $result = [];

        // 取医生的医院信息，科室信息返回数据
        $hospitalName = model('Weixin')->queryCommon(
            't_hospital',
            ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
            'name hospitalName'
        );

        // 用户信息
        $consumerInfoArray = [
            'realName'           => $consumerInfo['realName'],
            'age'                => birthday($consumerInfo['birthDate']),
            'profession'         => $consumerInfo['profession'],
            'height'             => $consumerInfo['height'],
            'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
            'bmi'                => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1),
            'gestationalWeek'    => gestationalWeek($consumerInfo['lastMenstrual']),
            'outpatientName'     => $this->userInfo['outpatientName'],
            'hospitalName'       => $hospitalName['hospitalName'],
            'births'             => $consumerInfo['births'],
            'registrationNumber' => $consumerInfo['registrationNumber'],
        ];

        $result['consumerInfo'] = $consumerInfoArray;

        // 查询摄入热卡
        $bloodSugarModel = new BloodSugarModel();
        $kcalInfo        = $bloodSugarModel->selectCommon('t_user_kcal_summary',
            [
                ['consumer_id', '=', $consumerId],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0],
                ['record_date', '>=', $startDate],
                ['record_date', '<=', $endDate],
            ],
            'record_date recordDate, round(breakfast_kcal) breakfastKcal, round(breakfast_plus_kcal) breakfastPlusKcal, round(lunch_kcal) lunchKcal, round(lunch_plus_kcal) lunchPlusKcal, 
        round(dinner_kcal) dinnerKcal, round(dinner_plus_kcal) dinnerPlusKcal, round(total_kcal) totalKcal, round(target_kcal) targetKcal'
        );

        $result['food'] = [];
        if ( !empty($kcalInfo)) {
            foreach ($kcalInfo as $item => $value) {
                $result['food'][$value['recordDate']]['kcalInfo'] = $value;
            }

            $result['report'] = (new AccurateMethodService())->calculate($consumerId, $startDate, $endDate, $consumerInfo['lastMenstrual'], $kcalInfo, $birthId);
            // 处理其他营养素摄入为N/A时不显示文案
            if ( !empty($result['report']['otherNutrients'])) {
                foreach ($result['report']['otherNutrients'] as $item => $value) {
                    if (in_array($item, Constant::NA_VALUE_ACCURATE) && $value['intake'] == '0.00') {
                        $otherNutrients[$item]['intake'] = Constant::NA;
                    }
                }
            }

            if (isset($result['food']) && !empty($result['food'])) {
                foreach ($result['food'] as $item => $value) {
                    if (isset($result['report']['dateComplete'][$item])) {
                        $result['food'][$item]['isComplete'] = $result['report']['dateComplete'][$item];
                    } else {
                        $result['food'][$item]['isComplete'] = 0;
                    }
                }
            }

            unset($result['report']['dateComplete']);
        }

        // 将饮食加入其中
        $bloodSugarModel = new BloodSugarModel();
        $standard        = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $endDate],
            ['dict.code', '=', 'standard_food_unit'],
        ];
        $standardFood    = $bloodSugarModel->selectStandardFoodForPlus($standard);

        // 2. 查询营养补充剂信息
        $nutritionAgent = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $endDate],
            ['dict.code', '=', 'nutrition_agent_unit'],
        ];
        $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($nutritionAgent);
        $foodRecord     = array_merge($standardFood, $nutritionAgent);

        if ( !empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $result['food'][$value['recordDate']][$value['indicatorCode']][] = $value;
            }
        }

        ksort($result['food']);

        $result['startDate'] = $startDate;
        $result['endDate']   = $endDate;

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 生成精准报告
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-10-10 17:14:30
     */
    public function saveAccurateReport(Request $request, StandardRecordService $standardRecordService)
    {

        $param = $request->post();

        $accurateValidate = new AccurateValidate();
        if ( !$accurateValidate->scene('scene')->check($param)) {
            self::returnMsg(4400, [], $accurateValidate->getError());
        }

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($param['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $weiXin  = new Weixin();
        $birthId = ( !empty($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);

        if ( !isset($param['reportId']) || $param['reportId'] == NULL) {

            $week = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
            $week = $week == 'mid' ? 'middle' : $week;

            $res = (new AccurateMethodService())->calculate($param['consumerId'], $param['reportStartDate'], $param['reportEndDate'], $consumerInfo['lastMenstrual'], [], $birthId);

            if ( !empty($param['nutritionAdvice'])) {
                $list = [];
                foreach ($param['nutritionAdvice'] as $item => $value) {
                    if ($value != '') {
                        array_push($list, $value);
                    }
                }

                $param['nutritionAdvice'] = $list;
            }

            $save = [
                'consumer_id'                => $param['consumerId'],
                'delivery_id'                => $birthId,
                'report_start_date'          => $param['reportStartDate'],
                'report_end_date'            => $param['reportEndDate'],
                'total_kcal'                 => $res['totalKcal'],
                'target_kcal'                => $res['targetKcal'],
                'd_cho'                      => $res['dayNutrientIntake']['cho'],
                'd_protein'                  => $res['dayNutrientIntake']['protein'],
                'd_fat'                      => $res['dayNutrientIntake']['fat'],
                'r_cho'                      => $res['recommended']['cho'],
                'r_protein'                  => $res['recommended']['protein'],
                'r_fat'                      => $res['recommended']['fat'],
                'current_intake_cho'         => round($res['currentIntake']['cho'], 2),
                'current_intake_protein'     => round($res['currentIntake']['protein'], 2),
                'current_intake_fat'         => round($res['currentIntake']['fat'], 2),
                'recommended_intake_cho'     => $res['recommendedIntake']['cho'],
                'recommended_intake_protein' => $res['recommendedIntake']['protein'],
                'recommended_intake_fat'     => $res['recommendedIntake']['fat'],
                'other_nutrients'            => json_encode($res['otherNutrients']),
                'current_gestational_week'   => gestationalWeek($consumerInfo['lastMenstrual']),
                'doctor_advice'              => $param['doctorAdvice'],
                'is_save'                    => 1,
                'saver'                      => $this->userInfo['id'],
                'current_births'             => $consumerInfo['births'],
                'current_group'              => $consumerInfo['groupLabel'],
                'during_pregnancy'           => $week,
                'edition_record'             => 1,
                'channel_type'               => isset($param['channelType']) && $param['channelType'] != NULL ? $param['channelType'] : 0
            ];

            if (isset($param['resultAndAdvice'])) {
                $save['result_advice'] = json_encode($param['resultAndAdvice'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($param['nutritionAdvice'])) {
                $save['nutrition_advice'] = json_encode($param['nutritionAdvice'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($param['lifeAdvice'])) {
                $save['life_advice'] = json_encode($param['lifeAdvice'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($param['sportAdvice'])) {
                $save['sport_advice'] = json_encode($param['sportAdvice'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($param['weightAdvice'])) {
                $save['weight_advice'] = json_encode($param['weightAdvice'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($param['recipe'])) {
                if (is_array($param['recipe']) && isset($param['recipe'][0])) {
                    $save['recipe'] = json_encode($param['recipe'][0], JSON_UNESCAPED_UNICODE);
                } else {
                    $save['recipe'] = json_encode($param['recipe'], JSON_UNESCAPED_UNICODE);
                }
            }
            if (isset($param['kcal']) && $param['kcal'] != '') {
                $save['recipe_kcal'] = $param['kcal'];
            }
            if (isset($param['isHiddenRecipe'])) {
                $save['is_hidden_recipe'] = $param['isHiddenRecipe'];
            }
            if (isset($param['recipeCategory'])) {
                $save['recipe_category'] = $param['recipeCategory'];
            }
            if (isset($param['everyMeals'])) {
                $save['every_meals'] = json_encode($param['everyMeals'], JSON_UNESCAPED_UNICODE);
            }

            $consumer                = new WxConsumerInfoModel();
            $consumer->id            = $param['consumerId'];
            $resultTxt               = $standardRecordService->resultTxt($consumerInfo, $consumer);
            $save['evaluate_result'] = json_encode($resultTxt, JSON_UNESCAPED_UNICODE);

            $reportId = $weiXin->insertCommon('t_food_accurate', $save);
            (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'accurate', ['isSave' => $save['is_save']], ['saver' => $this->userInfo['id']]);

        } else {
            $reportId = $param['reportId'];
        }

        switch ($param['type']) {
            // 打印报告
            case 2:
                $weiXin->updateCommon('t_food_accurate', ['id' => $reportId, 'is_delete' => 0], ['is_print' => 1]);
                (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'accurate', ['isPrint' => 1]);
                $weiXin->insertCommon('t_log_print',
                    [
                        'consumer_id' => $param['consumerId'],
                        'delivery_id' => $birthId,
                        'doctor_id'   => $this->userInfo['id'],
                        'report_type' => Constant::ACCURATE,
                        'report_id'   => $reportId,
                    ]);
                break;

            // 发送报告
            case 3:
                $weiXin->updateCommon('t_food_accurate', ['id' => $reportId, 'is_delete' => 0], ['is_send' => 1, 'sender' => $this->userInfo['id']]);
                (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'accurate', ['isSend' => 1, 'sender' => $this->userInfo['id']]);

                $array = [
                    'first'    => CommonUtil::hideFirstWord($consumerInfo['realName']) . "的膳食指导报告已生成",
                    'keyword1' => $this->userInfo['hospitalName'],
                    'keyword2' => '24小时膳食回顾法调查报告',
                    'keyword3' => $this->userInfo['outpatientName'] . '医生',
                    'keyword4' => date('Y-m-d H:i', time()),
                ];
                $send  = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::ACCURATE_TEMPLATE, $param['consumerId'], $reportId);

                if ( !empty($send) && $send['messageId'] != '') {
                    $signService = new SignService();
                    $signService->operationSign($param['consumerId'], $reportId, 6, 0, $send['messageId']);
                }

                break;
        }

        DoctorOperationService::doctorOperation(
            $consumerInfo,
            $this->userInfo['id'],
            'accurate',
            Constant::INSTRUCT_TYPE[$consumerInfo['pregnancyState']]['accurate'],
            $this->userInfo['relOutpatientId'],
            1);

        self::returnMsg(200, ['reportId' => $reportId]);
    }

    /**
     * 方法描述 获取已生成的报告的信息
     *
     * @param Request $request
     * @name time
     * @return array
     * @author   zhd
     * @date 2020-10-12 10:38:30
     */
    public function getAccurateReportInfo(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $reportId   = $request->get("reportId", '');

        if ($consumerId == '' || $reportId == '') {
            self::returnMsg(4400);
        }

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $result = [];

        // 取医生的医院信息，科室信息返回数据
        $hospitalName = model('Weixin')->queryCommon(
            't_hospital',
            ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
            'name hospitalName'
        );

        // 用户信息
        $consumerInfo = [
            'realName'           => $consumerInfo['realName'],
            'birthDate'          => $consumerInfo['birthDate'],
            // 'age' => birthday($consumerInfo['birthDate']),
            'profession'         => $consumerInfo['profession'],
            'height'             => $consumerInfo['height'],
            'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
            'bmi'                => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1),
            'outpatientName'     => $this->userInfo['outpatientName'],
            'hospitalName'       => $hospitalName['hospitalName'],
            'births'             => $consumerInfo['births'],
            'registrationNumber' => $consumerInfo['registrationNumber']
        ];

        // 报告信息
        $weiXin = new Weixin();
        $res    = $weiXin->queryCommon('t_food_accurate', ['is_delete' => 0, 'id' => $reportId, 'consumer_id' => $consumerId], '*');

        if (empty($res)) {
            self::returnMsg(4400, [], '报告信息不存在');
        }

        $consumerInfo['age'] = birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', strtotime($res['create_time'])));

        if ($res['report_start_date'] == $res['report_end_date']) {
            $reportDate = date('Y/m/d', strtotime($res['report_start_date']));
        } else {
            $reportDate = date('Y/m/d', strtotime($res['report_start_date'])) . '~' . date('Y/m/d', strtotime($res['report_end_date']));
        }

        $otherNutrients = json_decode($res['other_nutrients'], TRUE);
        // 处理其他营养素摄入为N/A时不显示文案
        if ( !empty($otherNutrients)) {
            foreach ($otherNutrients as $item => $value) {
                if (in_array($item, Constant::NA_VALUE_ACCURATE) && $value['intake'] == '0.00') {
                    $otherNutrients[$item]['intake'] = Constant::NA;
                }
            }
        }

        $prefix = '24/72h膳食回顾报告';
        $report = [
            'totalKcal'         => round($res['total_kcal']),
            'targetKcal'        => $res['target_kcal'],
            'dayNutrientIntake' => ['cho' => $res['d_cho'], 'protein' => $res['d_protein'], 'fat' => $res['d_fat']],
            'recommended'       => ['cho' => $res['r_cho'], 'protein' => $res['r_protein'], 'fat' => $res['r_fat']],
            'currentIntake'     => ['cho' => $res['current_intake_cho'], 'protein' => $res['current_intake_protein'], 'fat' => $res['current_intake_fat']],
            'recommendedIntake' => ['cho' => $res['recommended_intake_cho'], 'protein' => $res['recommended_intake_protein'], 'fat' => $res['recommended_intake_fat']],
            'otherNutrients'    => $otherNutrients,
            'doctorAdvice'      => $res['doctor_advice'],
            'reportName'        => $prefix . $reportDate,
            'reportCreateDate'  => date('Y/m/d', strtotime($res['create_time'])),
            'isSend'            => $res['is_send'],
            'isPrint'           => $res['is_print'],
            'isSave'            => $res['is_save']
        ];

        $result['reportDate'] = $reportDate;

        $consumerInfo['gestationalWeek'] = $res['current_gestational_week'];
        if ($res['current_births'] != NULL) {
            $consumerInfo['births'] = $res['current_births'];
        }

        $consumerInfo['groupLabel']      = $res['current_group'];
        $consumerInfo['duringPregnancy'] = $res['during_pregnancy'];

        $result['consumerInfo'] = $consumerInfo;
        $result['report']       = $report;

        // 查询这几天的饮食记录
        $bloodSugarModel = new BloodSugarModel();
        $standard        = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $res['report_start_date']],
            ['result.record_date', '<=', $res['report_end_date']],
            ['dict.code', '=', 'standard_food_unit'],
        ];
        $standardFood    = $bloodSugarModel->selectStandardFoodForPlus($standard);

        // 2. 查询营养补充剂信息
        $nutritionAgent = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $res['report_start_date']],
            ['result.record_date', '<=', $res['report_end_date']],
            ['dict.code', '=', 'nutrition_agent_unit'],
        ];
        $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($nutritionAgent);
        $foodRecord     = array_merge($standardFood, $nutritionAgent);

        // 查询摄入热卡
        $bloodSugarModel = new BloodSugarModel();
        $kcalInfo        = $bloodSugarModel->selectCommon('t_user_kcal_summary',
            [
                ['consumer_id', '=', $consumerId],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0],
                ['record_date', '>=', $res['report_start_date']],
                ['record_date', '<=', $res['report_end_date']],
            ],
            'record_date recordDate, round(breakfast_kcal) breakfastKcal, round(breakfast_plus_kcal) breakfastPlusKcal, round(lunch_kcal) lunchKcal, round(lunch_plus_kcal) lunchPlusKcal, 
        round(dinner_kcal) dinnerKcal, round(dinner_plus_kcal) dinnerPlusKcal, round(total_kcal) totalKcal, round(target_kcal) targetKcal'
        );

        if ( !empty($kcalInfo)) {
            foreach ($kcalInfo as $item => $value) {
                $result['food'][$value['recordDate']]['kcalInfo'] = $value;
            }
        }

        if ( !empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                // TODo
                $result['food'][$value['recordDate']][$value['indicatorCode']][] = $value;
            }
        }

        ksort($result['food']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询精准报告列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-10-13 11:44:30
     */
    public function getAccurateReportListForDoctor(Request $request)
    {

        $consumerId  = $request->get('consumerId', '');
        $channelType = $request->get('channelType', 0);

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $page     = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);
        $birthId  = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $where = [];
        if ($channelType != '') {
            $where['accurate.channel_type'] = $channelType;
        }

        $accurateMethodModel = new AccurateMethodModel();
        $prefix              = '24/72h膳食回顾报告';
        $result              = $accurateMethodModel->getAccurateReportList($consumerId, $prefix, $where, $page, $pageSize, $birthId);

        self::returnMsg(200, $result);
    }

    public function calculate($consumerId, $startDate, $endDate, $lastMenstrual, $summary = [])
    {
        $bloodSugarModel = new BloodSugarModel();

        $birthId = findConsumerLastDeliveryId($consumerId);
        if ($summary == []) {
            $summary = $bloodSugarModel->selectCommon('t_user_kcal_summary',
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['is_delete', '=', 0],
                    ['record_date', '>=', $startDate],
                    ['record_date', '<=', $endDate],
                ],
                'record_date recordDate, round(breakfast_kcal) breakfastKcal, round(breakfast_plus_kcal) breakfastPlusKcal, round(lunch_kcal) lunchKcal, round(lunch_plus_kcal) lunchPlusKcal, 
        round(dinner_kcal) dinnerKcal, round(dinner_plus_kcal) dinnerPlusKcal, round(total_kcal) totalKcal, round(target_kcal) targetKcal'
            );
        }

        $nutrient = [
            'totalKcal'         => 0,
            'targetKcal'        => 0,
            'dayNutrientIntake' => [],
            'recommended'       => [],
            'currentIntake'     => [],
            'recommendedIntake' => [],
            'otherNutrients'    => [],
            'isComplete'        => 1,
            'dateComplete'      => [],
        ];
        if ( !empty($summary)) {

            // 计算平均热卡
            $totalKcal  = 0;
            $targetKcal = 0;
            foreach ($summary as $item => $value) {
                $totalKcal  += $value['totalKcal'];
                $targetKcal += $value['targetKcal'];
            }

            $nutrient['totalKcal']  = round($totalKcal / count($summary));
            $nutrient['targetKcal'] = round($targetKcal / count($summary));

            // 判断所选天中数据是否全部齐全
            $flag = 0;
            foreach ($summary as $item => $value) {
                if (($value['breakfastKcal'] == NULL && $value['lunchKcal'] == NULL) || ($value['breakfastKcal'] == NULL && $value['dinnerKcal'] == NULL)
                    || ($value['lunchKcal'] == NULL && $value['dinnerKcal'] == NULL)) {

                    $flag                                           = 1;
                    $nutrient['dateComplete'][$value['recordDate']] = 0;
                } else {
                    $nutrient['dateComplete'][$value['recordDate']] = 1;
                }
            }

            if ($flag == 1) {
                $nutrient['isComplete'] = 0;

                return $nutrient;
            }

        } else {
            return $nutrient;
        }

        // 计算三大供热比
        if ($nutrient['totalKcal'] != 0) {
            $dayNutrient = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate, $birthId);

            $totalKcal                     = ($dayNutrient['cho'] * 4) + ($dayNutrient['protein'] * 4) + ($dayNutrient['fat'] * 9);
            $dayNutrientIntake['cho']      = round(($dayNutrient['cho'] * 4) / $totalKcal * 100);
            $dayNutrientIntake['protein']  = round(($dayNutrient['protein'] * 4) / $totalKcal * 100);
            $dayNutrientIntake['fat']      = round(($dayNutrient['fat'] * 9) / $totalKcal * 100);
            $nutrient['dayNutrientIntake'] = $dayNutrientIntake;

            $nutrient['recommended'] = [
                'cho'     => config('nutrition.recommended')['cho'],
                'protein' => config('nutrition.recommended')['protein'],
                'fat'     => config('nutrition.recommended')['fat']
            ];

            // 当前摄入值
            $nutrient['currentIntake'] = ['cho' => round($dayNutrient['cho']) . 'g', 'protein' => round($dayNutrient['protein']) . 'g', 'fat' => round($dayNutrient['fat']) . 'g'];

            $gestationalWeek = getGestationalWeek($lastMenstrual, date('Y-m-d', time()));
            // 推荐摄入值
            $nutrient['recommendedIntake'] = [
                'cho'     => config('nutrition.recommendedIntake')['cho'],
                'protein' => config('nutrition.recommendedIntake')['protein'][$gestationalWeek],
                'fat'     => config('nutrition.recommendedIntake')['fat'],
            ];
        }

        // 其他营养元素摄入
        $other          = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate, $birthId);
        $nutrientIntake = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate, $birthId);

        $startGestationalWeek = getGestationalWeek($lastMenstrual, $startDate);
        $endGestationalWeek   = getGestationalWeek($lastMenstrual, $endDate);

        // 计算两个日期之前相差的天数
        $difference = 1;
        if ($startDate != $endDate) {
            $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
        }

        foreach ($other as $item => $value) {
            if ($startGestationalWeek != $endGestationalWeek) {
                $recommend      = (config('nutrition.' . $item)['pregnant'][$startGestationalWeek] + config('nutrition.' . $item)['pregnant'][$endGestationalWeek]) / 2;
                $recommendValue = (config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek] + config('nutrition.' . $item)['pregnant_value'][$endGestationalWeek]) / 2;
            } else {
                $recommend      = config('nutrition.' . $item)['pregnant'][$startGestationalWeek];
                $recommendValue = config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek];
            }
            $nutrient['otherNutrients'][$item] = [
                'intake'           => sprintf("%.1f", ($other[$item] + $nutrientIntake[$item]) / $difference),
                'recommended'      => $recommend,
                'maxIntake'        => config('nutrition.' . $item)['max_intake'],
                'chineseName'      => config('nutrition.' . $item)['chinese_name'],
                'unit'             => config('nutrition.' . $item)['unit'],
                'recommendedValue' => $recommendValue,
            ];
        }

        return $nutrient;
    }

    /**
     * 方法描述 精准日历
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @return array
     * @author   zhd
     * @date 2020-10-21 11::32:30
     */
    public function accurateCalendarDoctor(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $date       = $request->get("date", date('Y-m-d', time()));

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $date    = date('Y-m', strtotime($date));
        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $accurateMethodModel = new AccurateMethodModel();
        // 查询饮食记录的日期
        $dateList = $accurateMethodModel->queryRecordDateMonth($consumerId, $date, $birthId);

        $foodRecord = [];
        if ( !empty($dateList)) {
            foreach ($dateList as $item => $value) {
                $foodRecord[$value['recordDate']] = 2;
            }
        }

        // 先查询记录六餐记录的日期
        $continuousDate = $accurateMethodModel->queryContinuousDate($consumerId, $date, $birthId);
        if ( !empty($continuousDate)) {
            foreach ($continuousDate as $item => $value) {
                $foodRecord[$value['recordDate']] = 1;
            }
        }

        $beginDate    = date('Y-m-01', strtotime($date));
        $endDate      = date('Y-m-d', strtotime("$beginDate +1 month -1 day"));
        $timeSequence = SequenceUtil::timeSequence($beginDate, $endDate, 3);

        if ( !empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $timeSequence[$item] = $value;
            }
        }

        self::returnMsg(200, $timeSequence);
    }

    /**
     * 方法描述 精准法详情(报告集合页)
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-11-23 11:15:30
     * @name time
     */
    public function accurateInfo(Request $request)
    {

        $startDate   = $request->get("startDate", '');
        $endDate     = $request->get("endDate", '');
        $consumerId  = $request->get("consumerId", '');
        $reportId    = $request->get("reportId", '');
        $channelType = $request->get("channelType", '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        // 计算最近的饮食的开始时间和结束时间
        $accurateMethodModel = new AccurateMethodModel();
        $birthId             = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $weiXin = new Weixin();

        if ($reportId != '') {
            $res = $weiXin->queryCommon('t_food_accurate', ['is_delete' => 0, 'id' => $reportId, 'consumer_id' => $consumerId], '*');
            if (empty($res)) {
                self::returnMsg(4400, '报告信息未找到');
            }

            $startDate = $res['report_start_date'];
            $endDate   = $res['report_end_date'];
        }

        if ($reportId == '' && $startDate == '' && $endDate == '') {
            $continuous = $accurateMethodModel->queryRecordDate($consumerId, $birthId);
            if (empty($continuous)) {
                self::returnMsg(6401, [], '暂没有符合分析的数据');
            } else {
                $endDate   = $continuous[0]['recordDate'];
                $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
                if (isset($continuous[1]) && $yesterday == $continuous[1]['recordDate']) {

                    $beforeYesterday = date('Y-m-d', strtotime('-2 day', strtotime($endDate)));
                    if (isset($continuous[2]) && $beforeYesterday == $continuous[2]['recordDate']) {
                        $startDate = $continuous[2]['recordDate'];
                    } else {
                        $startDate = $continuous[1]['recordDate'];
                    }
                } else {
                    $startDate = $continuous[0]['recordDate'];
                }
            }
        }

        $result = [];

        // 取医生的医院信息，科室信息返回数据
        $hospitalName = model('Weixin')->queryCommon(
            't_hospital',
            ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
            'name hospitalName'
        );

        // 用户信息
        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);

        $week = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
        $week = $week == 'mid' ? 'middle' : $week;

        $week = $reportId != NULL ? $res['during_pregnancy'] : $week;

        $consumerInfoArray = [
            'realName'           => $consumerInfo['realName'],
            'age'                => $reportId != '' ? birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', strtotime($res['create_time']))) : birthday($consumerInfo['birthDate']),
            'profession'         => $consumerInfo['profession'],
            'height'             => $consumerInfo['height'],
            'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
            'bmi'                => $bmi,
            'gestationalWeek'    => $reportId != '' ? $res['current_gestational_week'] : gestationalWeek($consumerInfo['lastMenstrual']),
            'outpatientName'     => $this->userInfo['outpatientName'],
            'hospitalName'       => $hospitalName['hospitalName'],
            'births'             => $reportId != '' ? $res['current_births'] : $consumerInfo['births'],
            'registrationNumber' => $consumerInfo['registrationNumber'],
            'groupLabel'         => $reportId != '' ? $res['current_group'] : $consumerInfo['groupLabel'],
        ];

        // 1 查询用户信息
        $result['userInfo'] = $consumerInfoArray;

        // 查询摄入热卡
        $bloodSugarModel = new BloodSugarModel();
        $kcalInfo        = $bloodSugarModel->selectCommon('t_user_kcal_summary',
            [
                ['consumer_id', '=', $consumerId],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0],
                ['record_date', '>=', $startDate],
                ['record_date', '<=', $endDate],
            ],
            'record_date recordDate, round(breakfast_kcal) breakfastKcal, round(breakfast_plus_kcal) breakfastPlusKcal, round(lunch_kcal) lunchKcal, round(lunch_plus_kcal) lunchPlusKcal, 
round(dinner_kcal) dinnerKcal, round(dinner_plus_kcal) dinnerPlusKcal, round(total_kcal) totalKcal, round(target_kcal) targetKcal'
        );

        $food   = [];
        $report = [];

        if ( !empty($kcalInfo)) {
            foreach ($kcalInfo as $item => $value) {
                $food[$value['recordDate']]['kcalInfo'] = $value;
            }

            $report = (new AccurateMethodService())->calculate($consumerId, $startDate, $endDate, $consumerInfo['lastMenstrual'], $kcalInfo, $birthId);

            if (isset($food) && !empty($food)) {
                foreach ($food as $item => $value) {
                    if (isset($report['dateComplete'][$item])) {
                        $food[$item]['isComplete'] = $report['dateComplete'][$item];
                    } else {
                        $food[$item]['isComplete'] = 0;
                    }
                }
            }

            unset($report['dateComplete']);
        }

        $bloodSugarModel = new BloodSugarModel();

        if ($reportId != '') {
            $otherArray                  = json_decode($res['other_nutrients'], TRUE);
            $report['otherNutrients']    = (new AccurateMethodService())->addNutrientValue($otherArray, $consumerId, $startDate, $endDate, $birthId);
            $report['currentIntake']     = ['cho' => $res['current_intake_cho'], 'protein' => $res['current_intake_protein'], 'fat' => $res['current_intake_fat']];
            $report['dayNutrientIntake'] = ['cho' => $res['d_cho'], 'protein' => $res['d_protein'], 'fat' => $res['d_fat']];
            $report['totalKcal']         = $res['total_kcal'];
            $report['targetKcal']        = $res['target_kcal'];
            $report['recommendedIntake'] = ['cho' => $res['recommended_intake_cho'], 'protein' => $res['recommended_intake_protein'], 'fat' => $res['recommended_intake_fat']];
            $report['recommended']       = ['cho' => $res['r_cho'], 'protein' => $res['r_protein'], 'fat' => $res['r_fat']];
        }

        $report['isSave']         = $reportId != '' ? $res['is_save'] : 0;
        $report['isSend']         = $reportId != '' ? $res['is_send'] : 0;
        $report['isHiddenRecipe'] = $reportId != '' ? $res['is_hidden_recipe'] : 0;
        $report['recipeCategory'] = $reportId != '' ? $res['recipe_category'] : '';
        $report['channelType']    = $reportId != '' ? $res['channel_type'] : 0;

        // 将饮食加入其中
        $standard     = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $endDate],
            ['dict.code', '=', 'standard_food_unit'],
        ];
        $standardFood = $bloodSugarModel->selectStandardFoodForPlus($standard);

        // 2. 查询营养补充剂信息
        $nutritionAgent = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $endDate],
            ['dict.code', '=', 'nutrition_agent_unit'],
        ];
        $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($nutritionAgent);

        $no           = [
            ['record_date', '>=', $startDate],
            ['record_date', '<=', $endDate],
            ['consumer_id', '=', $consumerId],
            ['delivery_id', '=', $birthId],
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
            ['extra_type', '=', 1]
        ];
        $noRecord     = $bloodSugarModel->selectCommon('t_user_record_result', $no, "record_type recordType, id resultId, record_date recordDate");
        $noRecordList = [];
        if ( !empty($noRecord)) {
            foreach ($noRecord as $i => $v) {
                $enter = ['recordKey' => '未食用任何食物', 'resultId' => $v['resultId'], 'recordDate' => $v['recordDate'], 'kcal' => 0, 'indicatorCode' => $v['recordType']];
                array_push($noRecordList, $enter);
            }
        }

        $foodRecord = array_merge($standardFood, $nutritionAgent, $noRecordList);

        if ( !empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $food[$value['recordDate']][$value['indicatorCode']][] = $value;
            }
        }
        ksort($food);

        $result['reportResult']['food']   = $food;
        $report['duringPregnancy']        = $reportId != '' ? $res['during_pregnancy'] : $week;
        $result['accurateInfo']['report'] = $report;

        $result['accurateInfo']['startDate'] = $startDate;
        $result['accurateInfo']['endDate']   = $endDate;

        $standardRecordService = new StandardRecordService();

        // 1.2 将结果小结加入到结果中
        if ($reportId != '') {
            $result['accurateInfo']['resultAndAdvice'] = json_decode($res['result_advice'], TRUE);
            $proportion                                = $result['accurateInfo']['resultAndAdvice']['nutrients']['proportion'];
            if ( !is_array($proportion) || isset($proportion['result'])) {
                unset($result['accurateInfo']['resultAndAdvice']['nutrients']['proportion']);
                $result['accurateInfo']['resultAndAdvice']['nutrients']['proportion'][] = $proportion;
            }
        } else {
            $weekLocal                                 = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
            $resultAndAdvice                           = (new AccurateMethodService())->accurateAnalysis($report['otherNutrients'], $report['currentIntake'], $report['dayNutrientIntake'], $weekLocal, $channelType);
            $result['accurateInfo']['resultAndAdvice'] = $resultAndAdvice;
        }

        // 处理其他营养素摄入为N/A时不显示文案
        if ( !empty($result['accurateInfo']['report']['otherNutrients'])) {
            foreach ($result['accurateInfo']['report']['otherNutrients'] as $item => $value) {
                if (in_array($item, Constant::RESULT_NA_ADVICE) && $value['intake'] == '0.00') {
                    unset($result['accurateInfo']['resultAndAdvice']['other'][$item]);
                }

                if (in_array($item, Constant::NA_VALUE_ACCURATE) && $value['intake'] == '0.00') {
                    $result['accurateInfo']['report']['otherNutrients'][$item]['intake'] = Constant::NA;
                }
            }
        }

        // 4、健康指导
        $healthGuide = [];

        // 2.1 加入孕期生活方式及身体活动评估
        if ($reportId != '') {
            $sportAdvice = json_decode($res['sport_advice'], TRUE);

            if ($res['standard_record'] == '') {
                $result['lifeAndSport'] = $standardRecordService->getLastLifeAndSport($consumerId, $birthId);
                if ( !empty($sportAdvice) && isset($sportAdvice['reach'])) {
                    $result['lifeAndSport']['sport']['reach'] = $sportAdvice['reach'];
                } else {
                    $result['lifeAndSport']['sport']['reach'] = '';
                }

                $weiXin->updateCommon('t_food_accurate', ['id' => $reportId], ['standard_record' => json_encode($result['lifeAndSport'], JSON_UNESCAPED_UNICODE)]);
            } else {
                $result['lifeAndSport'] = json_decode($res['standard_record'], TRUE);
            }

            $healthGuide['sportAdvice'] = $sportAdvice;
            $healthGuide['lifeAdvice']  = json_decode($res['life_advice'], TRUE);

        } else {
            $result['lifeAndSport'] = $standardRecordService->getLastLifeAndSport($consumerId, $birthId);
            if (isset($result['lifeAndSport']['life']) && !empty($result['lifeAndSport']['life'])) {
                // 4.3 生活方式
                $lifeAdvice                = $standardRecordService->getStandardInfoResultByOp($result['lifeAndSport']['life'][0]['operationToken'], $consumerId, 1, $birthId);
                $healthGuide['lifeAdvice'] = $lifeAdvice;

                // 4.4 运动方式
                $sportAdvice = StandardRecordService::conclusion($result['lifeAndSport']['sport']['sportList'],
                    $week == 'early' ? 'early' : 'middleLate', $consumerId, $consumerInfo['groupLabel'], $birthId);
                if ( !empty($sportAdvice)) {
                    if ($sportAdvice['conclusion'] == Constant::STANDARD_COMPLETE) {
                        $reach = 1;
                    }
                    if ($sportAdvice['conclusion'] == Constant::STANDARD_NOT_COMPLETE) {
                        $reach = 2;
                    }
                    $healthGuide['sportAdvice']               = ['advice' => $sportAdvice, 'reach' => $reach, 'pregnancy' => $week == 'early' ? 'early' : 'middleLate', 'conclusion' => $sportAdvice['conclusion']];
                    $result['lifeAndSport']['sport']['reach'] = $reach;
                }
            } else {
                $healthGuide['lifeAdvice']  = [];
                $healthGuide['sportAdvice'] = [];
            }
        }

        // 查询孕妇信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        // 3 加入体重信息
        $reportDate = $reportId != '' ? $res['create_time'] : date('Y-m-d', time());

        if ($reportId != '') {
            $consumer->births = $res['current_births'];
        }

        $current                = $reportId != '' ? $res['current_gestational_week'] : '';
        $weightDate             = $standardRecordService->weightReport($consumer, $bmi, $reportDate, 1, splitWeek($current));
        $result['weightReport'] = $weightDate;

        //4.1 获取风险评估结果 或 高危因素筛查结果
        if ($reportId != '') {
            $consumerInfo['groupLabel'] = $res['current_group'];
            if ($res['evaluate_result'] == '') {
                $healthGuide['evaluateResult'] = $standardRecordService->resultTxt($consumerInfo, $consumer);
                $weiXin->updateCommon('t_food_accurate', ['id' => $reportId], ['evaluate_result' => json_encode($healthGuide['evaluateResult'], JSON_UNESCAPED_UNICODE)]);
            } else {
                $healthGuide['evaluateResult'] = json_decode($res['evaluate_result'], TRUE);
            }
        }

        // 4.5 体重建议
        if ($reportId != '') {
            $healthGuide['weightAdvice'] = json_decode($res['weight_advice'], TRUE);

            // 4.2 孕期营养建议
            $healthGuide['nutritionAdvice'] = json_decode($res['nutrition_advice'], TRUE);
        } else {
            $healthGuide['weightAdvice'] = $weightDate['message'];

            // 4.2 孕期营养建议
            $key                            = $week == 'early' ? 'early' : 'midAndLate';
            $healthGuide['nutritionAdvice'] = config('nutrition.nutrition')[$key];
        }

        // 4.6 医嘱
        $healthGuide['doctorAdvice'] = $reportId != '' ? $res['doctor_advice'] : '';

        $result['healthGuide'] = $healthGuide;

        // 加入食谱
        if ($consumerInfo['groupLabel'] != Constant::DISEASE_GROUP) {
            if ($reportId != '') {

                if ($res['recipe'] != '' && $res['recipe_kcal'] == '' && ($res['recipe_category'] == 'system' || $res['recipe_category'] == 'gdm')) {
                    list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], date('Y-m-d', time()));
                    $weiXin->updateCommon('t_food_accurate', ['id' => $reportId], ['recipe' => json_encode($recipe, JSON_UNESCAPED_UNICODE), 'recipe_kcal' => $kcal]);
                    $result['healthGuide']['recipe'] = $recipe;
                    $result['healthGuide']['kcal']   = $kcal;
                } else {
                    $result['healthGuide']['recipe'] = json_decode($res['recipe'], TRUE);
                    $result['healthGuide']['kcal']   = $res['recipe_kcal'];
                }
            } else {

                list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], date('Y-m-d', time()));
                $result['healthGuide']['recipe'] = $recipe;
                $result['healthGuide']['kcal']   = $kcal;
            }
        }

        // 三餐热量分布添加和标准的对比值
        if ($reportId == '' && $channelType == 1) {
            $everyMeals                           = $this->mealIntake($result['reportResult']);
            $result['accurateInfo']['everyMeals'] = $everyMeals;
        }
        if ($reportId != '') {
            $result['accurateInfo']['everyMeals'] = json_decode($res['every_meals'], TRUE);
        }

        $result['accurateInfo']['report']['kcalRange'] = CalculatUtil::kcalRange($consumerInfo['lastMenstrual'], $reportDate, $result['accurateInfo']['report']['totalKcal'], $result['accurateInfo']['report']['targetKcal']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询精准法报告的用户列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-10-21 19:12:30
     * @name time
     */
    public function getAccurateList(Request $request)
    {

        $page      = $request->get("page", 1);
        $pageSize  = $request->get("pageSize", 10);
        $search    = $request->get("search", "");
        $startTime = $request->get("startTime", "");
        $endTime   = $request->get("endTime", "");

        $where = [];
        if ($search != '') {
            $where = [
                ['consumerInfo.real_name', 'like', "%$search%"]
            ];
        }

        $row = [];
        if ($startTime != '') {
            $row[] = ['res.operateTime', '>=', $startTime];
        }
        if ($endTime != '') {
            $row[] = ['res.operateTime', '<=', $endTime];
        }

        $accurateMethodModel = new AccurateMethodModel();
        $list                = $accurateMethodModel->getAccurateList($this->userInfo['hospital_id'], $this->userInfo['department_id'], $where, $row, $page, $pageSize);
        $count               = $accurateMethodModel->countAccurateList($this->userInfo['hospital_id'], $this->userInfo['department_id'], $where, $row);

        $listArray = $list->toArray();
        $listDate  = $listArray['data'];
        if ( !empty($listDate)) {
            foreach ($listDate as $item => $value) {
                // 根据出生日期算出年龄
                $age                    = birthday($value['birthDate'], '-');
                $listDate[$item]['age'] = $age;
                $listDate[$item]['bmi'] = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);
                // 根据末次生理期算出孕周，预产期
                $gestationalWeek                    = gestationalWeek($value['lastMenstrual']);
                $listDate[$item]['gestationalWeek'] = $gestationalWeek;
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $count[0]['count']), 'data' => $listDate]);
    }

    private function mealIntake($foods)
    {
        $food   = $foods['food'];
        $count  = count($food);
        $return = [
            'breakfastKcal'     => 0,
            'breakfastPlusKcal' => 0,
            'lunchKcal'         => 0,
            'lunchPlusKcal'     => 0,
            'dinnerKcal'        => 0,
            'dinnerPlusKcal'    => 0,
            'totalKcal'         => 0,
            'targetKcal'        => 0,
        ];
        foreach ($food as $item => $value) {
            $kcalInfo = $value['kcalInfo'];
            foreach ($kcalInfo as $i => $v) {
                if (isset($return[$i])) {
                    $return[$i] = $return[$i] + $v;
                }
            }
        }

        $proportion = config('bloodsugar.recommend_proportion');
        $mapper     = config('bloodsugar.recommend_mapper');
        $totalKcal  = $return['totalKcal'];
        $targetKcal = $return['targetKcal'];
        unset($return['totalKcal']);
        unset($return['targetKcal']);

        $result = [];
        foreach ($return as $item => $value) {
            $result[$item]['intake'] = round($value / $count);
            if ($totalKcal == 0) {
                $result[$item]['intakeProportion'] = '0%';
            } else {
                $result[$item]['intakeProportion'] = round($value / $totalKcal, 2) * 100 . '%';
            }

            $i                                    = $mapper[$item];
            $start                                = round($targetKcal * $proportion[$i]['value'][0]);
            $end                                  = round($targetKcal * $proportion[$i]['value'][1]);
            $result[$item]['recommendKcal']       = $start . '-' . $end;
            $result[$item]['recommendProportion'] = $proportion[$i]['context'];
            $result[$item]['flag']                = (new AccurateMethodService())->intakeFlag($result[$item]['intake'], $start, $end);
        }

        return $result;
    }

}