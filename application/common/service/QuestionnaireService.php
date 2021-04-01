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
use app\doctor\model\QuestionnaireModel;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;

class QuestionnaireService
{


    public static function getScreeningRecordInfo($type, $operationToken, $consumerId)
    {
        $bloodSugarModel = new BloodSugarModel();

        $result = [];
        switch ($type) {
            case 1 :
                $array = $bloodSugarModel->selectCommon('t_ffq_questionnaire_answer',
                    [
                        'operation_token' => $operationToken,
                        'consumer_id' => $consumerId,
                        'is_delete' => 0
                    ],
                    'question_id questionId, use_count useCount, use_type useType, per_use perUse');

                if (!empty($array)) {

                    foreach ($array as $item => $value) {
                        $result[$value['questionId']] = $value;
                    }

                    $questionnaireModel = new QuestionnaireModel();
                    $nutrition = $questionnaireModel->getReportNutrition($operationToken);
                    if (!empty($nutrition)) {
                        foreach ($nutrition as $item => $value) {
                            switch ($value['nutritionType']) {
                                case 1 : $questionCode = 33;break;
                                case 2 : $questionCode = 34;break;
                                case 3 : $questionCode = 35;break;
                                case 4 : $questionCode = 36;break;
                                case 5 : $questionCode = 37;break;
                            }

                            $result[$questionCode]['nutritionName'] = $value['nutritionName'];
                            $result[$questionCode]['brand'] = $value['brand'];
                            $result[$questionCode]['timeLong'] = $value['timeLong'];
                            $result[$questionCode]['dose'] = $value['dose'];
                        }
                    }
                }

                break;

            case 2 :
                $weiXin = new Weixin();
                $array = $weiXin->queryCommon('t_ffq_questionnaire_result',
                    [
                        'operation_token' => $operationToken,
                        'consumer_id' => $consumerId,
                        'is_delete' => 0
                    ], 'id, record_date recordDate, during_pregnancy duringPregnancy, ifnull(oil, 0) oil, ifnull(milk, 0) milk, ifnull(bean, 0) bean, ifnull(nuts, 0) nuts,  ifnull(lean_meat, 0) leanMeat, ifnull(use_animal_blood, 0) useAnimalBlood,  ifnull(fish_shrimp, 0) fishShrimp, ifnull(egg, 0) egg, ifnull(vegetables, 0) vegetables, ifnull(use_vegetables, 0) useVegetables, ifnull(fruit, 0) fruit, ifnull(valley_potato, 0) valleyPotato, ifnull(grains_beans, 0) grainsBeans, ifnull(potato_class, 0) potatoClass, ifnull(fried_noodles, 0) friedNoodles, ifnull(meat_egg, 0) meatEgg, 
                ifnull(processed_meat, 0) processedMeat, ifnull(pickled_vegetables, 0) pickledVegetables, 
                ifnull(snacks, 0) snacks, ifnull(drinks, 0) drinks, ifnull(drinks_sugar_free, 0) drinksSugarFree, ifnull(folic_acid, 0) folicAcid, ifnull(ca, 0) ca, ifnull(fe, 0) fe, ifnull(multivitamin, 0) multivitamin, ifnull(other_nutrition, 0) otherNutrition, other_remark otherRemark,
                is_send isSend, is_print isPrint, is_save isSave, doctor_advice doctorAdvice, current_gestational_week currentGestationalWeek, result_advice resultAdvice,
                nutrition_advice nutritionAdvice, life_advice lifeAdvice, sport_advice sportAdvice, weight_advice weightAdvice, current_births currentBirths, current_group currentGroup, fat_meat fatMeat, recipe, state, recipe_kcal recipeKcal, is_hidden_recipe isHiddenRecipe, recipe_category recipeCategory');
                if (!empty($array)) {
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
                    $animalBlood = trim($array['useAnimalBlood']);
                    $array['useAnimalBlood'] = $animalBlood{strlen($animalBlood) - 1} == 0 ? round($array['useAnimalBlood']) : $array['useAnimalBlood'];
                    $useVegetables = trim($array['useVegetables']);
                    $array['useVegetables'] = $useVegetables{strlen($useVegetables) - 1} == 0 ? round($array['useVegetables']) : $array['useVegetables'];
                }

                $questionnaireModel = new QuestionnaireModel();
                $nutrition = $questionnaireModel->getReportNutrition($operationToken);
                $array['nutritionFlag'] = empty($nutrition) ? 0 : 1;

                $result = $array;
                break;
        }

        return $result;
    }

    /**
     * 方法描述 ffq结构及建议
     *
     * @author   zhd
     * @date 2020-11-18 14:06:30
     * @name time
     * @param $ffq
     */
    public function ffqResultAndAdvice($ffq)
    {

        $result = [];

        // 获取分析的具体数值
        $value = config('questionnaire.analysis')[$ffq['duringPregnancy']];

        // 判断谷薯类
        $valleyPotato = $this->switchThree($ffq['valleyPotato'], $value['valleyPotato'], 'valleyPotato');
        $result['valleyPotato']['result'] = [$valleyPotato[0]];
        $result['valleyPotato']['advice'] = [$valleyPotato[1]];

        // 判断全谷物和杂豆
        $grainsBeans = $this->switchThree($ffq['grainsBeans'], $value['grainsBeans'], 'grainsBeans');
        array_push($result['valleyPotato']['result'], $grainsBeans[0]);
        array_push($result['valleyPotato']['advice'], $grainsBeans[1]);

        // 判断薯类
        $potatoClass = $this->switchThree($ffq['potatoClass'], $value['potatoClass'], 'potatoClass');
        array_push($result['valleyPotato']['result'], $potatoClass[0]);
        array_push($result['valleyPotato']['advice'], $potatoClass[1]);

        // 判断油炸面食
        $friedNoodles = $this->switchZero($ffq['friedNoodles'], [0], 'friedNoodles');
        array_push($result['valleyPotato']['result'], $friedNoodles[0]);
        array_push($result['valleyPotato']['advice'], $friedNoodles[1]);

        // 判断鱼禽蛋肉类
        $meatEgg = $this->switchThree($ffq['meatEgg'], $value['meatEgg'], 'meatEgg');
        $result['meatEgg']['result'] = [$meatEgg[0]];
        $result['meatEgg']['advice'] = [$meatEgg[1]];

        // 判断瘦畜禽肉
        $leanMeat = $this->switchThree($ffq['leanMeat'], $value['leanMeat'], 'leanMeat');
        array_push($result['meatEgg']['result'], $leanMeat[0]);
        array_push($result['meatEgg']['advice'], $leanMeat[1]);

        // 判断蛋类
        $egg = $this->switchTwo($ffq['egg'], [50, 50], 'egg');
        array_push($result['meatEgg']['result'], $egg[0]);
        array_push($result['meatEgg']['advice'], $egg[1]);

        // 判断动物血或肝脏
        $useAnimalBloodFlag = $ffq['useAnimalBlood'] >= 1 ? 1 : 2;
        $useAnimalBloodArray = config("ffq." . 'useAnimalBlood')[$useAnimalBloodFlag];
        array_push($result['meatEgg']['result'], $useAnimalBloodArray[0]);
        array_push($result['meatEgg']['advice'], $useAnimalBloodArray[1]);

        if ($ffq['fatMeat'] !== null) {
            $fatMeatFlag = $ffq['fatMeat'] === 0 ? 2 : 1;
            $fatMeatArray = config("ffq." . 'fatMeat')[$fatMeatFlag];
            array_push($result['meatEgg']['result'], $fatMeatArray[0]);
            array_push($result['meatEgg']['advice'], $fatMeatArray[1]);
        }

        // 判断鱼虾类
        $fishShrimp = $this->switchThree($ffq['fishShrimp'], $value['fishShrimp'], 'fishShrimp');
        array_push($result['meatEgg']['result'], $fishShrimp[0]);
        array_push($result['meatEgg']['advice'], $fishShrimp[1]);

        // 判断加工肉类
        $processedMeatFlag = $ffq['processedMeat'] > 0 ? 1 : 2;
        $processedMeat = config("ffq." . 'processedMeat')[$processedMeatFlag];
        array_push($result['meatEgg']['result'], $processedMeat[0]);
        array_push($result['meatEgg']['advice'], $processedMeat[1]);

        // 判断奶类
        $milk = $this->switchThree($ffq['milk'], $value['milk'], 'milk');
        $result['milk']['result'] = [$milk[0]];
        $result['milk']['advice'] = [$milk[1]];

        // 判断豆类
        $bean = $this->switchTwo($ffq['bean'], $value['bean'], 'bean');
        $result['bean']['result'] = [$bean[0]];
        $result['bean']['advice'] = [$bean[1]];

        // 判断蔬菜类
        $vegetables = $this->switchTwo($ffq['vegetables'], [300, 300], 'vegetables');
        $result['vegetables']['result'] = [$vegetables[0]];
        $result['vegetables']['advice'] = [$vegetables[1]];

        // 判断每周至少一次海藻类蔬菜
        $useVegetables = $this->switchTwo($ffq['useVegetables'], [1, 1], 'useVegetables');
        array_push($result['vegetables']['result'], $useVegetables[0]);
        array_push($result['vegetables']['advice'], $useVegetables[1]);

        // 判断腌制蔬菜
        $pickledVegetablesFlag = $ffq['pickledVegetables'] > 0 ? 1 : 2;
        $pickledVegetables = config("ffq." . 'pickledVegetables')[$pickledVegetablesFlag];
        array_push($result['vegetables']['result'], $pickledVegetables[0]);
        array_push($result['vegetables']['advice'], $pickledVegetables[1]);

        // 判断水果类
        $fruit = $this->switchThree($ffq['fruit'], $value['fruit'], 'fruit');
        $result['fruit']['result'] = [$fruit[0]];
        $result['fruit']['advice'] = [$fruit[1]];

        // 判断坚果
        $nutsFlag = $ffq['nuts'] < 10 ? 1 : 2;
        $nuts = config("ffq." . 'nuts')[$nutsFlag];
        $result['nuts']['result'] = [$nuts[0]];
        $result['nuts']['advice'] = [$nuts[1]];

        // 判断食用油
        $oilFlag = $ffq['oil'] > 30 ? 1 : 2;
        $oil = config("ffq." . 'oil')[$oilFlag];
        $result['oil']['result'] = [$oil[0]];
        $result['oil']['advice'] = [$oil[1]];

        // 判断饮料
        $drinks = $ffq['drinks'] == 0 ? 2 : 1;
        $drinks = config("ffq." . 'drinks')[$drinks];
        $result['drinks']['result'] = [$drinks[0]];
        $result['drinks']['advice'] = [$drinks[1]];

        // 判断零食
        $snacks = $ffq['snacks'] == 0 ? 2 : 1;
        $snacks = config("ffq." . 'snacks')[$snacks];
        $result['snacks']['result'] = [$snacks[0]];
        $result['snacks']['advice'] = [$snacks[1]];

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

        $supplementFlag = empty($remark) ? 2 : 1;
        $supplement = config("ffq." . 'supplement')[$supplementFlag];
        $result['supplement']['result'] = [sprintf($supplement[0], join('、', $remark))];
        $result['supplement']['advice'] = [$supplement[1]];

        return $result;
    }

    private function switchThree($value, $array, $str)
    {

        $flag = 0;
        if ($value < $array[0]) {
            $flag = 1;
        }
        if ($value >= $array[0] && $value <= $array[1]) {
            $flag = 2;
        }
        if ($value > $array[1]) {
            $flag = 3;
        }

        if ($flag != 0) {
            return config("ffq." . $str)[$flag];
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
            return config("ffq." . $str)[$flag];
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
            return config("ffq." . $str)[$flag];
        }

        return [];
    }

    public function getKcalRecipe($height, $bmi, $lastMenstrual, $recordDate)
    {
        // 体力活动水平默认为轻体力活动
        $weiXin = new Weixin();
        $daily =  CalculatUtil::dailylcal($height, $bmi, $lastMenstrual, 0, $recordDate);
        $kcal = CalculatUtil::dailylTargetCal($daily);
        /** 查询模板值对应的干预数据 */
        $distribution = $weiXin->queryCommon(
            't_nutrition_distribution',
            ['template_type' => $kcal, 'is_delete' => 0],
            'recipe'
        );

        $recipe = json_decode($distribution['recipe'], true);
        
        return [$recipe, $kcal];
    }
}