<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/10/13 14:00
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\AccurateMethodService;
use app\common\service\QuestionnaireService;
use app\common\service\StandardRecordService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\AccurateMethodModel;
use app\doctor\model\InterventionModel;
use app\doctor\repo\WxConsumerInfoRepo;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use app\utils\SequenceUtil;
use think\Request;

class AccurateMethodController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 查询精准报告列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-10-13 11:44:30
     */
    public function getAccurateReportList(Request $request)
    {

        $userInfo    = $request->userInfo;
        $channelType = $request->get('channelType', 0);
        $birthId     = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $page     = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        $where = ['accurate.is_send' => 1];
        if ($channelType != '') {
            $where['accurate.channel_type'] = $channelType;
        }

        $accurateMethodModel = new AccurateMethodModel();
        $prefix              = '24/72h膳食回顾报告';
        $result              = $accurateMethodModel->getAccurateReportList($userInfo['id'], $prefix, $where, $page, $pageSize, $birthId);

        self::returnMsg(200, $result);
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

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $reportId = $request->get("reportId", '');

        if ($consumerId == '' || $reportId == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $result = [];

        // 用户信息
        $consumerInfo = [
            'realName'           => $consumerInfo['realName'],
            'birthDate'          => $consumerInfo['birthDate'],
            // 'age' => birthday($consumerInfo['birthDate']),
            'profession'         => $consumerInfo['profession'],
            'height'             => $consumerInfo['height'],
            'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
            'bmi'                => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1),
            'births'             => $consumerInfo['births'],
            'registrationNumber' => $userInfo['registration_number']
        ];

        // 报告信息
        $weiXin = new Weixin();
        $res    = $weiXin->queryCommon('t_food_accurate',
            ['is_delete' => 0, 'id' => $reportId, 'consumer_id' => $consumerId, 'delivery_id' => $birthId], '*');

        if (empty($res)) {
            self::returnMsg(4400, [], '报告信息不存在');
        }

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
            'totalKcal'         => $res['total_kcal'],
            'targetKcal'        => $res['target_kcal'],
            'dayNutrientIntake' => ['cho' => $res['d_cho'], 'protein' => $res['d_protein'], 'fat' => $res['d_fat']],
            'recommended'       => ['cho' => $res['r_cho'], 'protein' => $res['r_protein'], 'fat' => $res['r_fat']],
            'currentIntake'     => ['cho' => $res['current_intake_cho'], 'protein' => $res['current_intake_protein'], 'fat' => $res['current_intake_fat']],
            'recommendedIntake' => ['cho' => $res['recommended_intake_cho'], 'protein' => $res['recommended_intake_protein'], 'fat' => $res['recommended_intake_fat']],
            'otherNutrients'    => json_decode($res['other_nutrients'], TRUE),
            'doctorAdvice'      => $res['doctor_advice'],
            'reportName'        => $prefix . $reportDate,
            'reportCreateDate'  => date('Y/m/d', strtotime($res['create_time'])),
            'isSend'            => $res['is_send'],
            'isPrint'           => $res['is_print'],
            'isSave'            => $res['is_save']
        ];

        $consumerInfo['gestationalWeek'] = $res['current_gestational_week'];
        $consumerInfo['age']             = birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', strtotime($res['create_time'])));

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

        if ( !empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $result['food'][$value['recordDate']][$value['indicatorCode']][] = $value;
            }
        }

        // 查询热卡信息
        $kcalInfo = $bloodSugarModel->selectCommon('t_user_kcal_summary',
            [
                ['consumer_id', '=', $userInfo['id']],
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
        ksort($result['food']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 精准法详情(报告集合页)
     *
     * @param $request
     * @name time
     * @return
     * @author   zhd
     * @date 2020-11-26 16:26:30
     */
    public function getAccurateInfo(Request $request)
    {

        $userInfo = $request->userInfo;
        $reportId = $request->get("reportId", '');

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($userInfo['id']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        $birthId = $request->get("deliveryId", '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $weiXin = new Weixin();
        $res    = $weiXin->queryCommon('t_food_accurate',
            ['is_delete' => 0, 'id' => $reportId, 'consumer_id' => $userInfo['id'], 'delivery_id' => $birthId], '*');

        if ( !$res) self::returnMsg(610001, [], '未找到对应的数据信息');

        $startDate = $res['report_start_date'];
        $endDate   = $res['report_end_date'];

        $result = [];

        // 用户信息
        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);

        $consumerInfoArray = [
            'realName'           => $consumerInfo['realName'],
            'age'                => birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', strtotime($res['create_time']))),
            'profession'         => $consumerInfo['profession'],
            'height'             => $consumerInfo['height'],
            'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
            'bmi'                => $bmi,
            'gestationalWeek'    => $res['current_gestational_week'],
            'births'             => $res['current_births'],
            'registrationNumber' => $consumerInfo['registrationNumber'],
            'groupLabel'         => $res['current_group']
        ];

        // 1 查询用户信息
        $result['userInfo'] = $consumerInfoArray;

        // 加入报告信息
        $otherArray               = json_decode($res['other_nutrients'], TRUE);
        $report['otherNutrients'] = (new AccurateMethodService())->addNutrientValue($otherArray, $userInfo['id'], $startDate, $endDate, $birthId);

        $report['currentIntake']     = ['cho' => $res['current_intake_cho'], 'protein' => $res['current_intake_protein'], 'fat' => $res['current_intake_fat']];
        $report['dayNutrientIntake'] = ['cho' => $res['d_cho'], 'protein' => $res['d_protein'], 'fat' => $res['d_fat']];
        $report['totalKcal']         = $res['total_kcal'];
        $report['targetKcal']        = $res['target_kcal'];
        $report['recommendedIntake'] = ['cho' => $res['recommended_intake_cho'], 'protein' => $res['recommended_intake_protein'], 'fat' => $res['recommended_intake_fat']];
        $report['recommended']       = ['cho' => $res['r_cho'], 'protein' => $res['r_protein'], 'fat' => $res['r_fat']];
        $report['isSave']            = $res['is_save'];
        $report['channelType']       = $res['channel_type'];
        $report['isHiddenRecipe']    = $res['is_hidden_recipe'];
        $report['recipeCategory']    = $res['recipe_category'];

        if ( !empty($report['otherNutrients'])) {
            foreach ($report['otherNutrients'] as $item => $value) {
                if (in_array($item, Constant::NA_VALUE_ACCURATE) && $value['intake'] == '0.00') {
                    $report['otherNutrients'][$item]['intake'] = Constant::NA;
                }
            }
        }

        // 将饮食加入其中
        $bloodSugarModel = new BloodSugarModel();
        $standard        = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $userInfo['id']],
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
            ['result.consumer_id', '=', $userInfo['id']],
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
            ['consumer_id', '=', $userInfo['id']],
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

        // 查询热卡信息
        $kcalInfo = $bloodSugarModel->selectCommon('t_user_kcal_summary',
            [
                ['consumer_id', '=', $userInfo['id']],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0],
                ['record_date', '>=', $startDate],
                ['record_date', '<=', $endDate],
            ],
            'record_date recordDate, round(breakfast_kcal) breakfastKcal, round(breakfast_plus_kcal) breakfastPlusKcal, round(lunch_kcal) lunchKcal, round(lunch_plus_kcal) lunchPlusKcal, 
round(dinner_kcal) dinnerKcal, round(dinner_plus_kcal) dinnerPlusKcal, round(total_kcal) totalKcal, round(target_kcal) targetKcal'
        );

        $food = [];
        if ( !empty($kcalInfo)) {
            foreach ($kcalInfo as $item => $value) {
                $food[$value['recordDate']]['kcalInfo'] = $value;
            }
        }
        ksort($food);

        $result['reportResult']['food']   = $food;
        $report['duringPregnancy']        = $res['during_pregnancy'];
        $result['accurateInfo']['report'] = $report;

        $result['accurateInfo']['startDate'] = $startDate;
        $result['accurateInfo']['endDate']   = $endDate;

        $standardRecordService = new StandardRecordService();

        // 结果及建议
        $result['accurateInfo']['resultAndAdvice'] = json_decode($res['result_advice'], TRUE);
        $proportion                                = $result['accurateInfo']['resultAndAdvice']['nutrients']['proportion'];
        if ( !is_array($proportion) || isset($proportion['result'])) {
            unset($result['accurateInfo']['resultAndAdvice']['nutrients']['proportion']);
            $result['accurateInfo']['resultAndAdvice']['nutrients']['proportion'][] = $proportion;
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

        $healthGuide = [];
        // 2.1 加入孕期生活方式及身体活动评估
        $sportAdvice = json_decode($res['sport_advice'], TRUE);

        if ($res['standard_record'] == '') {
            $result['lifeAndSport']                   = $standardRecordService->getLastLifeAndSport($userInfo['id'], $birthId);
            $result['lifeAndSport']['sport']['reach'] = $sportAdvice['reach'];

            $weiXin->updateCommon('t_food_accurate', ['id' => $reportId], ['standard_record' => json_encode($result['lifeAndSport'], JSON_UNESCAPED_UNICODE)]);
        } else {
            $result['lifeAndSport'] = json_decode($res['standard_record'], TRUE);
        }

        // 3 加入体重信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);

        $consumer->births = $res['current_births'];
        $weightDate       = $standardRecordService->weightReport($consumer, $bmi, $res['create_time'], 1, splitWeek($res['current_gestational_week']));

        $result['weightReport'] = $weightDate;

        // 健康指导
        //4.1 获取风险评估结果 或 高危因素筛查结果
        $consumerInfo['groupLabel'] = $res['current_group'];
        if ($res['evaluate_result'] == '') {
            $healthGuide['evaluateResult'] = $standardRecordService->resultTxt($consumerInfo, $consumer);
            $weiXin->updateCommon('t_food_accurate', ['id' => $reportId], ['evaluate_result' => json_encode($healthGuide['evaluateResult'], JSON_UNESCAPED_UNICODE)]);
        } else {
            $healthGuide['evaluateResult'] = json_decode($res['evaluate_result'], TRUE);
        }

        // 4.2 孕期营养建议
        $healthGuide['nutritionAdvice'] = json_decode($res['nutrition_advice'], TRUE);

        // 4.3 生活方式
        // 2.1 加入孕期生活方式及身体活动评估
        $healthGuide['lifeAdvice'] = json_decode($res['life_advice'], TRUE);

        // 4.4 运动方式
        $healthGuide['sportAdvice'] = $sportAdvice;

        // 4.5 体重建议
        $healthGuide['weightAdvice'] = json_decode($res['weight_advice'], TRUE);

        // 4.6 医嘱
        $healthGuide['doctorAdvice'] = $res['doctor_advice'];

        $result['healthGuide'] = $healthGuide;

        // 加入食谱
        if ($consumerInfo['groupLabel'] != Constant::DISEASE_GROUP) {
            if ($res['recipe'] != '' && $res['recipe_kcal'] == '' && ($res['recipe_category'] == 'system' || $res['recipe_category'] == 'gdm')) {
                list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $res['create_time']);
                $weiXin->updateCommon('t_food_accurate', ['id' => $reportId], ['recipe' => json_encode($recipe, JSON_UNESCAPED_UNICODE), 'recipe_kcal' => $kcal]);
                $result['healthGuide']['recipe'] = $recipe;
                $result['healthGuide']['kcal']   = $kcal;
            } else {
                $localRecipe                     = json_decode($res['recipe'], TRUE);
                $result['healthGuide']['recipe'] = !empty($localRecipe) && is_array($localRecipe) && isset($localRecipe[0]) ? $localRecipe[0] : $localRecipe;
                $result['healthGuide']['kcal']   = $res['recipe_kcal'];
            }
        }

        $result['accurateInfo']['everyMeals']          = json_decode($res['every_meals'], TRUE);
        $result['accurateInfo']['report']['kcalRange'] = CalculatUtil::kcalRange($consumerInfo['lastMenstrual'], $res['create_time'], $result['accurateInfo']['report']['totalKcal'], $result['accurateInfo']['report']['targetKcal']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 精准日历
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-10-22 10:52:30
     * @name time
     */
    public function accurateCalendar(Request $request)
    {

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];
        $date       = $request->get("date", date('Y-m-d', time()));
        $birthId    = $request->get("deliveryId", '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $date = date('Y-m', strtotime($date));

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
}