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
                is_send isSend, is_print isPrint, is_save isSave, doctor_advice doctorAdvice, current_gestational_week currentGestationalWeek');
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
                $result = $array;
                break;
        }

        return $result;
    }
}