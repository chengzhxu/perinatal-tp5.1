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
                    ], 'record_date recordDate, during_pregnancy duringPregnancy, oil, milk, bean, nuts, meat_egg meatEgg, lean_meat leanMeat, fish_shrimp fishShrimp,
                egg, processed_meat processedMeat, use_animal_blood useAnimalBlood, vegetables, pickled_vegetables pickledVegetables, use_vegetables useVegetables, fruit, 
                cooking_oil cookingOil, snacks, drinks, folic_acid folicAcid, ca, fe, multivitamin, other_nutrition otherNutrition, other_remark otherRemark,
                is_send isSend, is_print isPrint, is_save isSave, doctor_advice doctorAdvice');
                $result = CommonUtil::convertUnderline1($array);
                break;
        }

        return $result;
    }
}