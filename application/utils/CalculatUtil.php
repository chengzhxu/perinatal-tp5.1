<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    CalculatUtil.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/25 17:20
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\utils;


/**
 * Class CalculatUtil
 *
 * @datetime    2019/7/25 17:20
 * @description : 计算util
 * @package     app\utils
 */
class CalculatUtil
{

    /**
     * 方法描述 ： BMI计算公式
     *
     * @param $height : 身高 /  m
     * @param $weight : 体重 /  kg
     * @return float|int
     * @author   rule
     * @datetime 2019/7/29 7:26
     *
     */
    public static function bmi($height, $weight)
    {
        if (empty($height) || empty($weight)) {
            return 0;
        }

        $height = $height > 100 ? $height / 100 : $height;

        return round($weight / ($height * $height), 2);
    }

    /**
     * 方法描述 ： 根据BMI不同计算每日需要的热卡
     *   1.所需要的热卡计算（kcal）=
     *  BMI<18.5： （身高（cm）-105）*35*运动系数（这个系数需要一个体力活动判定逻辑，乘的系数根据体力活动水平调整, 预留）
     *  18.5<=BMI<24: （身高（cm）-105）*30
     *  24<=BMI<28：身高（cm）-105）*25
     *  BMI>=28:  身高（cm）-105）*20
     *   2.孕中期（13周及以上）在1的基础上+300kcal
     *   3.孕晚期（29周及以上）在1的基础上+450kcal
     *   4.最低不低于1600kcal，孕13周及以上最低不低于1800kcal
     *   5.推送模版里面最接近计算结果的一个（四舍五入），并允许医生手动调整
     *   6.模版暂定1530、1620、1710、1800、1890、1980、2070、2160、2250、2340、2430、2520，一共12个（可能会增加）
     *
     * @param $hight 身高 / cm
     * @param $bmi bmi
     * @param $lastMenstrual 末次月经
     * @return float|int
     * @author   rule
     * @datetime 2019/7/29 0:49
     *
     */
    public static function dailylcal($height, $bmi, $lastMenstrual, $itemValue = 0, $currentDate = '', $pregnancyState = 0)
    {
        if ($currentDate != '') {
            $week = week($lastMenstrual, strtotime($currentDate), 1);
        } else {
            $week = week($lastMenstrual, '', 1);
        }

        $standardWeight = $height - 105;
        $value = 1;
        if ($bmi < 18.5) {
            $result = $standardWeight * (35 + $itemValue) * $value;

        } else if (18.5 <= $bmi && $bmi < 24) {

            $result = $standardWeight * ((35 + $itemValue) * $value - ($bmi - 18.5) * round((10 / 11), 3));
        } else if (24 <= $bmi && $bmi < 28) {

            $result = $standardWeight * ((30 + $itemValue) * $value - ($bmi - 24) * 1.25);
        } else if (28 <= $bmi && $bmi <= 32) {
            $result = $standardWeight * ((25 + $itemValue) * $value - ($bmi - 28) * 1.25);
        } else if ($bmi > 32) {
            $result = $standardWeight * (20 + $itemValue) * $value;
        }

        if ($pregnancyState == 0) {
            //最低值不能低于1600
            if ($result < 1600) {
                $result = 1600;
            }

            if ($week >= 15 && $week < 29) {
                $result += 200;
            }
            if ($week >= 29) {
                $result += 200;
            }
        }

        return $result;
    }

    /**
     * 可以计算膳食指导或者医学减重的模版值，默认是膳食指导的
     */
    public static function dailylTargetCal($daily, $type = 'intervention_template')
    {
        /** 计算相应的干预指导模板值 */
        $value = InterventionTemplateUtil::calculateTempValue($daily, $type);

        if ($value != null && !empty($value)) {
            if (is_array($value) && count($value) == 2) {
                $value1 = $daily - $value[0]['item_value'];
                $value2 = $value[1]['item_value'] - $daily;
                if ($value1 > $value2) {
                    $target = $value[1]['item_value'];
                } else {
                    $target = $value[0]['item_value'];
                }
            } else {
                $target = $value['item_value'];
            }

            return $target;
        }

    }

    /**
     * 方法描述 ：体重曲线的计算
     *　计算四十周孕周的曲线数据
     *  BMI = 体重kg/身高m2
     *
     * @param $bmi
     * @return array
     *
     * a)BMI    <18.5（当下超过高限，提示增重过多，低于低限提示增重过少）
     *      i.拐点高限2，低限0.5（高y=(1/6)x   低y=(1/24)x   0<=x<13）
     *      ii.终点高限18，低限12.5 (高y=(4x-34)/7   低y=(6x-65)/14   13<=x<=40 )
     * b)18.5<=BMI<24（当下超过高限，提示增重过多，低于低限提示增重过少）
     *     i.拐点高限2，低限0.5（高y=(1/6)x  低y=(1/24)x  0<=x<13）
     *    ii.终点高限16，低限11.5（高y=(1/2)x-4  低y=(11x-118)/28    13<=x<=40 ）
     * c)24<=BMI<28（当下超过高限，提示增重过多，低于低限提示增重过少）
     *    i.拐点高限2，低限0.5（高y=(1/6)x   低y=(1/24)x    0<=x<13）
     *    ii.终点高限11.5，低限7（高 y=(19x-116)/56    低y=(13x-128)/56    13<=x<=40）
     * d)BMI>=28（当下超过高限，提示增重过多，低于低限提示增重过少，前12周低于低限提示正常）
     *    i.拐点高限2，低限0.5（高y=(1/6)x    低y=(1/24)x    0<=x<13）
     *    ii.终点高限9，低限5 (高 y=(1/4)x-1    低y=(9x-80)/56    13<=x<=40 )
     */
    public static function curve($bmi)
    {
        // 定义空数组，返回结果为
        $result = self::calculationCurve(Constant::BEFORE_LOWESTWEIGHT, Constant::BEFORE_HIGHESTWEIGHT, Constant::BEFORE_MIDLINEWEIGHT);
        if ($bmi < 18.5) {
            // 0 - 周13
            for ($x = 14; $x <= 40; $x++) {
                $result[] = [
                    'week' => $x,
                    'lowestweight' => number_format((12 / 27) * $x - (95 / 18), 2),
                    'highestweight' => number_format((16 / 27) * $x - (154 / 27), 2),
                    'midlineWeight' => number_format(0.51 * ($x - 13) + 1.25, 2)
                ];
            }
        } else if (18.5 <= $bmi && $bmi < 24) {
            for ($x = 14; $x <= 40; $x++) {
                $result[] = [
                    'week' => $x,
                    'lowestweight' => number_format((11 / 27) * $x - (259 / 54), 2),
                    'highestweight' => number_format((14 / 27) * $x - (128 / 27), 2),
                    'midlineWeight' => number_format(0.42 * ($x - 13) + 1.25, 2)
                ];
            }
        } else if (24 <= $bmi && $bmi < 28) {
            for ($x = 14; $x <= 40; $x++) {
                $result[] = [
                    'week' => $x,
                    'lowestweight' => number_format((13 / 54) * $x - (71 / 27), 2),
                    'highestweight' => number_format((19 / 54) * $x - (139 / 54), 2),
                    'midlineWeight' => number_format(0.28 * ($x - 13) + 1.25, 2)
                ];
            }
        } else if (28 <= $bmi) {
            for ($x = 14; $x <= 40; $x++) {
                $result[] = [
                    'week' => $x,
                    'lowestweight' => number_format((1 / 6) * $x - (5 / 3), 2),
                    'highestweight' => number_format((7 / 27) * $x - (37 / 27), 2),
                    'midlineWeight' => number_format(0.22 * ($x - 13) + 1.25, 2)
                ];
            }
        }

        return $result;
    }

    /**
     * 方法描述 : 0-13 周 信息提取
     *
     * @param $formula_before_lowestweight : 最低值
     * @param $formula_before_highestweight : 最高值
     * @param $formula_before_midlineweight : 中线值
     * @return mixed
     * @author   rule
     * @datetime 2019/7/29 12:49
     *
     */
    private static function calculationCurve($formula_before_lowestweight, $formula_before_highestweight, $formula_before_midlineweight)
    {
        for ($x = 0; $x < 14; $x++) {
            $result[] = [
                'week' => $x,
                'lowestweight' => number_format($formula_before_lowestweight * $x, 2),
                'highestweight' => number_format($formula_before_highestweight * $x, 2),
                'midlineWeight' => number_format($formula_before_midlineweight * $x, 2)
            ];
        }

        return $result;
    }

    /**
     * 方法描述 ：孕周计算
     * (当前时间-末次月经时间) / 7   取整 加 1
     *
     * @param $Last_menstruation
     * @return float
     * @author   rule
     * @datetime 2019/7/29 8:08
     *
     */
    public static function gestationalWeek($last_menstruation)
    {
        $day1 = strtotime($last_menstruation);
        //当前时间
        $day2 = time();

        return round(round(($day2 - $day1) / Constant::TWO_HOURS) / 7);
    }


    /**
     * 方法描述 : 末次月经日期+280
     *
     * @param $last_menstrual : 末次月经时间
     * @return int
     * @author   rule
     * @datetime 2019/7/31 16:39
     *
     */
    public static function expectedDate($last_menstrual)
    {
        return date('Y-m-d', strtotime('+30 days', strtotime($last_menstrual)));
    }

    /**
     * 方法描述 : 计算
     *
     * @param $last_menstrual : 末次月经时间
     * @return int
     * @author   rule
     * @datetime 2019/7/31 16:39
     *
     */
    public static function calculateWeightRatio($distributionList)
    {
        $distribution = is_array($distributionList) ? $distributionList : json_decode($distributionList, true);

        $totalArray = [];
        $eachMeal = [
            'breakfast' => 0,
            'dinner' => 0,
            'early_plus' => 0,
            'evening_plus' => 0,
            'lunch' => 0,
            'middle_plus' => 0,
        ];
        foreach ($distribution as $key => $value) {
            $heat = 0;
            foreach ($value as $k => $v) {
                if ($k == 'total') {
                    $heat += $v;
                } else {
                    $v = $v == '' ? 0 : $v;
                    $eachMeal[$k] += $v;
                }
            }
            $totalArray[$key] = $heat;
        }

        $result = [];

        $food = [];

        $template = [
            'potato_class' => [],
            'cereal_class' => [],
            'milk_class' => [],
            'meat_egg_class' => [],
            'bean_class' => [],
            'vegetable_class' => [],
            'fruit_class' => [],
            'oil_class' => [],
            'nuts_class' => [],
        ];

        $heat = 0;

        $sum = 0;
        foreach ($template as $i => $v) {
            foreach ($totalArray as $item => $value) {
                if ($item == $i) {
                    $food[] = [
                        'foodCategory' => $item,
                        'num' => $value,
                        'weight' => Constant::FOOD_WEIGHT[$item] * $value,
                        'carbohydrates' => '',
                        'protein' => '',
                        'fat' => '',
                        'heat' => $value * 90,
                        'name' => Constant::FOOD_CLASS[$item]
                    ];
                    $heat += $value * 90;
                    $sum += $value;
                }
            }
        }

        $result['food'] = $food;
        $radio = [];
        /** 加入各类食物的热卡分配占比 */
        foreach ($eachMeal as $item => $value) {
            $radio[$item] = ['heat' => intval($value * 90), 'than' => round($value * 90 / $heat * 100, 1)];
        }
        $result['radio'] = CalculatUtil::eachSwitch($radio);

        /** 计算碳水化合物 */
        $carbohydrates = CalculatUtil::countHotProportion($totalArray, $heat, 20, 7.4, 0.7, 7, 16, 20, 0, 6.5, 19, 4);

        /** 计算蛋白质 */
        $protein = CalculatUtil::countHotProportion($totalArray, $heat, 1.9, 5, 8, 9, 4.5, 1, 0, 3.2, 2.5, 4);

        /** 计算脂肪 */
        $fat = CalculatUtil::countHotProportion($totalArray, $heat, 0.2, 5.4, 6.7, 3.8, 0.7, 0.6, 10, 5.8, 0.5, 9);

        $powerThan = [
            "num" => "0",
            "weight" => "0",
            "carbohydrates" => $carbohydrates,
            "protein" => $protein,
            "fat" => $fat,
            "heat" => ""
        ];

        $result['power_than'] = $powerThan;

        $totalNum = [
            "num" => $sum,
            "weight" => "0",
            "carbohydrates" => $carbohydrates,
            "protein" => $protein,
            "fat" => $fat,
            "heat" => $heat
        ];

        $result['total_num'] = $totalNum;

        return $result;
    }

    public static function calculateRadio($distributionList)
    {
        $distribution = is_array($distributionList) ? $distributionList : json_decode($distributionList, true);

        $totalArray = [
            'breakfast' => 0,
            'dinner' => 0,
            'early_plus' => 0,
            'evening_plus' => 0,
            'lunch' => 0,
            'middle_plus' => 0,
        ];
        $sum = 0;
        foreach ($distribution as $key => $value) {
            $heat = 0;
            foreach ($value as $k => $v) {
                if ($k == 'total') {
                    $heat += $v;
                } else {
                    $v = $v == '' ? 0 : $v;
                    $totalArray[$k] += $v;
                }
            }

            $sum += $heat;
        }

        $radio = [];
        $kcal = $sum * 90;

        /** 加入各类食物的热卡分配占比 */
        foreach ($totalArray as $item => $value) {
            $radio[$item] = ['heat' => intval($value * 90), 'than' => round($value * 90 / $kcal * 100, 1)];
        }

        $radio = CalculatUtil::eachSwitch($radio);

        return $radio;
    }

    public static function countHotProportion($totalArray, $heat, $v1, $v2, $v3, $v4, $v5, $v6, $v7, $v8, $v9, $v10)
    {
        $count = ($v1 * $totalArray['potato_class'] + $v2 * $totalArray['milk_class'] + $v3 * $totalArray['meat_egg_class'] + $v4 * $totalArray['bean_class']
                + $v5 * $totalArray['vegetable_class'] + $v6 * $totalArray['fruit_class'] + $v7 * $totalArray['oil_class'] + $v8 * $totalArray['nuts_class'] + $v9 * $totalArray['cereal_class']) * $v10;

        return round(($count / $heat) * 100);
    }

    public static function eachSwitch($radio)
    {

        $mapper = [];
        foreach ($radio as $item => $value) {
            switch ($item) {
                case 'breakfast':
                    $mapper['breakfastKcal'] = $value;
                    break;
                case 'early_plus':
                    $mapper['breakfastPlusKcal'] = $value;
                    break;
                case 'lunch':
                    $mapper['lunchKcal'] = $value;
                    break;
                case 'middle_plus':
                    $mapper['lunchPlusKcal'] = $value;
                    break;
                case 'dinner':
                    $mapper['dinnerKcal'] = $value;
                    break;
                case 'evening_plus':
                    $mapper['dinnerPlusKcal'] = $value;
                    break;
            }
        }

        return $mapper;
    }

    /**
     * 孕期的热卡判断
     */
    public static function kcalRange($lastMenstrual, $recordDate, $totalKcal, $targetKcal)
    {
        // 根据日期判断孕周
        $week = week($lastMenstrual, strtotime($recordDate), 1);

        $baseKcal = $week < 14 ? 1600 : 1800;
        // 判断是否是警示
        if ($totalKcal < $baseKcal) {
            return 3;
        }

        // 判断是否是提醒
        if (($baseKcal <= $totalKcal && $totalKcal < $targetKcal - 90) || ($totalKcal > $targetKcal + 90)) {
            return 2;
        }

        // 否则为正常
        return 1;
    }

    /**
     * 非孕期热卡判断
     */
    public static function nonPregnancyKcalRange($totalKcal, $targetKcal)
    {
        // 小于1000为警示 女性减重
        if ($totalKcal < 1000) {
            return 3;
        }
        if ($totalKcal < $targetKcal + 90 || $totalKcal > $targetKcal + 90) {
            return 2;
        }

        // 否则为正常
        return 1;
    }


    /**
     * 计算减重的热卡
     */
    public static function dailyLcalorLoseWeight($sex, $weight, $height, $age, $level)
    {
        // sex 1 男； 2 女
        // 计算静息代谢率
        $value = 10 * $weight + 6.25 * $height - 5 * $age + ($sex == 1 ? 5 : -161);
        // 计算每日代谢的热量
        $value *= $level;
        // 就近取食物交换份热卡
        $value = self::dailylTargetCal($value, 'lose_weight_template');
        return $value;
    }
}