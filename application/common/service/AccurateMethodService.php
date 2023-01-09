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

        // 分析三大营养素摄入情况
        $result = [];
        $this->nutritionContext($currentIntake, $result);
        // 分析三大营养素摄入比例情况
        $this->nutritionIntakeContext($dayNutrientIntake, $channelType, $result);

        if ( !$otherNutrients) return $result;

        // 分析其他营养素
        $other = [];
        if ($otherNutrients['dietFiber'] < 25) {
            $other['dietFiber'] = ['result' => '您的膳食纤维摄入不足',];
        }

        // 膳食纤维
        $other['dietFiber'] = $this->switchTwo($otherNutrients['dietFiber']['intake'], [25, 25], 'dietFiber');

        // 钙
        $other['ca'] = $this->switchThree($otherNutrients['ca']['intake'], [config('nutrition.ca')['pregnant_value'][$week], config('nutrition.ca')['max_intake']], 'ca');

        // 铁
        $other['fe'] = $this->switchThree($otherNutrients['fe']['intake'], [config('nutrition.fe')['pregnant_value'][$week], config('nutrition.fe')['max_intake']], 'fe');

        // 碘
        $other['i'] = $this->switchThree($otherNutrients['i']['intake'], [config('nutrition.i')['pregnant_value'][$week], config('nutrition.i')['max_intake']], 'i');

        // vit a
        $other['vitA'] = $this->switchThree($otherNutrients['vitA']['intake'], [config('nutrition.vitA')['pregnant_value'][$week], config('nutrition.vitA')['max_intake']], 'vitA');

        // vit d
        $other['vitD'] = $this->switchThree($otherNutrients['vitD']['intake'], [config('nutrition.vitD')['pregnant_value'][$week], config('nutrition.vitD')['max_intake']], 'vitD');

        // 维生素B1
        $other['thiamin'] = $this->switchTwo($otherNutrients['thiamin']['intake'], [config('nutrition.thiamin')['pregnant_value'][$week], config('nutrition.thiamin')['max_intake']], 'thiamin');

        // 叶酸
        $other['folate'] = $this->switchThree($otherNutrients['folate']['intake'], [config('nutrition.folate')['pregnant_value'][$week], config('nutrition.folate')['max_intake']], 'folate');

        $result['other'] = $other;

        $template1 = ['vitE', 'vitK', 'riboflavin', 'b6', 'b12', 'vitC', 'zn', 'se', 'choline'];

        $name = ['维生素E', '维生素K', '维生素B2', '维生素B6', '维生素B12', '维生素C', '锌', '硒', '胆碱'];

        $list1 = [];
        foreach ($template1 as $item => $value) {
            if ($otherNutrients[$value]['intake'] < config('nutrition.' . $value)['pregnant_value'][$week]) {
                array_push($list1, config('nutrition.' . $value)['chinese_name']);
            }
        }

        $set['otherLow'] = empty($list1) ? [] : ['advice' => config('nutrition.analysis.other.common')[1]['advice'],
                                                 'result' => sprintf(config('nutrition.analysis.other.common')[1]['result'], join('、', $list1))
        ];

        $template2 = ['vitE', 'b12', 'vitC', 'zn', 'se', 'choline'];
        $list2     = [];
        foreach ($template2 as $item => $value) {
            if ($otherNutrients[$value]['intake'] > config('nutrition.' . $value)['max_intake']) {
                array_push($list2, config('nutrition.' . $value)['chinese_name']);
            }
        }

        $set['otherHigh'] = empty($list2) ? [] : ['advice' => config('nutrition.analysis.other.common')[2]['advice'],
                                                  'result' => sprintf(config('nutrition.analysis.other.common')[2]['result'], join('、', $list2))
        ];

        $result['set']['value'] = $set;
        $result['set']['name']  = $name;

        // 2.
        return $result;
    }

    private function nutritionContext($currentIntake, &$result)
    {
        if (isset($currentIntake['cho']) && $currentIntake['cho'] < 130) {
            $array1                         = config('nutrition.analysis.nutrients')['value']['cho']['no'];
            $result['nutrients']['value'][] = ['result' => $array1[0], 'advice' => $array1[1]];
        }
        if (isset($currentIntake['protein']) && $currentIntake['protein'] < 70) {
            $array2                         = config('nutrition.analysis.nutrients')['value']['protein']['no'];
            $result['nutrients']['value'][] = ['result' => $array2[0], 'advice' => $array2[1]];
        }

        if (isset($currentIntake['protein']) && isset($currentIntake['cho'])) {
            if ($currentIntake['protein'] >= 70 && $currentIntake['cho'] >= 130) {
                $result['nutrients']['value'][] = ['result' => config('nutrition.analysis.nutrients')['value']['yes'][0], 'advice' => ''];
            }
        }
    }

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
                    $yes                                 = config('nutrition.analysis.nutrients')['proportion']['yes'];
                    $result['nutrients']['proportion'][] = ['result' => $yes[0], 'advice' => $yes[1]];
                }
                break;

            default :
                if ((isset($dayNutrientIntake['cho']) && isset($dayNutrientIntake['fat'])) && ($dayNutrientIntake['cho'] < 50 || $dayNutrientIntake['cho'] > 65 || $dayNutrientIntake['fat'] < 20 || $dayNutrientIntake['fat'] > 30)) {
                    $no                                  = config('nutrition.analysis.nutrients')['proportion']['no'];
                    $result['nutrients']['proportion'][] = ['result' => $no[0], 'advice' => $no[1]];
                } else {
                    $yes                                 = config('nutrition.analysis.nutrients')['proportion']['yes'];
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
        if ($value >= $array[0] && $value < $array[1]) {
            $flag = 2;
        }
        if ($value >= $array[1]) {
            $flag = 3;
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
            if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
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
        $difference = 1;
        if ($nutrient['totalKcal'] != 0) {
            $dayNutrient = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate);

            $totalKcal                     = ($dayNutrient['cho'] * 4) + ($dayNutrient['protein'] * 4) + ($dayNutrient['fat'] * 9);
            $dayNutrientIntake['cho']      = $totalKcal ? round(($dayNutrient['cho'] * 4) / $totalKcal * 100) : 0;
            $dayNutrientIntake['protein']  = $totalKcal ? round(($dayNutrient['protein'] * 4) / $totalKcal * 100) : 0;
            $dayNutrientIntake['fat']      = $totalKcal ? round(($dayNutrient['fat'] * 9) / $totalKcal * 100) : 0;
            $nutrient['dayNutrientIntake'] = $dayNutrientIntake;

            $nutrient['recommended'] = [
                'cho'     => config('nutrition.recommended')['cho'],
                'protein' => config('nutrition.recommended')['protein'],
                'fat'     => config('nutrition.recommended')['fat']
            ];

            // 计算两个日期之前相差的天数
            if ($startDate != $endDate) {
                $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
            }

            // 当前摄入值
            $nutrient['currentIntake'] = [
                'cho'     => sprintf("%.1f", $dayNutrient['cho'] / $difference) . 'g',
                'protein' => sprintf("%.1f", $dayNutrient['protein'] / $difference) . 'g',
                'fat'     => sprintf("%.1f", $dayNutrient['fat'] / $difference) . 'g'
            ];

            $gestationalWeek = getGestationalWeek($lastMenstrual, date('Y-m-d', time()));
            // 推荐摄入值
            $nutrient['recommendedIntake'] = [
                'cho'     => config('nutrition.recommendedIntake')['cho'],
                'protein' => config('nutrition.recommendedIntake')['protein'][$gestationalWeek],
                'fat'     => config('nutrition.recommendedIntake')['fat'],
            ];
        }

        // 其他营养元素摄入
        $other          = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate);
        $nutrientIntake = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate);

        $startGestationalWeek = getGestationalWeek($lastMenstrual, $startDate);
        $endGestationalWeek   = getGestationalWeek($lastMenstrual, $endDate);

        foreach ($other as $item => $value) {
            if ($startGestationalWeek != $endGestationalWeek) {
                $recommend      = (config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek] + config('nutrition.' . $item)['pregnant_value'][$endGestationalWeek]) / 2;
                $recommendValue = (config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek] + config('nutrition.' . $item)['pregnant_value'][$endGestationalWeek]) / 2;
            } else {
                $recommend      = config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek];
                $recommendValue = config('nutrition.' . $item)['pregnant_value'][$startGestationalWeek];
            }

            $intake                            = sprintf("%.1f", ($value + $nutrientIntake[$item]) / $difference);
            $nutrient['otherNutrients'][$item] = [
                'intake'           => $intake,
                'recommended'      => $recommend,
                'maxIntake'        => config('nutrition.' . $item)['max_intake'],
                'chineseName'      => config('nutrition.' . $item)['chinese_name'],
                'unit'             => config('nutrition.' . $item)['unit'],
                'recommendedValue' => $recommendValue,
                'nutrientValue'    => sprintf("%.1f", $value / $difference)
            ];
        }

        return $nutrient;
    }

    public function addNutrientValue($otherArray, $consumerId, $startDate, $endDate, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 计算两个日期之前相差的天数
        $difference = 1;
        if ($startDate != $endDate) {
            $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
        }

        if ( !empty($otherArray) && !isset(current($otherArray)['nutrientValue'])) {
            $bloodSugarModel = new BloodSugarModel();
            $other           = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate, $birthId);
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