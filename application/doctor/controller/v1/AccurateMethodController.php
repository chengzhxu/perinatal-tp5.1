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
use app\consumer\model\BloodSugarModel;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use think\Request;

class AccurateMethodController extends UserInfoController
{

    /**
     * 方法描述 获取精准法报告信息
     *
     * @author   zhd
     * @date 2020-10-10 14:20:30
     * @param $request
     * @name time
     */
    public function queryAccurateReportInfo(Request $request)
    {

        $startDate = $request->get("startDate", '');
        $endDate = $request->get("endDate", '');
        $consumerId = $request->get("consumerId", '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $result = [];

        $bloodSugarModel = new BloodSugarModel();
        $summary = $bloodSugarModel->selectCommon('t_user_kcal_summary', [
            ['consumer_id', '=', $consumerId],
            ['record_date', '>=', $startDate],
            ['record_date', '<=', $endDate],
            ['is_delete', '=', 0],
        ], 'total_kcal totalKcal, target_kcal targetKcal');

        if (!empty($summary)) {

            $totalKcal = 0;
            $targetKcal = 0;
            foreach ($summary as $item => $value) {
                $totalKcal += $value['totalKcal'];
                $targetKcal += $value['targetKcal'];
            }

            $result['totalKcal'] = round($totalKcal / count($summary));
            $result['targetKcal'] = round($targetKcal / count($summary));
        }

        // 计算三大供热比
        $dayNutrient = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate);

        $totalKcal = ($dayNutrient['cho'] * 4) + ($dayNutrient['protein'] * 4) + ($dayNutrient['fat'] * 9);
        $dayNutrientIntake['cho'] = round(($dayNutrient['cho'] * 4) / $totalKcal * 100);
        $dayNutrientIntake['protein'] = round(($dayNutrient['protein'] * 4) / $totalKcal * 100);
        $dayNutrientIntake['fat'] = round(($dayNutrient['fat'] * 9) / $totalKcal * 100);
        $result['dayNutrientIntake'] = $dayNutrientIntake;

        // TODO 改为查询数据字段
        $result['recommended'] = ['cho' => 52, 'protein' => 24, 'fat' => 24];

        // 当前摄入值
        $result['currentIntake'] = ['cho' => $dayNutrient['cho'] . 'g', 'protein' => $dayNutrient['protein'] . 'g', 'fat' => $dayNutrient['fat'] . 'g'];
        // 推荐摄入值 TODO 改为查询数据字段
        $result['recommendedIntake'] = ['cho' => '1000g', 'protein' => '270g', 'fat' => '200g'];

        // 其他营养元素摄入
        $other = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate);
        $nutrientIntake = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate);

        $startGestationalWeek = getGestationalWeek($consumerInfo['lastMenstrual'], $startDate);
        $endGestationalWeek = getGestationalWeek($consumerInfo['lastMenstrual'], $endDate);

        // 计算两个日期之前相差的天数
        $difference = 1;
        if ($startDate != $endDate) {
            $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
        }

        foreach ($other as $item => $value) {
            if ($startGestationalWeek != $endGestationalWeek) {
                $recommend = (config('nutrition.' . $item)['pregnant'][$startGestationalWeek] + config('nutrition.' . $item)['pregnant'][$endGestationalWeek]) / 2;
                $recommendValue = (config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek] + config('nutrition.' . $item)['pregnant_value'][$endGestationalWeek]) / 2;
            } else {
                $recommend = config('nutrition.' . $item)['pregnant'][$startGestationalWeek];
                $recommendValue = config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek];
            }
            $result['otherNutrients'][$item] = [
                'intake' => sprintf("%.1f", ($other[$item] + $nutrientIntake[$item]) / $difference),
                'recommended' => $recommend,
                'maxIntake' => config('nutrition.' . $item)['max_intake'],
                'chineseName' => config('nutrition.' . $item)['chinese_name'],
                'unit' => config('nutrition.' . $item)['unit'],
                'recommendedValue' => $recommendValue,
            ];
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 生成精准报告
     *
     * @author   zhd
     * @date 2020-10-10 17:14:30
     * @param $request
     * @name time
     */
    public function createAccurateReport(Request $request)
    {

        $param = $request->post();

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($param['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $save = [
            'consumer_id' => $param['consumerId'],
            'report_start_date' => $param['reportStartDate'],
            'report_end_date' => $param['reportEndDate'],
            'total_kcal' => $param['totalKcal'],
            'target_kcal' => $param['targetKcal'],
            'd_cho' => $param['dayNutrientIntake']['cho'],
            'd_protein' => $param['dayNutrientIntake']['protein'],
            'd_fat' => $param['dayNutrientIntake']['fat'],
            'r_cho' => $param['recommended']['cho'],
            'r_protein' => $param['recommended']['protein'],
            'r_fat' => $param['recommended']['fat'],
            'current_intake_cho' => $param['currentIntake']['cho'],
            'current_intake_protein' => $param['currentIntake']['protein'],
            'current_intake_fat' => $param['currentIntake']['fat'],
            'recommended_intake_cho' => $param['recommendedIntake']['cho'],
            'recommended_intake_protein' => $param['recommendedIntake']['protein'],
            'recommended_intake_fat' => $param['recommendedIntake']['fat'],
            'other_nutrients' => json_encode($param['otherNutrients']),
            'current_gestational_week' => gestationalWeek($consumerInfo['lastMenstrual']),
        ];

        $weiXin = new Weixin();
        $weiXin->insertCommon('t_food_accurate', $save);

        self::returnMsg();
    }

    /**
     * 方法描述 获取已生成的报告的信息
     *
     * @author   zhd
     * @date 2020-10-12 10:38:30
     * @param Request $request
     * @name time
     * @return array
     */
    public function getAccurateReportInfo(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $reportId = $request->get("reportId", '');

        if ($consumerId == '' || $reportId == '') {
            self::returnMsg(4400);
        }

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $result = [];

        // 用户信息
        $consumerInfo = [
            'realName' => $consumerInfo['realName'],
            'age' => birthday($consumerInfo['birthDate']),
            'profession' => $consumerInfo['profession'],
            'height' => round($consumerInfo['height']),
            'pregnancyWeight' => round($consumerInfo['pregnancyWeight']),
            'bmi' => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1),
        ];

        // 报告信息
        $weiXin = new Weixin();
        $res = $weiXin->queryCommon('t_food_accurate', ['is_delete' => 0, 'id' => $reportId, 'consumer_id' => $consumerId], '*');

        if (empty($res)) {
            self::returnMsg(4400, [], '报告信息不存在');
        }

        if ($res['report_start_date'] == $res['report_end_date']) {
            $reportDate = date('Y/m/d', strtotime($res['report_start_date']));
        } else {
            $reportDate = date('Y/m/d', strtotime($res['report_start_date'])) . '-' . date('Y/m/d', strtotime($res['report_end_date']));
        }

        $report = [
            'totalKcal' => $res['total_kcal'],
            'targetKcal' => $res['target_kcal'],
            'dayNutrientIntake' => ['cho' => $res['d_cho'], 'protein' => $res['d_protein'], 'fat' => $res['d_fat']],
            'recommended' => ['cho' => $res['r_cho'], 'protein' => $res['r_protein'], 'fat' => $res['r_fat']],
            'currentIntake' => ['cho' => $res['current_intake_cho'], 'protein' => $res['current_intake_protein'], 'fat' => $res['current_intake_fat']],
            'recommendedIntake' => ['cho' => $res['recommended_intake_cho'], 'protein' => $res['recommended_intake_protein'], 'fat' => $res['recommended_intake_fat']],
            'otherNutrients' => json_decode($res['other_nutrients'], true),
            'doctor_advice' => $res['doctor_advice'],
            'reportDate' => $reportDate,
            'reportCreateDate' => date('Y/m/d', strtotime($res['create_time'])),
        ];

        $consumerInfo['gestationalWeek'] = $res['current_gestational_week'];

        $result['consumerInfo'] = $consumerInfo;
        $result['report'] = $report;

        // 查询这几天的饮食记录
        $bloodSugarModel = new BloodSugarModel();
        $standard = [
            ['result.is_delete' ,'=', 0],
            ['result.op_status' ,'=', 0],
            ['result.consumer_id' ,'=', $consumerId],
            ['indicator.report_code' ,'=', 'meals_record_plus'],
            ['indicator.is_delete' ,'=', 0],
            ['indicator.op_status' ,'=', 0],
            ['result.record_date', '>=', $res['report_start_date']],
            ['result.record_date', '<=', $res['report_end_date']],
            ['dict.code', '=', 'standard_food_unit'],
        ];
        $standardFood = $bloodSugarModel->selectStandardFoodForPlus($standard);

        // 2. 查询营养补充剂信息
        $nutritionAgent = [
            ['result.is_delete' ,'=', 0],
            ['result.op_status' ,'=', 0],
            ['result.consumer_id' ,'=', $consumerId],
            ['indicator.report_code' ,'=', 'meals_record_plus'],
            ['indicator.is_delete' ,'=', 0],
            ['indicator.op_status' ,'=', 0],
            ['result.record_date', '>=', $res['report_start_date']],
            ['result.record_date', '<=', $res['report_end_date']],
            ['dict.code', '=', 'nutrition_agent_unit'],
        ];
        $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($nutritionAgent);
        $foodRecord = array_merge($standardFood, $nutritionAgent);

        if (!empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $result['food'][$value['recordDate']][$value['indicatorCode']][] = $value;
            }
        }

        ksort($result['food']);

        self::returnMsg(200, $result);
    }
}