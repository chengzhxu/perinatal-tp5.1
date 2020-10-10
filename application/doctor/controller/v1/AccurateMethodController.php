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
    public function getAccurateReportInfo(Request $request)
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
                'intake' => sprintf("%.1f",($other[$item] + $nutrientIntake[$item]) / $difference),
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
        ];

        $weiXin = new Weixin();
        $weiXin->insertCommon('t_food_accurate', $save);

        self::returnMsg();
    }
}