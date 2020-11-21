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


class AccurateMethodService
{

    public function accurateAnalysis($otherNutrients, $currentIntake, $dayNutrientIntake, $week)
    {

        // 分析三大营养素摄入情况
        $result = [];
        if ($currentIntake['cho'] < 130) {
            $array = config('nutrition.analysis.nutrients')['value']['cho'];
            $result['nutrients']['value']['cho']['result'] = $array[0];
            $result['nutrients']['value']['cho']['advice'] = $array[1];
        }elseif ($currentIntake['protein'] < 70) {
            $array = config('nutrition.analysis.nutrients')['value']['protein'];
            $result['nutrients']['value']['cho']['result'] = $array[0];
            $result['nutrients']['value']['cho']['advice'] = $array[1];
        } else {
            $result['nutrients']['value']['cho']['result'] = config('nutrition.analysis.nutrients')['value']['yes'][0];
            $result['nutrients']['value']['cho']['advice'] = '';
        }

        // 分析三大营养素摄入比例情况
        if ($dayNutrientIntake['cho'] < 50 || $dayNutrientIntake['cho'] > 65 ||  $dayNutrientIntake['fat'] < 20 || $dayNutrientIntake['fat'] > 30) {
            $no = config('nutrition.analysis.nutrients')['proportion']['no'];
            $result['nutrients']['proportion']['cho']['result'] = $no[0];
            $result['nutrients']['proportion']['cho']['advice'] = $no[1];
        } else {
            $yes = config('nutrition.analysis.nutrients')['proportion']['yes'];
            $result['nutrients']['proportion']['cho']['result'] = $yes[0];
            $result['nutrients']['proportion']['cho']['advice'] = $yes[1];
        }

        // 分析其他营养素
        $other = [];
        if ($otherNutrients['dietFiber'] < 25) {
            $other['dietFiber'] = ['result' => '您的膳食纤维摄入不足', ];
        }

        // 膳食纤维
        $other['dietFiber'] = $this->switchTwo($otherNutrients['dietFiber'], [25, 25], 'dietFiber');

        // 钙
        $other['ca'] = $this->switchThree($otherNutrients['ca'], [config('nutrition.ca')['pregnant_value'][$week], config('nutrition.ca')['max_intake'][$week]], 'ca');

        // 铁
        $other['fe'] = $this->switchThree($otherNutrients['fe'], [config('nutrition.fe')['pregnant_value'][$week], config('nutrition.fe')['max_intake'][$week]], 'fe');

        // 碘
        $other['i'] = $this->switchThree($otherNutrients['i'], [config('nutrition.i')['pregnant_value'][$week], config('nutrition.i')['max_intake'][$week]], 'i');

        // vit a
        $other['vitA'] = $this->switchThree($otherNutrients['vitA'], [config('nutrition.vitA')['pregnant_value'][$week], config('nutrition.vitA')['max_intake'][$week]], 'vitA');

        // vit d
        $other['vitD'] = $this->switchThree($otherNutrients['vitD'], [config('nutrition.vitD')['pregnant_value'][$week], config('nutrition.vitD')['max_intake'][$week]], 'vitD');

        // 维生素B1
        $other['thiamin'] = $this->switchTwo($otherNutrients['thiamin'], [config('nutrition.thiamin')['pregnant_value'][$week], config('nutrition.thiamin')['max_intake'][$week]], 'thiamin');

        // 叶酸
        $other['folate'] = $this->switchThree($otherNutrients['folate'], [config('nutrition.folate')['pregnant_value'][$week], config('nutrition.folate')['max_intake'][$week]], 'folate');

        $template = ['vitE', 'vitK', 'riboflavin', 'b6', 'b12', 'vitC', 'zn', 'se', 'choline'];
        $list1 = [];
        foreach ($template as $item => $value) {
            if ($otherNutrients[$value] < config('nutrition.' . $value)['pregnant_value'][$week]) {
                array_push($list1, config('nutrition.' . $value)['chinese_name']);
            }
        }

        $set['otherLow'] = empty($list1) ? [] : ['name' => ['']];

        $list2 = [];
        foreach ($template as $item => $value) {
            if ($otherNutrients[$value] > config('nutrition.' . $value)['max_intake']) {
                array_push($list2, config('nutrition.' . $value)['chinese_name']);
            }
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
}