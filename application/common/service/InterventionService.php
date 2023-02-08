<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/6/4 14:35
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\repo\WxConsumerInfoRepo;
use app\doctor\model\InterventionModel;
use app\doctor\model\RiskScreeningModel;
use app\doctor\model\StudioModel;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Send;
use think\facade\Cache;

class InterventionService
{

    use Send;

    private $interventionModel;
    private $weiXin;

    public function __construct()
    {
        $this->interventionModel = new InterventionModel();
        $this->weiXin            = new Weixin();
    }

    /**
     * 方法描述
     *
     * @param $param
     * @author   zhd
     * @date 2021-06-04 14:58:30
     * @name time
     */
    public function initInterventionInfo($param, $consumerInfo, $doctorInfo, $birthId = '')
    {
        // 查询最近的OGTT数据
        $ogttArray = $this->getLastOgtt($param['consumerId'], $birthId);

        // 获取最后一次体重信息
        $lastWeight                = $this->interventionModel->queryConsumerLastWeight($param['consumerId'], $birthId);
        $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $lastWeight['weight']);
        if (isset($consumerInfo['pregnancyWeight']) && $consumerInfo['pregnancyWeight'] != '') {
            $consumerInfo['weightDifference'] =
                str_replace(Constant::REPLACE_NUMBER, '', sprintf("%.2f", ($lastWeight['weight'] * 100 - $consumerInfo['pregnancyWeight'] * 100) / 100));
        }

        $bmi = $this->bmi($consumerInfo);

        $createTime = date('Y-m-d', time());
        $consumer   = WxConsumerInfoRepo::getConsumerBy($param['consumerId']);
        $weightDate = (new WeightService())->weightCurves('doctor', $consumer, $createTime, '', $birthId);

        // 进行分组处理逻辑
        $consumerInfo['bmi']             = $bmi;
        $consumerInfo['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);
        $consumerInfo['ogtt']            = $ogttArray;
        $consumerInfo['weightReport']    = $weightDate;
        $consumerInfo['groupLabel']      = $this->switchPregnancyGroup($consumerInfo['pregnancyState'], $consumerInfo['groupLabel']);
        $consumerInfo['age']             = birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', time()));

        $week                      = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
        $consumerInfo['pregnancy'] = $week == 'mid' ? 'middle' : $week;

        $result = $this->initGroupHandle($consumerInfo, $param, $doctorInfo);

        return $result;
    }

    public function getInterventionInfo($param, $consumerInfo, $isStore = FALSE, $birthId = '')
    {
        $data = $this->interventionModel->selectInterventionInfo($param['interventionId']);

        if (empty($data)) {
            self::returnMsg(4400);
        }

        // 查询报告创建人的科室和门诊
        $hospitalInfo                   = $this->weiXin->selectHosOut($data['doctorId']);
        $consumerInfo['hospitalName']   = $hospitalInfo['hospitalName'];
        $consumerInfo['outpatientName'] = $hospitalInfo['outpatientName'];

        $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $data['currentWeight']);

        $bmi                 = $this->bmi($consumerInfo);
        $consumerInfo['bmi'] = $bmi;

        $consumer                     = WxConsumerInfoRepo::getConsumerBy($param['consumerId']);
        $weightDate                   = (new WeightService())->weightCurves('doctor', $consumer, $data['createTime'], '', $birthId);
        $consumerInfo['weightReport'] = $weightDate;

        $week                       = getGestationalWeek($consumerInfo['lastMenstrual'], $data['createTime']);
        $consumerInfo['pregnancy']  = $week == 'mid' ? 'middle' : $week;
        $consumerInfo['groupLabel'] = $data['currentGroup'];

        $result = $this->getGroupHandle($data, $consumerInfo, $birthId);

        //医院商城配置
        if ($isStore) {
            $cHospital = (new HospitalModel())->findConsumerHospitalIfo($consumerInfo['consumerId'], 'hospital.id');
            if ($cHospital) $result['store'] = (new HospitalStoreService())->findStoreByHospital($cHospital['id'], 'gdm', $data['currentGroup'], $data['pregnancyState']);
        }

        //高危标签
        $highRiskIllnessLabel = [];
        if ($data['currentGroup'] == Constant::HIGH_RISK_GROUP) {
            $illnessLabel = (new EvaluationService())->getIllnessLabels($consumerInfo['consumerId'], $data['currentGroup'], $birthId);
            if ($illnessLabel) $highRiskIllnessLabel = array_values($illnessLabel);
        }
        $result['highRiskIllnessLabel'] = $highRiskIllnessLabel;

        return $result;
    }

    public function initGroupHandle($consumerInfo, $param, $doctorInfo)
    {

        // 查询疾病信息
        $illness = [];
        switch ($consumerInfo['sourceType']) {
            case Constant::INTERVENTION_TYPE[0] :
                $resIllness   = (new StudioModel())->selectConsumerInfo($consumerInfo['consumerId']);
                $illnessArray = explode(',', $resIllness[0]['illnessLabel']);
                foreach ($illnessArray as $item => $value) {
                    $illness[$item] = $value;
                }
                break;
            case Constant::INTERVENTION_TYPE[1] :
                if (isset($consumerInfo['riskIllness']) && $consumerInfo['riskIllness'] != '') {
                    $screeningIllness = json_decode($consumerInfo['riskIllness'], TRUE);
                    if (isset($screeningIllness['medical_history']) && $screeningIllness['medical_history'] != []) {
                        $illness = $screeningIllness['medical_history'];
                    }
                    unset($consumerInfo['riskIllness']);
                }
                $consumerInfo['births'] = (new RiskScreeningModel())->getRiskScreeningBirths($consumerInfo['consumerId']);
                break;
            default :

        }

        $highRiskIllnessLabel = [];
        switch ($consumerInfo['groupLabel']) {
            case Constant::LOW_RISK_GROUP :

            case Constant::OTHER_DISEASE_GROUP :
                $consumerInfo['illness'] = $illness;

                return ['consumerInfo' => $consumerInfo];

            case Constant::HIGH_RISK_GROUP :
            case Constant::DISEASE_GROUP :

                /** 计算热卡 */
                if (isset($param['hotCardValue']) && $param['hotCardValue'] != NULL) {
                    $kcal = $param['hotCardValue'];
                } else {
                    /** 查询相应体力活动水平的值 */
                    $itemValue = $this->weiXin->queryCommon('t_sys_dict_item', ['item_key' => $param['physicalActivityLevel'], 'is_delete' => 0], 'item_value');
                    if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
                        $daily = CalculatUtil::dailylcal($consumerInfo['height'], $consumerInfo['bmi'], $consumerInfo['lastMenstrual'], $itemValue['item_value']);
                    } else {
                        $daily = CalculatUtil::dailylcal($consumerInfo['height'], $consumerInfo['bmi'], $consumerInfo['lastMenstrual'], $itemValue['item_value'], '', 1);
                    }

                    $kcal = CalculatUtil::dailylTargetCal($daily);
                }

                $distribution['consumerInfo'] = $consumerInfo;
                /** 热卡 */
                $distribution['calorie'] = $kcal;
                // 加入ogtt数据
                $distribution['ogtt'] = $distribution['consumerInfo']['ogtt'];
                unset($distribution['consumerInfo']['ogtt']);

                // 加入ogtt的原始分组
                $birthId                            = findConsumerLastDeliveryId($consumerInfo['consumerId']);
                $groupLog                           = $this->weiXin->queryCommonOrder('t_log_group',
                    ['consumer_id' => $consumerInfo['consumerId'], 'delivery_id' => $birthId, 'is_delete' => 0, 'is_ogtt' => 1,],
                    'group_label groupLabel, original_group_label originalGroupLabel', 'id desc');
                $distribution['originalGroupLabel'] = empty($groupLog) ? '' : $groupLog['originalGroupLabel'];

                /** 查询食物交换表模板 */
                $distribution['foodTemplateList'] = $this->queryDietTemplate();
                $distribution['foodList']         = $this->customFoodList($param['operationToken']);

                if (isset($param['foodExchange']) && $param['foodExchange'] != NULL) {
                    $arr = json_decode($param['foodExchange'], TRUE);
                    if ( !empty($arr) && $arr != NULL)
                        foreach ($arr as $item => $value)
                            $distribution['foodTemplateList'][$item] = array_merge($distribution['foodTemplateList'][$item], $value);
                }

                // 加入体重数据
                $distribution['weightReport'] = $distribution['consumerInfo']['weightReport'];
                $distribution['weightReport']['lastWeightInfo'] =
                (new WeightService())->fetchLastWeightList($consumerInfo['consumerId'], $consumerInfo['pregnancyWeight'], $consumerInfo['bmi'], $birthId);
                unset($distribution['consumerInfo']['weightReport']);

                $distribution['illness'] = $illness;

                if ($consumerInfo['groupLabel'] == Constant::HIGH_RISK_GROUP) {
                    $illnessLabel = (new EvaluationService())->getIllnessLabels($consumerInfo['consumerId'], $consumerInfo['groupLabel'], $birthId);
                    if ($illnessLabel) $highRiskIllnessLabel = array_values($illnessLabel);
                }
                $distribution['highRiskIllnessLabel'] = $highRiskIllnessLabel;

                return $distribution;
        }
    }

    public function getGroupHandle($interventionInfo, $consumerInfo, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerInfo['consumerId']);
        /** 设置用户当时的生化指标 */
        $biochemical = [
            'physicalActivityLevel' => $interventionInfo['physicalActivityLevel'],
            'fastingPlasmaGlucose'  => $interventionInfo['fastingPlasmaGlucose'] == '0.00' ? " " : $interventionInfo['fastingPlasmaGlucose'],
            'oneHourBloodGlucose'   => $interventionInfo['oneHourBloodGlucose'] == '0.00' ? " " : $interventionInfo['oneHourBloodGlucose'],
            'twoHourBloodGlucose'   => $interventionInfo['twoHourBloodGlucose'] == '0.00' ? " " : $interventionInfo['twoHourBloodGlucose'],
        ];

        /** 设置用户当时的孕周体重 */
        $consumerInfo['gestationalWeek'] = $interventionInfo['currentGestationalWeek'];

        /** 设置生成报告时 用户当时的体重 */
        $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $interventionInfo['currentWeight']);

        /** 设置生成报告时 用户当时的体重差值 */
        if ($consumerInfo['pregnancyWeight'] != '') {
            $consumerInfo['weightDifference'] =
                str_replace(Constant::REPLACE_NUMBER, '', sprintf("%.2f", $interventionInfo['currentWeight'] - $consumerInfo['pregnancyWeight']));
        }

        $consumerInfo['births']         = $interventionInfo['currentBirths'];
        $consumerInfo['age']            = birthdayAccurate($consumerInfo['birthDate'], $interventionInfo['createTime']);
        $consumerInfo['pregnancyState'] = $interventionInfo['pregnancyState'];

        // 将权限信息加入结果中
        $permissions = [
            'tableEachMeal'      => $interventionInfo['tableEachMeal'],
            'recipesCase'        => $interventionInfo['recipesCase'],
            'exchangeFoodTable'  => $interventionInfo['exchangeFoodTable'],
            'exerciseAdvice'     => $interventionInfo['exerciseAdvice'],
            'giFoodTable'        => $interventionInfo['giFoodTable'],
            'doctorAdviceValue'  => $interventionInfo['doctorAdviceValue'],
            'printFunction'      => $interventionInfo['printFunction'],
            'foodExchangeMethod' => $interventionInfo['foodExchangeMethod'],
        ];

        // 设置疾病信息
        $illness = json_decode($interventionInfo['illnessLabel'], TRUE) == NULL ? [] : json_decode($interventionInfo['illnessLabel'], TRUE);

        $giTable = $this->getGiTable();

        switch ($consumerInfo['groupLabel']) {
            case Constant::LOW_RISK_GROUP :
            case Constant::OTHER_DISEASE_GROUP :

                $consumerInfo['biochemical']   = $biochemical;
                $consumerInfo['doctorAdvice']  = $interventionInfo['doctorAdvice'];
                $consumerInfo['permissions']   = $permissions;
                $consumerInfo['illness']       = $illness;
                $consumerInfo['giLowTable']    = $giTable['giLowTable'];
                $consumerInfo['giMediumTable'] = $giTable['giMediumTable'];

                return ['consumerInfo' => $consumerInfo];
                break;

            case Constant::HIGH_RISK_GROUP :
            case Constant::DISEASE_GROUP :

                if ( !isset($distribution['oldRecipe'])) {
                    $cardTemplate              = (new StudioService())->hotCardTemplate($interventionInfo['hotCardValue']);
                    $distribution['oldRecipe'] = $cardTemplate ? $cardTemplate['oldRecipe'] : '';
                }
                $distribution['consumerInfo'] = $consumerInfo;
                $distribution['biochemical']  = $biochemical;
                $distribution['calorie']      = $interventionInfo['hotCardValue'];
                $distribution['foodList']     = json_decode($interventionInfo['foodExchange'], TRUE);

                if ($interventionInfo['distributionList'] != NULL && $interventionInfo['distributionList'] != 'null') {
                    $distribution['distributionList'] = json_decode($interventionInfo['distributionList'], TRUE);
                    if ( !is_array($distribution['distributionList'])) {
                        $distribution['distributionList'] = json_decode($distribution['distributionList'], TRUE);
                    }
                }

                if ($interventionInfo['weightRatio'] != NULL) {
                    $weightRatio = json_decode($interventionInfo['weightRatio'], TRUE);
                    if (strpos($interventionInfo['weightRatio'], '千卡') === FALSE && !empty($weightRatio['food'])) {
                        foreach ($weightRatio['food'] as $item => $value)
                            $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
                    }
                    $distribution['weightRatio'] = $weightRatio;
                }

                /** 设置建立报告时的分组 */
                $distribution['consumerInfo']['groupLabel'] = $interventionInfo['currentGroup'];

                $distribution['illness'] = $illness;

                // 如果一日食谱举例值为空 则加载老食谱举例值
                if ( !is_array($distribution['oldRecipe'])) {
                    $distribution['oldRecipe'] = json_decode($distribution['oldRecipe'], TRUE);
                }
                $distribution['recipe'] = $interventionInfo['recipe'] == NULL ? $distribution['oldRecipe'] : json_decode($interventionInfo['recipe'], TRUE);
                unset($distribution['oldRecipe']);

                /** 查询食物交换表模板 */
                $distribution['foodTemplateList'] = $this->queryDietTemplate();

                // 加入体重数据
                $distribution['weightReport']                   = $distribution['consumerInfo']['weightReport'];
                $distribution['weightReport']['lastWeightInfo'] =
                    (new WeightService())->fetchLastWeightList($consumerInfo['consumerId'], $consumerInfo['pregnancyWeight'], $consumerInfo['bmi'], $birthId);
                unset($distribution['consumerInfo']['weightReport']);
                $distribution['permissions'] = $permissions;

                $distribution['giLowTable']    = $giTable['giLowTable'];
                $distribution['giMediumTable'] = $giTable['giMediumTable'];
                $distribution['doctorAdvice']  = $interventionInfo['doctorAdvice'];
                $distribution['doctorId']      = $interventionInfo['doctorId'];
                $distribution['extraType']     = $interventionInfo['extraType'];

                return $distribution;
                break;
            default :

        }
    }

    public function getLastOgtt($consumerId, $birthId = '')
    {
        $ogtt = $this->interventionModel->getLastOgtt($consumerId, 'blood_sugar_ogtt', $birthId);

        $ogttArray = [];
        if ( !empty($ogtt)) {
            foreach ($ogtt as $i => $v) {
                $ogttArray[$v['indicatorCode']] = $v['userResultValue'];
            }
        }

        return $ogttArray;
    }

    public function rewriteLastOgtt($consumerId, $ogtt = NULL, $doctorId = 0, $birthId = '')
    {
        if ( !$consumerId || !$ogtt) return FALSE;
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $ogttRes = $this->interventionModel->getLastOgtt($consumerId, 'blood_sugar_ogtt', $birthId);

        $model    = new Weixin();
        $ogttData = [];
        if ( !empty($ogttRes)) {
            foreach ($ogttRes as $row) {
                if (isset($ogtt[$row['indicatorCode']])) {
                    if ($row['reportDate'] == date('Y-m-d')) {
                        if ($ogtt[$row['indicatorCode']] != $row['userResultValue']) {
                            $set   = ['user_result_value' => $ogtt[$row['indicatorCode']]];
                            $where = [
                                'consumer_id'    => $consumerId,
                                'delivery_id'    => $birthId,
                                'indicator_code' => $row['indicatorCode'],
                                'report_date'    => $row['reportDate'],
                                'is_delete'      => 0
                            ];
                            $model->updateCommon('t_biochemical_results', $where, $set);
                        }
                    } else {
                        $ogttData[] = [
                            'consumer_id'       => $consumerId,
                            'delivery_id'       => $birthId,
                            'indicator_code'    => $row['indicatorCode'],
                            'report_date'       => date('Y-m-d'),
                            'user_result_value' => $ogtt[$row['indicatorCode']],
                            'value_unit'        => $row['valueUnit'],
                            'doctor_id'         => $doctorId
                        ];
                    }
                }
            }
        } else {
            $utilWhere = ['report_code' => 'blood_sugar_ogtt'];
            $utilRes   = $model->queryCommonsOrder('t_biochemical_indicator', $utilWhere, 'indicator_code, target_unit', 'id');
            $utilArr   = [];
            foreach ($utilRes as $util) {
                $utilArr[$util['indicator_code']] = $util['target_unit'];
            }
            foreach ($ogtt as $key => $val) {
                $ogttData[] = [
                    'consumer_id'       => $consumerId,
                    'delivery_id'       => $birthId,
                    'indicator_code'    => $key,
                    'report_date'       => date('Y-m-d'),
                    'user_result_value' => $val,
                    'value_unit'        => !empty($utilArr[$key]) ? $utilArr[$key] : '',
                    'doctor_id'         => $doctorId
                ];
            }
        }

        if ($ogttData) $model->insertAllCommon('t_biochemical_results', $ogttData);

    }

    public function bmi($info)
    {
        switch ($info['pregnancyState']) {
            case Constant::PREGNANCY_STATE[0] :
                $bmi = round(CalculatUtil::bmi($info['height'] / 100, $info['nowWeight']), 2);
                break;
            case Constant::PREGNANCY_STATE[1] :
                $bmi = round(CalculatUtil::bmi($info['height'] / 100, $info['pregnancyWeight']), 2);
                break;
            default :

        }

        return $bmi;
    }

    public function switchPregnancyGroup($pregnancy, $group = '')
    {

        switch ($pregnancy) {
            case Constant::PREGNANCY_STATE[0] :
                return Constant::HIGH_RISK_GROUP;
            case Constant::PREGNANCY_STATE[1] :
                return $group;
            default :

        }
    }

    private function queryDietTemplate()
    {
        /** 查询食物交换表模板 */
        $result   = $this->interventionModel->queryDataDict(Constant::FOOD_EXCHANGE_TEMPLATE);
        $template = [];
        foreach ($result as $item => $value) {
            if (isset($template[$value['item_value1']])) {
                $template[$value['item_value1']][] =
                    ['fdName' => $value['item_value'], 'weight' => $value['item_value2']];
            } else {
                $template[$value['item_value1']][] =
                    ['fdName' => $value['item_value'], 'weight' => $value['item_value2']];
            }
        }

        return $template;
    }

    private function customFoodList($operationToken)
    {
        $foodList = [];
        if (isset($operationToken) && $operationToken != NULL) {
            foreach (Constant::FOOD_EXCHANGE_TYPE as $item => $value) {
                $list =
                    Cache::store('redis')->get(sprintf(Constant::REDIS_FOOD_EXCHANGE, $operationToken, $value));
                if ($list != NULL) {
                    $arr              = json_decode($list, TRUE);
                    $food             = json_decode($arr['foodList'], TRUE);
                    $foodList[$value] = $food;
                }
            }
        }

        return $foodList;
    }

    private function getGiTable()
    {
        $array = [];
        /** 查询低GI食物表 */
        $giTableLow = Cache::store('redis')->get(Constant::REDIS_GI_TABLE_LOW_TEMPLATE);
        if ($giTableLow == NULL) {
            $giLowTable = $this->interventionModel->queryDataDict('food_gi_table_low');
            Cache::store('redis')->set(Constant::REDIS_GI_TABLE_LOW_TEMPLATE, $giLowTable, 43200);
            $array['giLowTable'] = $giLowTable;
        } else {
            $array['giLowTable'] = $giTableLow;
        }

        /** 查询中GI食物表 */
        $giTableMedium = Cache::store('redis')->get(Constant::REDIS_GI_TABLE_MEDIUM_TEMPLATE);
        if ($giTableMedium == NULL) {
            $giMediumTable = $this->interventionModel->queryDataDict('food_gi_table_medium');
            Cache::store('redis')->set(Constant::REDIS_GI_TABLE_MEDIUM_TEMPLATE, $giTableMedium, 43200);
            $array['giMediumTable'] = $giMediumTable;
        } else {
            $array['giMediumTable'] = $giTableMedium;
        }

        return $array;
    }

    public function dietInfo($groupLabel, $kcal, $relOutpatientId, $pregnancy)
    {

        $distribution = [];
        if ($groupLabel == Constant::HIGH_RISK_GROUP || $groupLabel == Constant::DISEASE_GROUP) {
            /** 查询食谱模板信息 */
            $recipeInfo = (new StudioService())->targetRecipeTemplate($kcal, $relOutpatientId);

            switch ($pregnancy) {
                case Constant::PREGNANCY_STATE[0] :
                    $recipe = $recipeInfo['computer'];
                    break;
                case Constant::PREGNANCY_STATE[1] :
                    $recipe = empty($recipeInfo['defaultRecipe']) ? $recipeInfo['computer'] : $recipeInfo['defaultRecipe'];
                    break;
                default :

            }

            /** 查询模板值对应的干预数据 */
            $distribution['distributionList'] = $recipe['distributionList'];
            $distribution['weightRatio']      = $recipe['weightRatio'];
            $distribution['recipe']           = $recipe['recipe'];
            $distribution['oldRecipe']        = $recipeInfo['oldRecipe'];

            if ( !isset($distribution['oldRecipe'])) {
                $cardTemplate              = (new StudioService())->hotCardTemplate($kcal);
                $distribution['oldRecipe'] = $cardTemplate['oldRecipe'];
            }
        }

        return $distribution;
    }

    public function nextWeightRatioAndList($interventionId, &$result)
    {
        if (( !isset($result['distributionList']) || !isset($result['weightRatio'])) && in_array($result['consumerInfo']['groupLabel'], [Constant::HIGH_RISK_GROUP, Constant::DISEASE_GROUP])) {
            $weiXin = new Weixin();
            $hosOut = $weiXin->selectHosOut($result['doctorId']);
            $diet   = $this->dietInfo($result['consumerInfo']['groupLabel'], $result['calorie'], $hosOut['hosOutId'], $result['consumerInfo']['pregnancyState']);
            if ( !isset($result['distributionList'])) {
                $result['distributionList'] = $diet['distributionList'];
                $weiXin->updateCommon('t_log_intervention', ['id' => $interventionId], ['distribution_list' => json_encode($diet['distributionList'], JSON_UNESCAPED_UNICODE)]);
            }
            if ( !isset($result['weightRatio'])) {
                $result['weightRatio'] = $diet['weightRatio'];
                $weiXin->updateCommon('t_log_intervention', ['id' => $interventionId], ['weight_ratio' => json_encode($diet['weightRatio'], JSON_UNESCAPED_UNICODE)]);
            }
        }
    }
}