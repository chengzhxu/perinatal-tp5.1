<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/26 14:42
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\service\ReportCollectService;
use app\doctor\model\QuestionnaireModel;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;

class QuestionnaireService
{

    private $ffqConfig;

    public static function getScreeningRecordInfo($type, $operationToken, $consumerId, $birthId = 0)
    {
        $bloodSugarModel = new BloodSugarModel();

        if ( !$birthId) $birthId = findConsumerLastDeliveryId($consumerId);
        $result = [];
        switch ($type) {
            case 1 :
                $array = $bloodSugarModel->selectCommon('t_ffq_questionnaire_answer',
                    [
                        'operation_token' => $operationToken,
                        'consumer_id'     => $consumerId,
                        'delivery_id'     => $birthId,
                        'is_delete'       => 0
                    ],
                    'question_id questionId, use_count useCount, use_type useType, per_use perUse, food_type foodType, exchange_use exchangeUse, use_count count, use_type type, per_use value');

                if ( !empty($array)) {

                    foreach ($array as $item => $value) {
                        $result[$value['questionId']] = $value;
                    }

                    $questionnaireModel = new QuestionnaireModel();
                    $nutrition          = $questionnaireModel->getReportNutrition($operationToken);
                    if ( !empty($nutrition)) {
                        foreach ($nutrition as $item => $value) {
                            switch ($value['nutritionType']) {
                                case 1 :
                                    $questionCode = 33;
                                    break;
                                case 2 :
                                    $questionCode = 34;
                                    break;
                                case 3 :
                                    $questionCode = 35;
                                    break;
                                case 4 :
                                    $questionCode = 36;
                                    break;
                                case 5 :
                                    $questionCode = 37;
                                    break;
                            }

                            $result[$questionCode]['nutritionName'] = $value['nutritionName'];
                            $result[$questionCode]['brand']         = $value['brand'];
                            $result[$questionCode]['timeLong']      = $value['timeLong'];
                            $result[$questionCode]['dose']          = $value['dose'];
                        }
                    }
                }

                break;

            case 2 :
                $weiXin = new Weixin();
                $array  = $weiXin->queryCommon('t_ffq_questionnaire_result',
                    [
                        'operation_token' => $operationToken,
                        'consumer_id'     => $consumerId,
                        'delivery_id'     => $birthId,
                        'is_delete'       => 0
                    ], 'id, record_date recordDate, during_pregnancy duringPregnancy, ifnull(oil, 0) oil, ifnull(milk, 0) milk, ifnull(bean, 0) bean, ifnull(nuts, 0) nuts,  ifnull(lean_meat, 0) leanMeat, ifnull(use_animal_blood, 0) useAnimalBlood,  ifnull(fish_shrimp, 0) fishShrimp, ifnull(egg, 0) egg, ifnull(vegetables, 0) vegetables, ifnull(use_vegetables, 0) useVegetables, ifnull(fruit, 0) fruit, ifnull(valley_potato, 0) valleyPotato, ifnull(whole_grain, 0) wholeGrain, ifnull(grains_beans, 0) grainsBeans, ifnull(potato_class, 0) potatoClass, ifnull(fried_noodles, 0) friedNoodles, ifnull(meat_egg, 0) meatEgg, 
                ifnull(processed_meat, 0) processedMeat, ifnull(pickled_vegetables, 0) pickledVegetables, 
                ifnull(snacks, 0) snacks, ifnull(drinks, 0) drinks, ifnull(drinks_sugar_free, 0) drinksSugarFree, ifnull(folic_acid, 0) folicAcid, ifnull(ca, 0) ca, ifnull(fe, 0) fe, ifnull(multivitamin, 0) multivitamin, ifnull(other_nutrition, 0) otherNutrition, other_remark otherRemark,
                is_send isSend, is_print isPrint, is_save isSave, doctor_advice doctorAdvice, current_gestational_week currentGestationalWeek, result_advice resultAdvice,
                nutrition_advice nutritionAdvice, life_advice lifeAdvice, sport_advice sportAdvice, weight_advice weightAdvice, current_births currentBirths, current_group currentGroup, fat_meat fatMeat, recipe, state, recipe_kcal recipeKcal, is_hidden_recipe isHiddenRecipe, recipe_category recipeCategory, current_weight currentWeight, pregnancy_state pregnancyState');
                if ( !empty($array)) {
                    switch ($array['duringPregnancy']) {
                        case 'early' :
                            $array['duringPregnancyString'] = '孕早期膳食宝塔（0-12周）';
                            break;
                        case 'middle' :
                            $array['duringPregnancyString'] = '孕中期膳食宝塔（13-28周）';
                            break;
                        case 'late' :
                            $array['duringPregnancyString'] = '孕晚期膳食宝塔（29-40周）';
                            break;
                    }
                    $animalBlood             = trim($array['useAnimalBlood']);
                    $array['useAnimalBlood'] = $animalBlood{strlen($animalBlood) - 1} == 0 ? round($array['useAnimalBlood']) : $array['useAnimalBlood'];
                    $useVegetables           = trim($array['useVegetables']);
                    $array['useVegetables']  = $useVegetables{strlen($useVegetables) - 1} == 0 ? round($array['useVegetables']) : $array['useVegetables'];

                    $questionnaireModel     = new QuestionnaireModel();
                    $nutrition              = $questionnaireModel->getReportNutrition($operationToken);
                    $array['nutritionFlag'] = empty($nutrition) ? 0 : 1;
                }

                $result = $array;
                break;
        }

        return $result;
    }

    /**
     * 方法描述 ffq结构及建议
     *
     * @param $ffq
     * @author   zhd
     * @date 2020-11-18 14:06:30
     * @name time
     */
    public function ffqResultAndAdvice($ffq)
    {

        $result = [];
        switch ($ffq['pregnancyState']) {
            case Constant::PREGNANCY_STATE[0] :
                $this->ffqConfig = 'progestationffq.';
                break;
            case Constant::PREGNANCY_STATE[1] :
                $this->ffqConfig = 'ffq.';
                break;
            default :

        }
        // 获取分析的具体数值
        $value = config('questionnaire.analysis')[$ffq['duringPregnancy']];

        // 判断谷薯类
        $valleyPotato                     = $this->switchThree($ffq['valleyPotato'], $value['valleyPotato'], 'valleyPotato');
        $result['valleyPotato']['result'] = isset($valleyPotato[0]) ? [$valleyPotato[0]] : [];
        $result['valleyPotato']['advice'] = isset($valleyPotato[1]) ? [$valleyPotato[1]] : [];

        //谷类
        $wholeGrain = $this->switchThree($ffq['wholeGrain'], $value['wholeGrain'], 'wholeGrain');
        if (count($wholeGrain) > 1) {
            array_push($result['valleyPotato']['result'], $wholeGrain[0]);
            array_push($result['valleyPotato']['advice'], $wholeGrain[1]);
        }

        // 判断全谷物和杂豆
        $grainsBeans = $this->switchThree($ffq['grainsBeans'], $value['grainsBeans'], 'grainsBeans');
        if (count($grainsBeans) > 1) {
            array_push($result['valleyPotato']['result'], $grainsBeans[0]);
            array_push($result['valleyPotato']['advice'], $grainsBeans[1]);
        }

        // 判断薯类
        $potatoClass = $this->switchThree($ffq['potatoClass'], $value['potatoClass'], 'potatoClass');
        if (count($potatoClass) > 1) {
            array_push($result['valleyPotato']['result'], $potatoClass[0]);
            array_push($result['valleyPotato']['advice'], $potatoClass[1]);
        }

        // 判断油炸面食
        $friedNoodles = $this->switchZero($ffq['friedNoodles'], [0], 'friedNoodles');
        if (count($friedNoodles) > 1) {
            array_push($result['valleyPotato']['result'], $friedNoodles[0]);
            array_push($result['valleyPotato']['advice'], $friedNoodles[1]);
        }

        // 判断鱼禽蛋肉类
        $meatEgg                     = $this->switchThree($ffq['meatEgg'], $value['meatEgg'], 'meatEgg');
        $result['meatEgg']['result'] = isset($meatEgg[0]) ? [$meatEgg[0]] : [];
        $result['meatEgg']['advice'] = isset($meatEgg[1]) ? [$meatEgg[1]] : [];

        // 判断瘦畜禽肉
        $leanMeat = $this->switchThree($ffq['leanMeat'], $value['leanMeat'], 'leanMeat');
        if (count($leanMeat) > 1) {
            array_push($result['meatEgg']['result'], $leanMeat[0]);
            array_push($result['meatEgg']['advice'], $leanMeat[1]);
        }

        // 判断蛋类
        $egg = $this->switchTwo($ffq['egg'], [50, 50], 'egg');
        if (count($egg) > 1) {
            array_push($result['meatEgg']['result'], $egg[0]);
            array_push($result['meatEgg']['advice'], $egg[1]);
        }

        // 判断动物血或肝脏
        $useAnimalBloodFlag  = $ffq['useAnimalBlood'] >= 1 ? 1 : 2;
        $useAnimalBloodArray = config($this->ffqConfig . 'useAnimalBlood')[$useAnimalBloodFlag];
        if (count($useAnimalBloodArray) > 1) {
            array_push($result['meatEgg']['result'], $useAnimalBloodArray[0]);
            array_push($result['meatEgg']['advice'], $useAnimalBloodArray[1]);
        }

        if ($ffq['fatMeat'] !== NULL) {
            $fatMeatFlag  = $ffq['fatMeat'] === 0 ? 2 : 1;
            $fatMeatArray = config($this->ffqConfig . 'fatMeat')[$fatMeatFlag];
            if (count($fatMeatArray) > 1) {
                array_push($result['meatEgg']['result'], $fatMeatArray[0]);
                array_push($result['meatEgg']['advice'], $fatMeatArray[1]);
            }
        }

        // 判断鱼虾类
        $fishShrimp = $this->switchThree($ffq['fishShrimp'], $value['fishShrimp'], 'fishShrimp');
        if (count($fishShrimp) > 1) {
            array_push($result['meatEgg']['result'], $fishShrimp[0]);
            array_push($result['meatEgg']['advice'], $fishShrimp[1]);
        }

        // 判断加工肉类
        $processedMeatFlag = $ffq['processedMeat'] > 0 ? 1 : 2;
        $processedMeat     = config($this->ffqConfig . 'processedMeat')[$processedMeatFlag];
        if (count($processedMeat) > 1) {
            array_push($result['meatEgg']['result'], $processedMeat[0]);
            array_push($result['meatEgg']['advice'], $processedMeat[1]);
        }

        // 判断奶类
        $milk = $this->switchThree($ffq['milk'], $value['milk'], 'milk');

        $result['milk']['result'] = isset($milk[0]) ? [$milk[0]] : [];
        $result['milk']['advice'] = isset($milk[1]) ? [$milk[1]] : [];

        // 判断豆类
        $bean                     = $this->switchTwo($ffq['bean'], $value['bean'], 'bean');
        $result['bean']['result'] = isset($bean[0]) ? [$bean[0]] : [];
        $result['bean']['advice'] = isset($bean[1]) ? [$bean[1]] : [];

        // 判断蔬菜类
        $vegetables                     = $this->switchTwo($ffq['vegetables'], [300, 300], 'vegetables');
        $result['vegetables']['result'] = isset($vegetables[0]) ? [$vegetables[0]] : [];
        $result['vegetables']['advice'] = isset($vegetables[1]) ? [$vegetables[1]] : [];

        // 判断每周至少一次海藻类蔬菜
        $useVegetables = $this->switchTwo($ffq['useVegetables'], [1, 1], 'useVegetables');
        if (count($useVegetables) > 1) {
            array_push($result['vegetables']['result'], $useVegetables[0]);
            array_push($result['vegetables']['advice'], $useVegetables[1]);
        }

        // 判断腌制蔬菜
        $pickledVegetablesFlag = $ffq['pickledVegetables'] > 0 ? 1 : 2;
        $pickledVegetables     = config($this->ffqConfig . 'pickledVegetables')[$pickledVegetablesFlag];
        if (count($pickledVegetables) > 1) {
            array_push($result['vegetables']['result'], $pickledVegetables[0]);
            array_push($result['vegetables']['advice'], $pickledVegetables[1]);
        }

        // 判断水果类
        $fruit                     = $this->switchThree($ffq['fruit'], $value['fruit'], 'fruit');
        $result['fruit']['result'] = isset($fruit[0]) ? [$fruit[0]] : [];
        $result['fruit']['advice'] = isset($fruit[1]) ? [$fruit[1]] : [];

        // 判断坚果
        $nutsFlag                 = $ffq['nuts'] < 10 ? 1 : 2;
        $nuts                     = config($this->ffqConfig . 'nuts')[$nutsFlag];
        $result['nuts']['result'] = isset($nuts[0]) ? [$nuts[0]] : [];
        $result['nuts']['advice'] = isset($nuts[1]) ? [$nuts[1]] : [];

        // 判断食用油
        $oilFlag                 = $ffq['oil'] > 30 ? 1 : 2;
        $oil                     = config($this->ffqConfig . 'oil')[$oilFlag];
        $result['oil']['result'] = isset($oil[0]) ? [$oil[0]] : [];
        $result['oil']['advice'] = isset($oil[1]) ? [$oil[1]] : [];

        // 判断饮料
        $drinks                     = $ffq['drinks'] == 0 ? 2 : 1;
        $drinks                     = config($this->ffqConfig . 'drinks')[$drinks];
        $result['drinks']['result'] = isset($drinks[0]) ? [$drinks[0]] : [];
        $result['drinks']['advice'] = isset($drinks[1]) ? [$drinks[1]] : [];

        // 判断零食
        $snacks                     = $ffq['snacks'] == 0 ? 2 : 1;
        $snacks                     = config($this->ffqConfig . 'snacks')[$snacks];
        $result['snacks']['result'] = isset($snacks[0]) ? [$snacks[0]] : [];
        $result['snacks']['advice'] = isset($snacks[1]) ? [$snacks[1]] : [];

        // 判断补充剂
        $remark = [];
        if ($ffq['folicAcid'] == 1)
            array_push($remark, '叶酸');
        if ($ffq['ca'] == 1)
            array_push($remark, '钙剂');
        if ($ffq['fe'] == 1)
            array_push($remark, '铁剂');
        if ($ffq['multivitamin'] == 1)
            array_push($remark, '复合维生素');
        if ($ffq['otherNutrition'] == 1)
            array_push($remark, $ffq['otherRemark']);

        $supplementFlag                 = empty($remark) ? 2 : 1;
        $supplement                     = config($this->ffqConfig . 'supplement')[$supplementFlag];
        $result['supplement']['result'] = isset($supplement[0]) ? [sprintf($supplement[0], join('、', $remark))] : [];
        $result['supplement']['advice'] = isset($supplement[1]) ? [$supplement[1]] : [];

        return $result;
    }

    private function switchThree($value, $array, $str)
    {

        $flag = 0;
        if (is_array($array) && count($array) == 2) {
            if ($value < $array[0]) {
                $flag = 1;
            }
            if ($value >= $array[0] && $value <= $array[1]) {
                $flag = 2;
            }
            if ($value > $array[1]) {
                $flag = 3;
            }
        }
        if ($flag != 0) {
            return config($this->ffqConfig . $str)[$flag];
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
            return config($this->ffqConfig . $str)[$flag];
        }

        return [];
    }

    private function switchZero($value, $array, $str)
    {

        $flag = 0;
        if ($value > $array[0]) {
            $flag = 1;
        }
        if ($value == $array[0]) {
            $flag = 2;
        }

        if ($flag != 0) {
            return config($this->ffqConfig . $str)[$flag];
        }

        return [];
    }

    public function getKcalRecipe($height, $bmi, $lastMenstrual, $recordDate)
    {
        // 体力活动水平默认为轻体力活动
        $weiXin = new Weixin();
        $daily  = CalculatUtil::dailylcal($height, $bmi, $lastMenstrual, 0, $recordDate);
        $kcal   = CalculatUtil::dailylTargetCal($daily);
        /** 查询模板值对应的干预数据 */
        $distribution = $weiXin->queryCommon(
            't_nutrition_distribution',
            ['template_type' => $kcal, 'is_delete' => 0],
            'recipe'
        );

        $recipe = json_decode($distribution['recipe'], TRUE);

        return [$recipe, $kcal];
    }

    /**
     * 方法描述
     *
     * @param
     * @name time
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function operationFfqReport($param, $userInfo)
    {
        $birthId = !empty($userInfo['birthId']) ? $userInfo['birthId'] : findConsumerLastDeliveryId($userInfo['id']);

        if (isset($param['operationToken']) && $param['operationToken'] != '') {
            $report = QuestionnaireService::getScreeningRecordInfo(2, $param['operationToken'], $userInfo['id'], $birthId);
            if (empty($report)) {
                return [FALSE, '报告未找到'];
            }
        }

        $lastMenstrual = $userInfo['last_menstrual'];

        $weiXin = new Weixin();
        // 生成标识
        if (isset($param['operationToken']) && $param['operationToken'] != '') {
            $chars = $param['operationToken'];

            // 删除答案记录信息
            $weiXin->updateCommon('t_ffq_questionnaire_answer', ['operation_token' => $param['operationToken'], 'is_delete' => 0], ['is_delete' => 1]);

        } else {
            $chars = md5(uniqid(mt_rand(), TRUE) . time());
        }

        $result = [
            'consumerId'        => $userInfo['id'],
            'delivery_id'       => $birthId,
            'lastMenstrual'     => $lastMenstrual,
            'recordDate'        => date('Y-m-d', time()),
            'valleyPotato'      => 0,
            'wholeGrain'        => 0,
            'grainsBeans'       => 0,
            'potatoClass'       => 0,
            'friedNoodles'      => 0,
            'milk'              => 0,
            'bean'              => 0,
            'nuts'              => 0,
            'meatEgg'           => 0,
            'leanMeat'          => 0,
            'fishShrimp'        => 0,
            'egg'               => 0,
            'processedMeat'     => 0,
            'useAnimalBlood'    => 0,
            'vegetables'        => 0,
            'pickledVegetables' => 0,
            'useVegetables'     => 0,
            'fruit'             => 0,
            'oil'               => 0,
            'snacks'            => 0,
            'drinks'            => 0,
            'drinksSugarFree'   => 0,
            'operationToken'    => $chars,
            'editionRecord'     => 1,
            'pregnancyState'    => $userInfo['pregnancy_state']
        ];

        $config = config('questionnaire.common');

        $ffqNutritionRecord = [];

        foreach ($param['answerList'] as $item => $value) {

            $exchangeValue = NULL;
            switch ($value['questionId']) {
                // 38 为后来需求加的谷薯类 粥类
                case $value['questionId'] <= 8 || $value['questionId'] == 38:
                    // 计算谷类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local      = $config[$value['questionId']];

                    if (isset($value['foodType'])) {
                        if ($value['foodType'] == 2) {
                            $pre = round($valueLocal * ($local['value1'] / $local['value2']), 2);
                            //$result['valleyPotato'] = $result['valleyPotato'] + $pre;
                            $result['wholeGrain'] = $result['wholeGrain'] + $pre;

                            $exchangeValue = round($value['value'] * ($local['value1'] / $local['value2']), 2);
                        } else {
                            //$result['valleyPotato'] = $result['valleyPotato'] + $value['value'];
                            $result['wholeGrain'] = $result['wholeGrain'] + $value['value'];
                        }
                    } else {
                        $pre = round($valueLocal * ($local['value1'] / $local['value2']), 2);
                        //$result['valleyPotato'] = $result['valleyPotato'] + $pre;
                        $result['wholeGrain'] = $result['wholeGrain'] + $pre;

                        $exchangeValue = round($value['value'] * ($local['value1'] / $local['value2']), 2);
                    }

                    // 计算全谷物和杂豆
                    if ($value['questionId'] == 7 || $value['questionId'] == 8) {
                        $result['grainsBeans'] = $result['grainsBeans'] + $valueLocal;
                    }

                    // 计算薯类
//                    if ($value['questionId'] == 9) {
//                        $result['potatoClass'] = $result['potatoClass'] + $valueLocal;
//                    }

                    // 计算油炸面食
//                    if ($value['questionId'] == 10) {
//                        $result['friedNoodles'] = $result['friedNoodles'] + $valueLocal;
//                    }
                    break;

                case $value['questionId'] == 9:                 // 计算薯类
                    $valueLocal            = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['potatoClass'] = $result['potatoClass'] + $valueLocal;
                    break;

                case $value['questionId'] == 10:                 // 计算油炸面食
                    $valueLocal             = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['friedNoodles'] = $result['friedNoodles'] + $valueLocal;
                    break;

                case $value['questionId'] <= 16 && $value['questionId'] >= 11 :
                    // 计算鱼禽蛋肉类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    // 计算瘦畜禽肉
                    if ($value['questionId'] == 11 || $value['questionId'] == 12) {
                        $result['leanMeat'] = $result['leanMeat'] + $valueLocal;
                    }

                    // 计算鱼虾类
                    if ($value['questionId'] == 15) {
                        $result['fishShrimp'] = $result['fishShrimp'] + $valueLocal;
                    }

                    // 计算蛋类
                    if ($value['questionId'] == 16) {
                        // 一个鸡蛋为55克
                        $result['egg'] = round($result['egg'] + $valueLocal * 55, 2);
                    }

                    // 计算加工肉类
                    if ($value['questionId'] == 13) {
                        $result['processedMeat'] = $result['processedMeat'] + $valueLocal;
                    }

                    // 计算动物血或肝脏频次
                    if ($value['questionId'] == 14) {
                        $result['useAnimalBlood'] = $this->exchangForWeek($value['type'], 1, $value['count'], 1);
                    }

                    // 计算鱼禽蛋肉类
                    if ($value['questionId'] == 16) {
                        $result['meatEgg'] = round($result['meatEgg'] + $result['egg'], 2);
                    } else {
                        $result['meatEgg'] = round($result['meatEgg'] + $valueLocal, 2);
                    }
                    break;

                case $value['questionId'] <= 20 && $value['questionId'] >= 17 :
                    // 计算奶类
                    $valueLocal     = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local          = $config[$value['questionId']];
                    $result['milk'] = $result['milk'] + round($valueLocal * ($local['value1'] / $local['value2']), 2);
                    break;

                case $value['questionId'] >= 21 && $value['questionId'] <= 24 :
                    // 计算大豆
                    $valueLocal     = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local          = $config[$value['questionId']];
                    $result['bean'] = $result['bean'] + round($valueLocal * ($local['value1'] / $local['value2']), 2);
                    break;

                case $value['questionId'] >= 25 && $value['questionId'] <= 27 :
                    // 计算蔬菜类
                    $val                  = !empty($value['value']) ? $value['value'] : 1;
                    $valueLocal           = $this->exchangForDay($value['type'], $val, $value['count']);
                    $result['vegetables'] = $result['vegetables'] + $valueLocal;

                    // 计算腌制蔬菜
                    if ($value['questionId'] == 26) {
                        $result['pickledVegetables'] = $result['pickledVegetables'] + $valueLocal;
                    }

                    // 计算海藻类蔬菜频率
                    if ($value['questionId'] == 27) {
                        $result['useVegetables'] = $this->exchangForWeek($value['type'], $val, $value['count'], 1);
                    }
                    break;

                case $value['questionId'] == 28 :
                    // 计算水果类
                    $valueLocal      = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['fruit'] = $result['fruit'] + $valueLocal;
                    break;

                case $value['questionId'] == 29 :
                    // 计算坚果类
                    $valueLocal     = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['nuts'] = $result['nuts'] + $valueLocal;
                    break;

                case $value['questionId'] == 30 :
                    // 计算食用油
                    $result['oil'] = $value['value'];
                    break;

                case $value['questionId'] == 31 :
                    // 零食 频次
                    $result['snacks'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['questionId'] == 32 :
                    // 有糖饮料 频次
                    $result['drinks'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['questionId'] == 39 :
                    // 无糖饮料 频次
                    $result['drinksSugarFree'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['questionId'] == 33 :
                    // 叶酸
                    $result['folicAcid']  = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(1, $value);
                    break;
                case $value['questionId'] == 34 :
                    // 钙剂
                    $result['ca']         = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(2, $value);
                    break;
                case $value['questionId'] == 35 :
                    // 铁剂
                    $result['fe']         = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(3, $value);
                    break;
                case $value['questionId'] == 36 :
                    // 复合营养剂
                    $result['multivitamin'] = 1;
                    $ffqNutritionRecord[]   = $this->ffqNutrition(4, $value);
                    break;
                case $value['questionId'] == 37 :
                    // 其他营养剂
                    $result['otherNutrition'] = 1;
                    $result['otherRemark']    = $value['nutritionName'];
                    $ffqNutritionRecord[]     = $this->ffqNutrition(5, $value);
                    break;

                case $value['questionId'] == 40 :
                    // 肥肉食用习惯
                    $result['fatMeat'] = $value['type'];
                    break;

                case $value['questionId'] == 41 :
                    // 包子
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
//                    $result['valleyPotato'] = $result['valleyPotato'] + round($valueLocal * 2 / 3, 2);
                    $result['wholeGrain'] = $result['wholeGrain'] + round($valueLocal * 2 / 3, 2);
                    $result['meatEgg']    = $result['meatEgg'] + round($valueLocal / 3, 2);
                    break;

                case $value['questionId'] == 42 :
                    // 饺子
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
//                    $result['valleyPotato'] = $result['valleyPotato'] + round($valueLocal * 2 / 5, 2);
                    $result['wholeGrain'] = $result['wholeGrain'] + round($valueLocal * 2 / 5, 2);
                    $result['meatEgg']    = $result['meatEgg'] + round($valueLocal * 3 / 5, 2);
                    break;
            }

            $insert = [
                'consumer_id'     => $userInfo['id'],
                'delivery_id'     => $birthId,
                'operation_token' => $chars,
                'question_id'     => $value['questionId'],
                'use_count'       => isset($value['count']) ? $value['count'] : 0,
                'use_type'        => isset($value['type']) ? $value['type'] : '',
                'per_use'         => isset($value['value']) ? $value['value'] : 0,
                'food_type'       => isset($value['foodType']) ? $value['foodType'] : NULL,
                'exchange_use'    => $exchangeValue,
            ];

            $weiXin->insertCommon('t_ffq_questionnaire_answer', $insert);
        }

        if (isset($param['nowWeight']) && $param['nowWeight'] !== '') {
            // 添加当前体重信息
            $consumer = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);
            (new WeightService)->day($consumer, date('Y-m-d'), $param['nowWeight']);
        }

        /** 加载最近记录的体重 */
        $lastWeight = (new WeightService)->lastWeight($userInfo['id']);
        if ( !is_null($lastWeight)) {
            $result['currentWeight'] = $lastWeight->weight;
        }

        if (isset($param['operationToken']) && $param['operationToken'] != '') {

            // 删除ffq营养剂量记录表信息
            $weiXin->updateCommon('t_ffq_nutrition_record', ['report_id' => $report['id'], 'is_delete' => 0], ['is_delete' => 1]);

            // 删除运动和生活方式的记录
            $weiXin->updateCommon('t_standard_record',
                ['report_id' => $report['id'], 'is_delete' => 0, 'consumer_id' => $userInfo['id'], 'delivery_id' => $birthId],
                ['is_delete' => 1]);

            $weiXin->updateCommon('t_standard_record_info',
                ['report_id' => $report['id'], 'delivery_id' => $birthId, 'is_delete' => 0, 'consumer_id' => $userInfo['id']],
                ['is_delete' => 1]);

            $result['state'] = 1;
            $weiXin->updateCommon('t_ffq_questionnaire_result', ['operation_token' => $param['operationToken'], 'is_delete' => 0], CommonUtil::camelCaseToLine($result));
            $reportId = $report['id'];
        } else {
            $reportId = $weiXin->insertCommon('t_ffq_questionnaire_result', CommonUtil::camelCaseToLine($result));
            (new ReportCollectService())->syncReport($userInfo['id'], $birthId, $reportId, 'ffq');
        }

        $endGestationalWeek = getGestationalWeek($userInfo['last_menstrual'], date('Y-m-d', time()));

        if ( !empty($ffqNutritionRecord)) {
            foreach ($ffqNutritionRecord as $item => $value) {
                $ffqNutritionRecord[$item]['report_id'] = $reportId;
            }

            $weiXin->insertAllCommon('t_ffq_nutrition_record', $ffqNutritionRecord);
        }

        $uuid = uuid();
        // 加入生活方式的记录
        if (isset($param['lifeList']) && $param['lifeList'] != NULL && $userInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
            StandardRecordService::standardRecord($param['lifeList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', $reportId, 1, 1, $uuid, '', $userInfo['birthId']);
        }

        // 加入运动方式的记录
        if (isset($param['sportList']) && $param['sportList'] != NULL && $userInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
            StandardRecordService::standardRecord($param['sportList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', $reportId, 2, 1, $uuid, $userInfo['group_label'], $userInfo['birthId']);
        }

        (new ReportAnalyzeService())->handle($userInfo['id'], $userInfo['pregnancy_state'], 'ffq', $reportId);

        return [TRUE, $result];
    }

    private function exchangForDay($type, $value, $count)
    {
        switch ($type) {
            case 1:
                return $value * $count;
                break;

            case 2:
                return round($value * $count / 7, 2);
                break;

            case 3:
                return round($value * $count / 30, 2);
                break;

            case 4:
                return 0;
                break;
        }
    }

    private function exchangForWeek($type, $value, $count, $f = 0)
    {
        switch ($type) {
            case 1:
                return $value * $count * 7;
                break;

            case 2:
                return round($value * $count, $f);
                break;

            case 3:
                return round($value * $count / 4, $f);
                break;

            case 4:
                return 0;
                break;
        }
    }

    private function ffqNutrition($type, $value)
    {

        return ['nutrition_type' => $type, 'brand' => $value['brand'], 'time_long' => $value['timeLong'], 'dose' => $value['dose'], 'nutrition_name' => isset($value['nutritionName']) ? $value['nutritionName'] : NULL];
    }
}