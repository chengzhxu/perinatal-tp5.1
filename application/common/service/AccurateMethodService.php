<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/11/20 15:40
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\consumer\model\BloodSugarModel;

class AccurateMethodService
{

    public function accurateAnalysis($otherNutrients, $currentIntake, $dayNutrientIntake, $week, $channelType = 0)
    {
        // $channelType === 1是红房子
        // 分析三大营养素摄入情况
        $result = [];
        $this->nutritionContext($currentIntake, $result, $week);
        // 分析三大营养素摄入比例情况
        $this->nutritionIntakeContext($dayNutrientIntake, $channelType, $result);

        if (!$otherNutrients) return $result;

        // 分析其他营养素
        $other = [];
        $otherName = ['dietFiber', 'ca', 'fe', 'vitA', 'thiamin'];
        foreach ($otherName as $item) {
            $configItem = config('nutrition.' . $item)['pregnant'];
            $other[$item] = $this->switchThree($otherNutrients[$item]['intake'], [$configItem[$week], $configItem['max_intake']], $item);
        }
        $result['other'] = $other;

        $template1 = ['vitE', 'riboflavin', 'niacin', 'vitC', 'p', 'k', 'na', 'mg', 'zn', 'se', 'cu', 'mn'];

        $name = ['维生素E', '维生素B2', '烟酸', '维生素C', '磷', '钾', '钠', '镁', '锌', '硒', '铜', '锰'];

        $list1 = [];
        foreach ($template1 as $item => $value) {
            if ($otherNutrients[$value]['intake'] < config('nutrition.' . $value)['pregnant'][$week]) {
                array_push($list1, config('nutrition.' . $value)['chinese_name']);
            }
        }

        $set['otherLow'] = empty($list1) ? [] : ['advice' => config('nutrition.analysis.other.common')[1]['advice'],
            'result' => sprintf(config('nutrition.analysis.other.common')[1]['result'], join('、', $list1))
        ];

        $template2 = ['vitE', 'niacin', 'vitC', 'p', 'mg', 'zn', 'se', 'cu', 'mn'];
        $list2 = [];
        foreach ($template2 as $item => $value) {
            if ($otherNutrients[$value]['intake'] > config('nutrition.' . $value . '.pregnant')['max_intake']) {
                array_push($list2, config('nutrition.' . $value)['chinese_name']);
            }
        }

        $set['otherHigh'] = empty($list2) ? [] : ['advice' => config('nutrition.analysis.other.common')[2]['advice'],
            'result' => sprintf(config('nutrition.analysis.other.common')[2]['result'], join('、', $list2))
        ];

        $result['set']['value'] = $set;
        $result['set']['name'] = $name;

        // 2.
        return $result;
    }

    private function nutritionContext($currentIntake, &$result, $week)
    {
        // cpf的配置在nutrition.cpf_recommend_intake.normal
        $cho = ['early' => 130, 'mid' => 140, 'late' => 155][$week];
        $protein = ['early' => 55, 'mid' => 70, 'late' => 85][$week];
        if (isset($currentIntake['cho']) && $currentIntake['cho'] < $cho) {
            $array1 = config('nutrition.analysis.nutrients')['value']['cho']['no'];
            $result['nutrients']['value'][] = ['result' => $array1[0], 'advice' => $array1[1]];
        }
        if (isset($currentIntake['protein']) && $currentIntake['protein'] < $protein) {
            $array2 = config('nutrition.analysis.nutrients')['value']['protein']['no'];
            $result['nutrients']['value'][] = ['result' => $array2[0], 'advice' => $array2[1]];
        }

        if (isset($currentIntake['protein']) && isset($currentIntake['cho'])) {
            if ($currentIntake['protein'] >= $cho && $currentIntake['cho'] >= $protein) {
                $result['nutrients']['value'][] = ['result' => config('nutrition.analysis.nutrients')['value']['yes'][0], 'advice' => ''];
            }
        }
    }

    /**
     * $channelType === 1 是红房子
     */
    private function nutritionIntakeContext($dayNutrientIntake, $channelType, &$result)
    {
        switch ($channelType) {
            case 1 :
                $array1 = config('nutrition.analysis.nutrients')['redValue'];
                if (isset($dayNutrientIntake['cho']) && $dayNutrientIntake['cho'] < 50) {
                    $result['nutrients']['proportion'][] = ['result' => $array1['cho']['no'][0], 'advice' => $array1['cho']['no'][1]];
                }
                if (isset($dayNutrientIntake['cho']) && $dayNutrientIntake['cho'] > 60) {
                    $result['nutrients']['proportion'][] = ['result' => $array1['cho']['yes'][0], 'advice' => $array1['cho']['yes'][1]];
                }

                if (isset($dayNutrientIntake['protein']) && $dayNutrientIntake['protein'] < 15) {
                    $result['nutrients']['proportion'][] = ['result' => $array1['protein']['no'][0], 'advice' => $array1['protein']['no'][1]];
                }

                if (isset($dayNutrientIntake['fat']) && $dayNutrientIntake['fat'] < 25) {
                    $result['nutrients']['proportion'][] = ['result' => $array1['fat']['no'][0], 'advice' => $array1['fat']['no'][1]];
                }
                if (isset($dayNutrientIntake['fat']) && $dayNutrientIntake['fat'] > 30) {
                    $result['nutrients']['proportion'][] = ['result' => $array1['fat']['yes'][0], 'advice' => $array1['fat']['yes'][1]];
                }
                if (empty($result['nutrients']['proportion'])) {
                    $yes = config('nutrition.analysis.nutrients')['proportion']['yes'];
                    $result['nutrients']['proportion'][] = ['result' => $yes[0], 'advice' => $yes[1]];
                }
                break;

            default :
                if ((isset($dayNutrientIntake['cho']) && isset($dayNutrientIntake['fat'])) && ($dayNutrientIntake['cho'] < 50 || $dayNutrientIntake['cho'] > 65 || $dayNutrientIntake['fat'] < 20 || $dayNutrientIntake['fat'] > 30)) {
                    $no = config('nutrition.analysis.nutrients')['proportion']['no'];
                    $result['nutrients']['proportion'][] = ['result' => $no[0], 'advice' => $no[1]];
                } else {
                    $yes = config('nutrition.analysis.nutrients')['proportion']['yes'];
                    $result['nutrients']['proportion'][] = ['result' => $yes[0], 'advice' => $yes[1]];
                }
                break;
        }

    }

    private function switchThree($value, $array, $str)
    {

        $flag = 0;
        if ($value < $array[0]) {
            $flag = 1;
        }
        if ($array[1] === '——') {
            // 没有最大摄入量 不比较
            if ($value >= $array[0]) {
                $flag = 2;
            }
        } else {
            if ($value >= $array[0] && $value < $array[1]) {
                $flag = 2;
            }
            if ($value >= $array[1]) {
                $flag = 3;
            }
        }

        if ($flag != 0) {
            return ['name' => config('nutrition.' . $str)['chinese_name'], 'value' => config("nutrition.analysis.other." . $str)[$flag]];
        }

        return [];
    }

    private function switchTwo($value, $array, $str)
    {

        $flag = 0;
        if ($value < $array[0]) {
            $flag = 1;
        }
        if ($value >= $array[0]) {
            $flag = 2;
        }

        if ($flag != 0) {
            return ['name' => config('nutrition.' . $str)['chinese_name'], 'value' => config("nutrition.analysis.other." . $str)[$flag]];
        }

        return [];
    }

    public function calculate($consumerId, $startDate, $endDate, $lastMenstrual, $summary = [], $birthId = '')
    {
        $bloodSugarModel = new BloodSugarModel();

        if ($summary == []) {
            if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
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
            'totalKcal' => 0,
            'targetKcal' => 0,
            'dayNutrientIntake' => [],
            'recommended' => [],
            'currentIntake' => [],
            'recommendedIntake' => [],
            'otherNutrients' => [],
            'isComplete' => 1,
            'dateComplete' => [],
        ];
        if (!empty($summary)) {

            // 计算平均热卡
            $totalKcal = 0;
            $targetKcal = 0;
            foreach ($summary as $item => $value) {
                $totalKcal += $value['totalKcal'];
                $targetKcal += $value['targetKcal'];
            }

            $nutrient['totalKcal'] = round($totalKcal / count($summary));
            $nutrient['targetKcal'] = round($targetKcal / count($summary));

            // 判断所选天中数据是否全部齐全
            $flag = 0;
            foreach ($summary as $item => $value) {
                if (($value['breakfastKcal'] == NULL && $value['lunchKcal'] == NULL) || ($value['breakfastKcal'] == NULL && $value['dinnerKcal'] == NULL)
                    || ($value['lunchKcal'] == NULL && $value['dinnerKcal'] == NULL)) {

                    $flag = 1;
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
        $difference = 1;
        if ($nutrient['totalKcal'] != 0) {
            $dayNutrient = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate);

            $totalKcal = ($dayNutrient['cho'] * 4) + ($dayNutrient['protein'] * 4) + ($dayNutrient['fat'] * 9);
            $dayNutrientIntake['cho'] = $totalKcal ? round(($dayNutrient['cho'] * 4) / $totalKcal * 100) : 0;
            $dayNutrientIntake['protein'] = $totalKcal ? round(($dayNutrient['protein'] * 4) / $totalKcal * 100) : 0;
            $dayNutrientIntake['fat'] = $totalKcal ? round(($dayNutrient['fat'] * 9) / $totalKcal * 100) : 0;
            $nutrient['dayNutrientIntake'] = $dayNutrientIntake;

            $gestationalWeek = getGestationalWeek($lastMenstrual, date('Y-m-d', time()));
            // 孕期
            $cpfRecommendRatio = config('nutrition.cpf_recommend.pregnant.normal');
            $nutrient['recommended'] = [
                'cho' => $cpfRecommendRatio['cho'][$gestationalWeek],
                'protein' => $cpfRecommendRatio['protein'][$gestationalWeek],
                'fat' => $cpfRecommendRatio['fat'][$gestationalWeek],
            ];

            // 计算两个日期之前相差的天数
            if ($startDate != $endDate) {
                $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
            }

            // 当前摄入值
            $nutrient['currentIntake'] = [
                'cho' => sprintf("%.1f", $dayNutrient['cho'] / $difference) . 'g',
                'protein' => sprintf("%.1f", $dayNutrient['protein'] / $difference) . 'g',
                'fat' => sprintf("%.1f", $dayNutrient['fat'] / $difference) . 'g'
            ];

            // 孕期推荐摄入值
            $cpfRecommendValue = config('nutrition.cpf_recommend_intake.pregnant.normal');
            $nutrient['recommendedIntake'] = [
                'cho' => $cpfRecommendValue['cho'][$gestationalWeek],
                'protein' => $cpfRecommendValue['protein'][$gestationalWeek],
                'fat' => $cpfRecommendValue['fat'][$gestationalWeek],
            ];
        }

        // 其他营养元素摄入
        $other = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate);
        $nutrientIntake = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate);

        $startGestationalWeek = getGestationalWeek($lastMenstrual, $startDate);
        $endGestationalWeek = getGestationalWeek($lastMenstrual, $endDate);

        foreach ($other as $item => $value) {
            $nutritionItem = config('nutrition.' . $item)['pregnant'];
            if ($startGestationalWeek != $endGestationalWeek) {
                $recommend = ($nutritionItem[$startGestationalWeek] + $nutritionItem[$endGestationalWeek]) / 2;
                $recommendValue = $recommend;
            } else {
                $recommend = $nutritionItem[$startGestationalWeek];
                $recommendValue = $recommend;
            }

            $intake = sprintf("%.1f", ($value + $nutrientIntake[$item]) / $difference);
            $nutrient['otherNutrients'][$item] = [
                'intake' => $intake,
                'recommended' => $recommend,
                'maxIntake' => $nutritionItem['max_intake'],
                'chineseName' => config('nutrition.' . $item)['chinese_name'],
                'unit' => config('nutrition.' . $item)['unit'],
                'recommendedValue' => $recommendValue,
                'nutrientValue' => sprintf("%.1f", $value / $difference)
            ];
        }

        return $nutrient;
    }

    public function addNutrientValue($otherArray, $consumerId, $startDate, $endDate, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 计算两个日期之前相差的天数
        $difference = 1;
        if ($startDate != $endDate) {
            $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
        }

        if (!empty($otherArray) && !isset(current($otherArray)['nutrientValue'])) {
            $bloodSugarModel = new BloodSugarModel();
            $other = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate, $birthId);
            foreach ($other as $item => $value) {
                $otherArray[$item]['nutrientValue'] = sprintf("%.1f", $value / $difference);
            }
        }

        return $otherArray;
    }

    public function intakeFlag($intake, $start, $end)
    {

        if ($intake == 0) {
            return 1;
        }
        switch ($intake) {
            case $intake >= $start && $intake <= $end :
                return 0;
            case $intake < $start :
                return 1;
            case $intake > $end :
                return 2;
        }

        return 0;
    }

}