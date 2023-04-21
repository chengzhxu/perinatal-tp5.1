<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/9 13:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

wuse app\admin\model\DocInfoModel;
use app\common\model\LogHandleModel;
use app\common\model\Weixin;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\DoctorOperationService;
use app\common\service\InterventionService;
use app\common\service\PermissionsService;
use app\common\model\WxConsumerInfoModel;
use app\common\service\ReportAnalyzeService;
use app\common\service\SignService;
use app\common\service\StudioService;
use app\common\service\WeightService;
use app\consumer\service\ReportCollectService;
use app\doctor\model\InterventionModel;
use app\doctor\model\RiskScreeningModel;
use app\doctor\model\StudioModel;
use app\doctor\service\EvaluationService;
use app\doctor\validate\InterventionValidate;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\facade\Cache;
use think\Request;
use think\Validate;

/**
 * 描述：干预指导
 * Class InterventionController
 *countWeightRatio
 * @package app\doctor\controller\v1
 */
class InterventionController extends UserInfoController
{

    public function queryInterventionInfo(Request $request, InterventionService $interventionService)
    {

        $data = $request->get();

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($data['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId']))
            ? $data['deliveryId'] : findConsumerLastDeliveryId($data['consumerId']);

        $weiXin = new Weixin();
        if (isset($data['interventionId']) && $data['interventionId'] != NULL) {

            $result = $interventionService->getInterventionInfo($data, $consumerInfo);
            $interventionService->nextWeightRatioAndList($data['interventionId'], $result);

            LogHandleModel::logView(Constant::INTERVENTION, $data['interventionId'], $this->userInfo['id'], $data['consumerId'], $birthId);
        } else {
            switch ($consumerInfo['pregnancyState']) {
                case Constant::PREGNANCY_STATE[0] :
                    if ($consumerInfo['pregnancyEvaluation'] == 0) {
                        self::returnMsg(6004);
                    }

                    $consumerInfo['groupLabel'] = Constant::HIGH_RISK_GROUP;
                    $consumerInfo['sourceType'] = Constant::INTERVENTION_TYPE[0];
                    break;

                case Constant::PREGNANCY_STATE[1] :

                    if ($consumerInfo['isEvaluation'] == 0 || (isset($data['extraType']) && $data['extraType'] == 1)) {
                        // 查询高危筛查信息
                        $screening = $weiXin->queryCommon('t_risk_screening_result',
                            ['consumer_id' => $data['consumerId'], 'delivery_id' => $birthId],
                            'group_label groupLabel, illness_list illnessList');
                        if (empty($screening)) {
                            self::returnMsg(6004);
                        } else {
                            $consumerInfo['sourceType']  = Constant::INTERVENTION_TYPE[1];
                            $consumerInfo['riskIllness'] = $screening['illnessList'];
                            $consumerInfo['groupLabel']  = Constant::HIGH_RISK_GROUP;
                        }
                    } else {
                        $consumerInfo['sourceType'] = Constant::INTERVENTION_TYPE[0];
                    }
                    break;
            }

            $result = $interventionService->initInterventionInfo($data, $consumerInfo, $this->userInfo, $birthId);

            if (isset($result['calorie']) && $result['calorie'] != NULL) {
                $diet   = $interventionService->dietInfo($consumerInfo['groupLabel'], $result['calorie'], $this->userInfo['relOutpatientId'], $consumerInfo['pregnancyState']);
                $result = array_merge($result, $diet);
            }
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 点击进入干预指导页面加载相应数据
     *
     * @param consumerId             消费者id
     * @param $physicalActivityLevel 体力活动水平
     * @author   zhd
     * @date     2019-08-10 13:42:30
     */
    public function queryInterventionInfoIOld()
    {
        $data = [
            'consumerId'            => input('consumerId'),
            'physicalActivityLevel' => input('physicalActivityLevel'),
            'operationToken'        => input('operationToken'),
            'hotCardValue'          => input('hotCardValue'),
            'interventionId'        => input('interventionId'),
            'birthId'               => input('deliveryId', ''),
        ];

        $weiXin            = new Weixin();
        $valueContent      = 0;
        $interventionModel = new InterventionModel();
        if ($data['interventionId'] != NULL) {
            $valueContent = 1;
            $data         = $interventionModel->selectInterventionInfo($data['interventionId']);
        }
        if ($data['consumerId'] == NULL) {
            self::returnMsg(4400);
        }
        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }

        /** 查询妈妈相关信息 */
        $consumerInfo = $interventionModel->selectConsumerInfo($data['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        $birthId = (isset($data['birthId']) && is_numeric($data['birthId']))
            ? $data['birthId'] : findConsumerLastDeliveryId($data['consumerId']);

        // 2020-10-12 开启其他疾病组的干预指导权限 注释此判断
        /*if ($consumerInfo == Constant::OTHER_DISEASE_GROUP) {
            self::returnMsg(5006);
        }*/
        $disease   = [];
        $screening = FALSE;
        if ( !isset($data['interventionId']) || $data['interventionId'] == NULL) {
            if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
                if ($consumerInfo['isEvaluation'] == 0) {
                    // 查询高危筛查信息
                    $screening = $weiXin->queryCommon('t_risk_screening_result',
                        ['consumer_id' => $data['consumerId'], 'delivery_id' => $birthId],
                        'group_label groupLabel, illness_list illnessList');
                    if (empty($screening)) {
                        self::returnMsg(6004);
                    } else {
                        $screening                  = TRUE;
                        $consumerInfo['groupLabel'] = Constant::HIGH_RISK_GROUP;
                        if ($screening['illnessList'] != '') {
                            $screeningIllness = json_decode($screening['illnessList'], TRUE);
                            if (isset($screeningIllness['medical_history']) && $screeningIllness['medical_history'] != []) {
                                $disease = $screeningIllness['medical_history'];
                            }
                        }
                    }
                }

            }
            if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0] && $consumerInfo['pregnancyEvaluation'] == 0) {
                self::returnMsg(6004);
            }
        }

        // 查询最近的OGTT数据
        $ogtt = $interventionModel->getLastOgtt($data['consumerId'], 'blood_sugar_ogtt', $birthId);

        $ogttArray = [];
        if ( !empty($ogtt)) {
            foreach ($ogtt as $i => $v) {
                $ogttArray[$v['indicatorCode']] = $v['userResultValue'];
            }
        }

        /** 替换数值后的小数 */
        $consumerInfo['height'] = str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['height']);

        if (isset($data['interventionId']) && $data['interventionId'] != NULL) {
            $consumerInfo['nowWeight'] = $data['currentWeight'];
        } else {
            $lastWeight                = $interventionModel->queryConsumerLastWeight($data['consumerId'], $birthId);
            $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $lastWeight['weight']);
            /** 替换.00 */
            if ($consumerInfo['pregnancyWeight'] != '') {
                $consumerInfo['weightDifference'] =
                    str_replace(Constant::REPLACE_NUMBER, '', sprintf("%.2f", ($lastWeight['weight'] * 100 - $consumerInfo['pregnancyWeight'] * 100) / 100));
            }
        }

        /** 替换.00 */
        $consumerInfo['pregnancyWeight'] =
            str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['pregnancyWeight']);

        $consumerInfo['age'] = birthday($consumerInfo['birthDate']);

        $week                      = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
        $consumerInfo['pregnancy'] = $week == 'mid' ? 'middle' : $week;

        if ($data['interventionId'] != NULL) {
            $hospitalInfo                   = $weiXin->selectHosOut($data['doctorId']);
            $consumerInfo['hospitalName']   = $hospitalInfo['hospitalName'];
            $consumerInfo['outpatientName'] = $hospitalInfo['outpatientName'];
        }

        if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['nowWeight']), 2);
        } else {
            $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);
        }

        // 加入体重信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($data['consumerId']);
        if ($data['interventionId'] != NULL) {
            $consumer->births = $data['currentBirths'];
        }

        $createTime = isset($data['createTime']) ? $data['createTime'] : date('Y-m-d', time());
        $weightDate = (new WeightService())->weightCurves('doctor', $consumer, $createTime, '', $birthId);

        if ( !isset($data['currentGroup']) && $consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $consumerInfo['groupLabel'] = Constant::HIGH_RISK_GROUP;
        }

        /** 若查询到的妈妈信息为低危组 ，则直接返回妈妈信息 */
        if (($consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP || $consumerInfo['groupLabel'] == Constant::OTHER_DISEASE_GROUP) && !isset($data['currentGroup'])) {
            //进入低危组页面
            /** 计算bmi */
            $consumerInfo['bmi']             = $bmi;
            $consumerInfo['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);
            $consumerInfo['ogtt']            = $ogttArray;
            if ($screening) {
                $consumerInfo['illness'] = $disease;
            } else {
                $resIllness = (new StudioModel())->selectConsumerInfo($data['consumerId'], $birthId);

                $illnessArray = explode(',', $resIllness[0]['illnessLabel']);
                foreach ($illnessArray as $item => $value) {
                    $consumerInfo['illness'][$item] = $value;
                }
            }

            $consumerInfo['weightReport'] = $weightDate;

            self::returnMsg(200, ['consumerInfo' => $consumerInfo]);
        }

        if (isset($data['currentGroup']) && ($data['currentGroup'] == Constant::LOW_RISK_GROUP || $data['currentGroup'] == Constant::OTHER_DISEASE_GROUP)) {

            $consumerInfo['groupLabel'] = $data['currentGroup'];
            /** 计算bmi */
            $consumerInfo['bmi']             = $bmi;
            $consumerInfo['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);

            $consumerInfo['weightReport'] = $weightDate;

            if (isset($data['interventionId']) && $data['interventionId'] != NULL) {
                /** 设置用户当时的生化指标 */
                $consumerInfo['biochemical']['physicalActivityLevel'] = $data['physicalActivityLevel'];
                $consumerInfo['biochemical']['fastingPlasmaGlucose']  = $data['fastingPlasmaGlucose'] == '0.00' ? " " : $data['fastingPlasmaGlucose'];
                $consumerInfo['biochemical']['oneHourBloodGlucose']   = $data['oneHourBloodGlucose'] == '0.00' ? " " : $data['oneHourBloodGlucose'];
                $consumerInfo['biochemical']['twoHourBloodGlucose']   = $data['twoHourBloodGlucose'] == '0.00' ? " " : $data['twoHourBloodGlucose'];

                /** 设置用户当时的孕周体重 */
                if ($data['currentGestationalWeek'] != NULL) {
                    $consumerInfo['gestationalWeek'] = $data['currentGestationalWeek'];
                }

                /** 设置生成报告时 用户当时的体重 */
                $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $data['currentWeight']);

                /** 设置生成报告时 用户当时的体重差值 */
                if ($consumerInfo['pregnancyWeight'] != '') {
                    $consumerInfo['weightDifference'] =
                        str_replace(Constant::REPLACE_NUMBER, '', sprintf("%.2f", $data['currentWeight'] - $consumerInfo['pregnancyWeight']));
                }

                $giTable                       = $this->getGiTable();
                $consumerInfo['giLowTable']    = $giTable['giLowTable'];
                $consumerInfo['giMediumTable'] = $giTable['giMediumTable'];
                $consumerInfo['doctorAdvice']  = $data['doctorAdvice'];

                // 将权限信息加入结果中
                $consumerInfo['permissions']['tableEachMeal']      = $data['tableEachMeal'];
                $consumerInfo['permissions']['recipesCase']        = $data['recipesCase'];
                $consumerInfo['permissions']['exchangeFoodTable']  = $data['exchangeFoodTable'];
                $consumerInfo['permissions']['exerciseAdvice']     = $data['exerciseAdvice'];
                $consumerInfo['permissions']['giFoodTable']        = $data['giFoodTable'];
                $consumerInfo['permissions']['doctorAdviceValue']  = $data['doctorAdviceValue'];
                $consumerInfo['permissions']['printFunction']      = $data['printFunction'];
                $consumerInfo['permissions']['foodExchangeMethod'] = $data['foodExchangeMethod'];
                $consumerInfo['illness']                           = json_decode($data['illnessLabel'], TRUE) == NULL ? [] : json_decode($data['illnessLabel'], TRUE);
                $consumerInfo['permissions']['foodExchangeMethod'] = $data['foodExchangeMethod'];
                $consumerInfo['births']                            = $data['currentBirths'];
                $consumerInfo['age']                               = birthdayAccurate($consumerInfo['birthDate'], $data['createTime']);
                $consumerInfo['pregnancyState']                    = $data['pregnancyState'];
            }

            self::returnMsg(200, ['consumerInfo' => $consumerInfo]);
        }

        if ($valueContent == 1) {
            $kcal = $data['hotCardValue'];
        } else {
            /** 查询相应体力活动水平的值 */
            $itemValue = $weiXin->queryCommon('t_sys_dict_item', ['item_key' => $data['physicalActivityLevel'], 'is_delete' => 0], 'item_value');
            /** 计算热卡 */
            if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
                $daily = CalculatUtil::dailylcal($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $itemValue['item_value']);
            } else {
                $daily = CalculatUtil::dailylcal($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $itemValue['item_value'], '', 1);
            }

            $kcal = CalculatUtil::dailylTargetCal($daily);

            /** 查询食谱模板信息 */
            $recipeInfo = (new StudioService())->targetRecipeTemplate($kcal, $this->userInfo['relOutpatientId']);

            $recipe = empty($recipeInfo['defaultRecipe']) ? $recipeInfo['computer'] : $recipeInfo['defaultRecipe'];

            /** 查询模板值对应的干预数据 */
            $distribution['distributionList'] = $recipe['distributionList'];

            $distribution['weightRatio'] = $recipe['weightRatio'];
            $distribution['recipe']      = $recipe['recipe'];
            $distribution['oldRecipe']   = $recipeInfo['oldRecipe'];
        }

        if ( !isset($distribution['oldRecipe'])) {
            $cardTemplate              = (new StudioService())->hotCardTemplate($kcal);
            $distribution['oldRecipe'] = $cardTemplate['oldRecipe'];
        }

        $consumerInfo['bmi']             = $bmi;
        $gestationalWeek                 = gestationalWeek($consumerInfo['lastMenstrual']);
        $consumerInfo['gestationalWeek'] = $gestationalWeek;

        $distribution['consumerInfo'] = $consumerInfo;
        /** 热卡 */
        $distribution['calorie'] = $kcal;
        /** 查询gi列表 */
        $giList                 = $weiXin->queryDataDict('gi_list', 1, 99);
        $giArray                = $giList->toArray();
        $distribution['giList'] = $giArray['data'];

        if ( !empty($lastWeight) && $lastWeight['weight'] != NULL) {
            $distribution['consumerInfo']['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $lastWeight['weight']);
            if (isset($distribution['consumerInfo']['pregnancyWeight']) && $distribution['consumerInfo']['pregnancyWeight'] != '') {
                $distribution['consumerInfo']['weightDifference'] =
                    str_replace(Constant::REPLACE_NUMBER, '', sprintf("%.2f", ($lastWeight['weight'] * 100 - $distribution['consumerInfo']['pregnancyWeight'] * 100) / 100));
            }

        }

        if ($distribution['consumerInfo']['lastMenstrual'] != $consumerInfo['lastMenstrual']) {
            $distribution['consumerInfo']['lastMenstrual']   = $consumerInfo['lastMenstrual'];
            $distribution['consumerInfo']['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);
        }

        $distribution['consumerInfo']['age'] = $consumerInfo['age'];

        if ($screening) {
            $distribution['illness'] = $disease;
        } else {
            $resIllness = (new StudioModel())->selectConsumerInfo($data['consumerId'], $birthId);

            $illnessArray = explode(',', $resIllness[0]['illnessLabel']);
            foreach ($illnessArray as $item => $value) {
                $distribution['illness'][$item] = $value;
            }
        }

        // 如果存在 $value ,则认为是从历史干预列表进来的
        if ($valueContent == 1) {

            $distribution['foodList']                             = json_decode($data['foodExchange'], TRUE);
            $distribution['biochemical']['physicalActivityLevel'] = $data['physicalActivityLevel'];
            $distribution['biochemical']['fastingPlasmaGlucose']  = $data['fastingPlasmaGlucose'] == '0.00' ? " " : $data['fastingPlasmaGlucose'];
            $distribution['biochemical']['oneHourBloodGlucose']   = $data['oneHourBloodGlucose'] == '0.00' ? " " : $data['oneHourBloodGlucose'];
            $distribution['biochemical']['twoHourBloodGlucose']   = $data['twoHourBloodGlucose'] == '0.00' ? " " : $data['twoHourBloodGlucose'];

            /** 设置生成报告时 用户当时的孕周 */
            if ($data['currentGestationalWeek'] != NULL) {
                $distribution['consumerInfo']['gestationalWeek'] = $data['currentGestationalWeek'];
            }

            /** 设置生成报告时 用户当时的体重 */
            $distribution['consumerInfo']['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $data['currentWeight']);

            /** 计算报告创建日期时的年龄 */
            $distribution['consumerInfo']['age'] = birthdayAccurate($consumerInfo['birthDate'], $data['createTime']);

            /** 设置生成报告时 用户当时的体重差值 */
            if ($consumerInfo['pregnancyWeight'] != '') {
                $distribution['consumerInfo']['weightDifference'] =
                    str_replace(Constant::REPLACE_NUMBER, '', sprintf("%.2f", ($data['currentWeight'] * 100 - $distribution['consumerInfo']['pregnancyWeight'] * 100) / 100));
            }

            if ($data['distributionList'] != NULL && $data['distributionList'] != 'null') {
                $distribution['distributionList'] = json_decode($data['distributionList'], TRUE);
                if ( !is_array($distribution['distributionList'])) {
                    $distribution['distributionList'] = json_decode($distribution['distributionList'], TRUE);
                }
            }

            if ($data['weightRatio'] != NULL) {

                $weightRatio = json_decode($data['weightRatio'], TRUE);
                foreach ($weightRatio['food'] as $item => $value) {
                    $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
                }

                $distribution['weightRatio'] = $weightRatio;
            }

            // 将医嘱部分添加到结果中
            $distribution['doctorAdvice'] = $data['doctorAdvice'];

            // 将权限信息加入结果中
            $distribution['permissions']['tableEachMeal']      = $data['tableEachMeal'];
            $distribution['permissions']['recipesCase']        = $data['recipesCase'];
            $distribution['permissions']['exchangeFoodTable']  = $data['exchangeFoodTable'];
            $distribution['permissions']['exerciseAdvice']     = $data['exerciseAdvice'];
            $distribution['permissions']['giFoodTable']        = $data['giFoodTable'];
            $distribution['permissions']['doctorAdviceValue']  = $data['doctorAdviceValue'];
            $distribution['permissions']['printFunction']      = $data['printFunction'];
            $distribution['permissions']['foodExchangeMethod'] = $data['foodExchangeMethod'];

            /** 设置建立报告时的分组 */
            $distribution['consumerInfo']['groupLabel'] = $data['currentGroup'];

            $giTable                       = $this->getGiTable();
            $distribution['giLowTable']    = $giTable['giLowTable'];
            $distribution['giMediumTable'] = $giTable['giMediumTable'];

            $distribution['illness'] = json_decode($data['illnessLabel'], TRUE);

            // 如果一日食谱举例值为空 则加载老食谱举例值
            if ( !is_array($distribution['oldRecipe'])) {
                $distribution['oldRecipe'] = json_decode($distribution['oldRecipe'], TRUE);
            }
            $distribution['recipe'] = $data['recipe'] == NULL ? $distribution['oldRecipe'] : json_decode($data['recipe'], TRUE);
            unset($distribution['oldRecipe']);
            $distribution['consumerInfo']['births'] = $data['currentBirths'];
        }

        // 加入ogtt数据
        $distribution['ogtt'] = $ogttArray;

        // 加入ogtt的原始分组
        $groupLog = $weiXin->queryCommonOrder('t_log_group',
            [
                'consumer_id' => $data['consumerId'],
                'delivery_id' => $birthId,
                'is_delete'   => 0,
                'is_ogtt'     => 1,
            ], 'group_label groupLabel, original_group_label originalGroupLabel', 'id desc');

        if ( !empty($groupLog)) {
            $distribution['originalGroupLabel'] = $groupLog['originalGroupLabel'];
        } else {
            $distribution['originalGroupLabel'] = '';
        }

        /** 查询食物交换表模板 */
        $result   = $interventionModel->queryDataDict(Constant::FOOD_EXCHANGE_TEMPLATE);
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

        $distribution['foodTemplateList'] = $template;

        if (isset($data['operationToken']) && $data['operationToken'] != NULL) {
            foreach (Constant::FOOD_EXCHANGE_TYPE as $item => $value) {
                $list =
                    Cache::store('redis')->get(sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $value));
                if ($list != NULL) {
                    $arr                              = json_decode($list, TRUE);
                    $food                             = json_decode($arr['foodList'], TRUE);
                    $distribution['foodList'][$value] = $food;
                }
            }
        } else if (isset($data['foodExchange']) && $data['foodExchange'] != NULL) {
            $arr = json_decode($data['foodExchange'], TRUE);
            if ( !empty($arr) && $arr != NULL) {
                foreach ($arr as $item => $value) {
                    $distribution['foodTemplateList'][$item] =
                        array_merge($distribution['foodTemplateList'][$item], $value);
                }
            }
        }

        // 加入体重数据
        $distribution['weightReport'] = $weightDate;

        self::returnMsg(200, $distribution);
    }

    /**
     * 方法描述 : 点击生成干预指导
     *
     * @param
     * @author   zhd
     * @date     2019-08-11 12:27:30
     */
    public function insertInterventionInfo(Request $request)
    {
        $data = [
            'consumer_id'             => input('consumerId'),
            'physical_activity_level' => input('physicalActivityLevel'),
            'fasting_plasma_glucose'  => input('fastingPlasmaGlucose'),
            'one_hour_blood_glucose'  => input('oneHourBloodGlucose'),
            'two_hour_blood_glucose'  => input('twoHourBloodGlucose'),
            'total_heat'              => input('totalHeat'),
            'gi_list'                 => input('giList'),
            'gi_type'                 => input('giType'),
            'operationToken'          => input('operationToken'),
            'type'                    => input('type'),
            'isPrint'                 => input('isPrint'),
            'interventionId'          => input('interventionId'),
            'distributionList'        => input('distributionList'),
            'doctorAdvice'            => input('doctorAdvice', ''),
            'confirm'                 => input('confirm', ''),
            'recipe'                  => input('recipe', ''),
            'birthId'                 => input('deliveryId', ''),
            'ogtt'                    => input('ogtt'),
        ];

        $extraType    = $request->post('extraType', '') == 1 ? 1 : 0;
        $weiXin       = new Weixin();
        $intervention = new InterventionModel();

        if ($data['interventionId'] != NULL && ($data['type'] != NULL || $data['isPrint'] != NULL)) {
            $interventionInfo = $intervention->selectInterventionInfo($data['interventionId']);
        } else if ($data['consumer_id'] != NULL) {
            $interventionValidate = new InterventionValidate();
            // 校验参数
            if ( !$interventionValidate->scene('check')->check($data)) {
                self::returnMsg(4400, [], $interventionValidate->getError());
            }
        } else {
            self::returnMsg(4400);
        }

        $consumer     = isset($interventionInfo) ? $interventionInfo['consumerId'] : $data['consumer_id'];
        $consumerInfo = $intervention->selectConsumerInfo($consumer);
        if (empty($consumerInfo) || $consumerInfo == NULL) {
            self::returnMsg(5601);
        }
        $birthId = is_numeric($data['birthId']) ? $data['birthId'] : findConsumerLastDeliveryId($data['consumer_id']);

        if ($data['type'] == NULL || $data['type'] == '') {
            $data['type'] = 0;
        }

        if ($data['isPrint'] == NULL || $data['isPrint'] == '') {
            $data['isPrint'] = 0;
        }

        $signType = $consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0] ? 1 : 4;

        $url = '';
        if ($data['interventionId'] != NULL && $data['type'] == 1 && isset($interventionInfo)
            && $interventionInfo != NULL
        ) {
            $weiXin->updateCommon('t_log_intervention', ['id' => $data['interventionId'], 'is_delete' => 0], ['is_send' => 1]);
            (new ReportCollectService())->syncReport($consumer, $data['interventionId'], 'gdm', ['isSend' => 1]);

            if ($interventionInfo['currentGroup'] == Constant::LOW_RISK_GROUP) {
                $url .= sprintf(
                    Constant::CONSUMER_INTERVENTION_LOWER,
                    $interventionInfo['consumerId'],
                    $data['interventionId']
                );
            } else if ($interventionInfo['currentGroup'] == Constant::OTHER_DISEASE_GROUP) {
                $url .= sprintf(
                    Constant::CONSUMER_INTERVENTION_OTHER,
                    $interventionInfo['consumerId'],
                    $data['interventionId']
                );
            } else {
                $url .= sprintf(
                    Constant::CONSUMER_INTERVENTION_HIGH,
                    $interventionInfo['consumerId'],
                    $data['interventionId']
                );
            }
            $keyword2 = 'GDM筛查及管理报告';
            $remark   = '医生已为你出具了GDM筛查及管理报告，请点击查看！';
            if ($extraType == 1) {
                $url      .= '&isBeijinMaternity=1';
                $keyword2 = '膳食指导报告';
                $remark   = '医生已为你出具了膳食指导报告，请点击查看！';
            }
            //TODO 发生微信模板消息
            $array = [
                'first'    => CommonUtil::hideFirstWord($consumerInfo['realName']) . "的健康报告已生成",
                'keyword1' => $this->userInfo['hospitalName'],
                'keyword2' => $keyword2,
                'keyword3' => $this->userInfo['outpatientName'] . '医生',
                'keyword4' => date('Y-m-d H:i', time()),
                'remark'   => $remark
            ];

            BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::HEALTH_TEMPLATE, $interventionInfo['consumerId'], $url);
            self::returnMsg();
        }

        // 如果已存在报告，并选择打印
        if ($data['interventionId'] != NULL && $data['isPrint'] == 1 && isset($interventionInfo) && $interventionInfo != NULL) {
            $weiXin->updateCommon('t_log_intervention', ['id' => $data['interventionId'], 'is_delete' => 0], ['is_print' => 1]);
            (new ReportCollectService())->syncReport($consumer, $data['interventionId'], 'gdm', ['isPrint' => 1]);

            $weiXin->insertCommon('t_log_print',
                [
                    'consumer_id' => $consumer,
                    'delivery_id' => $birthId,
                    'doctor_id'   => $this->userInfo['id'],
                    'report_type' => Constant::INTERVENTION,
                    'report_id'   => $data['interventionId'],
                ]);

            self::returnMsg();
        }

        if ($data['gi_type'] != NULL) {
            $giType = $weiXin->queryCommon(
                't_sys_dict_item',
                ['item_key' => $data['gi_type'], 'is_delete' => 0],
                'item_value,item_value1,item_value2'
            );
            if (empty($giType)) {
                self::returnMsg(5005);
            }
        }
        $result = [];
        //item_value = 上限值  item_value_1 = 下限值
        if ($data['gi_list'] != NULL) {
            $giList    = explode(',', $data['gi_list']);
            $giTypeArr = explode(',', $giType['item_value2']);
            if ( !empty($giList)) {
                foreach ($giList as $item => $value) {
                    $dataTwo = [
                        ['giList.food_type', '=', $value],
                        ['giList.gi_value', $giTypeArr[1], $giType['item_value1']],
                        ['giList.gi_value', $giTypeArr[0], $giType['item_value']],
                        ['giList.is_delete', '=', 0],
                    ];

                    $value = $intervention->selectGiList($dataTwo);
                    if ( !empty($value)) {
                        $key          = $value[0]['foodType'];
                        $result[$key] = $value;
                    }
                }
            }
        }

        $foodList = [];
//        if ($data['operationToken'] != null) {
//            foreach (Constant::FOOD_EXCHANGE_TYPE as $item => $value) {
//                $list =
//                    Cache::store('redis')->get(sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $value));
//                if ($list != null) {
//                    $arr = json_decode($list, true);
//                    $food = json_decode($arr['foodList'], true);
//                    $foodList[$value] = $food;
//                }
//            }
//        }
        $lastWeight = $intervention->queryConsumerLastWeight($data['consumer_id'], $birthId);
        /** 插入log记录表 */

        // 获取医生的权限
        $permissions = (new PermissionsService())->getDoctorPermissions(['doctorInfo.id' => $this->userInfo['id']]);

        // 查询生成报告时患者所拥有的呃疾病标签
        $res          = (new StudioModel())->selectConsumerInfo($data['consumer_id'], $birthId);
        $illness      = [];
        $userInfo     = $res[0];
        $illnessArray = explode(',', $userInfo['illnessLabel']);
        foreach ($illnessArray as $item => $value) {
            array_push($illness, $value);
        }

        $interventionData = [
            'doctor_id'               => $this->userInfo['id'],
            'consumer_id'             => $data['consumer_id'],
            'delivery_id'             => $birthId,
            'physical_activity_level' => $data['physical_activity_level'],
            'fasting_plasma_glucose'  => $data['fasting_plasma_glucose'],
            'one_hour_blood_glucose'  => $data['one_hour_blood_glucose'],
            'two_hour_blood_glucose'  => $data['two_hour_blood_glucose'],
            'total_heat'              => $data['total_heat'],
            'gi_list'                 => $data['gi_list'],
            'gi_type'                 => $data['gi_type'],
            'food_exchange'           => json_encode($foodList, JSON_UNESCAPED_UNICODE),
            'is_send'                 => $data['type'],
            'is_print'                => $data['isPrint'],
            'is_save'                 => 1,
            'current_weight'          => $lastWeight['weight'],
            'distribution_list'       => json_encode($data['distributionList']),
            'weight_ratio'            => $data['distributionList'] == NULL ? "" : json_encode(CalculatUtil::calculateWeightRatio($data['distributionList'])),
            'doctor_advice'           => $data['doctorAdvice'],
            'table_each_meal'         => $permissions['table_each_meal'],
            'recipes_case'            => $permissions['recipes_case'],
            'exchange_food_table'     => $permissions['exchange_food_table'],
            'exercise_advice'         => $permissions['exercise_advice'],
            'gi_food_table'           => $permissions['gi_food_table'],
            'doctor_advice_value'     => $permissions['doctor_advice'],
            'print_function'          => $permissions['print_function'],
            'food_exchange_method'    => $permissions['food_exchange_method'],
            'illness_label'           => json_encode($illness),
            'current_births'          => $consumerInfo['isEvaluation'] == 1 ? $consumerInfo['births'] : (new RiskScreeningModel())->getRiskScreeningBirths($consumerInfo['consumerId']),
            'recipe'                  => json_encode($data['recipe']),
            'pregnancy_state'         => $userInfo['pregnancyState'],
            'source_type'             => $consumerInfo['isEvaluation'] == 1 ? Constant::INTERVENTION_TYPE[0] : Constant::INTERVENTION_TYPE[1],
            'extra_type'              => $extraType
        ];

        if ($userInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            $interventionData['current_group']            = $consumerInfo['groupLabel'];
            $interventionData['current_gestational_week'] = gestationalWeek($consumerInfo['lastMenstrual']);
        }
        if ($userInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0] || $interventionData['source_type'] == Constant::INTERVENTION_TYPE[1]) {
            $interventionData['current_group'] = Constant::HIGH_RISK_GROUP;
        }

        $interventionId = $weiXin->insertCommon('t_log_intervention', $interventionData);
        (new ReportCollectService())->syncReport($data['consumer_id'], $interventionId, 'gdm', ['isSave' => 1, 'isSend' => $data['type'], 'isPrint' => $data['isPrint']]);

        //todo 同步OGTT
        if ( !empty($data['ogtt'])) (new InterventionService())->rewriteLastOgtt($data['consumer_id'], $data['ogtt'], $this->userInfo['id'], $birthId);

        // 此处进行ogtt是否超标判断
        if ($data['fasting_plasma_glucose'] >= 5.1 || $data['one_hour_blood_glucose'] >= 10 || $data['two_hour_blood_glucose'] >= 8.5) {

            if ($consumerInfo['groupLabel'] == Constant::DISEASE_GROUP) {

                // 如果没有ogtt异常标签 则新增该标签
                $this->addOgttException($data['consumer_id'], $birthId);
            } else {
                // 判断是否确认转组
                if ($data['confirm'] == 1) {

                    // 如果没有ogtt异常标签 则新增该标签
                    $this->addOgttException($data['consumer_id'], $birthId);

                    /*model('Weixin')->updateCommon(
                        't_wx_consumer_info',
                        ['id' => $data['consumer_id'], 'is_delete' => 0],
                        ['group_label' => Constant::DISEASE_GROUP]
                    );

                    // 查询用户热卡记录表
                    $this->fixKcalSummary($data['consumer_id'], Constant::DISEASE_GROUP);

                    // 更新文案
                    $this->fixCopy($data['consumer_id'], $consumerInfo['groupLabel'], Constant::DISEASE_GROUP);*/

                    (new StudioController())->changeGroupUtil($data['consumer_id'], Constant::DISEASE_GROUP, $consumerInfo['groupLabel'], $birthId);
                }
            }
        } else {
            if ($consumerInfo['groupLabel'] == Constant::DISEASE_GROUP && $data['confirm'] == 1) {
                $groupLog = $weiXin->queryCommonOrder('t_log_group',
                    [
                        'consumer_id' => $data['consumer_id'],
                        'delivery_id' => $birthId,
                        'is_delete'   => 0,
                        'is_ogtt'     => 1,
                    ], 'group_label groupLabel, original_group_label originalGroupLabel', 'id desc');

                if ( !empty($groupLog) && $groupLog['originalGroupLabel'] != $consumerInfo['groupLabel']) {
                    /*$weiXin->updateCommon(
                        't_wx_consumer_info',
                        ['id' => $data['consumer_id'], 'is_delete' => 0],
                        ['group_label' => $groupLog['originalGroupLabel']]
                    );

                    // 查询用户热卡记录表
                    $this->fixKcalSummary($data['consumer_id'], $groupLog['originalGroupLabel']);

                    // 更新文案
                    $this->fixCopy($data['consumer_id'], $consumerInfo['groupLabel'], $groupLog['originalGroupLabel']);*/
                    (new StudioController())->changeGroupUtil($data['consumer_id'], $groupLog['originalGroupLabel'], Constant::DISEASE_GROUP, $birthId);
                }
            }
        }

        if ($data['type'] == 1) {
            if ($consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP) {
                $url .= sprintf(Constant::CONSUMER_INTERVENTION_LOWER, $data['consumer_id'], $interventionId);
            } else if ($consumerInfo['groupLabel'] == Constant::OTHER_DISEASE_GROUP) {
                $url .= sprintf(Constant::CONSUMER_INTERVENTION_OTHER, $data['consumer_id'], $interventionId);
            } else {
                $url .= sprintf(Constant::CONSUMER_INTERVENTION_HIGH, $data['consumer_id'], $interventionId);
            }
            $keyword2 = 'GDM筛查及管理报告';
            $remark   = '医生已为你出具了GDM筛查及管理报告，请点击查看！';
            if ($extraType == 1) {
                $url      .= '&isBeijinMaternity=1';
                $keyword2 = '膳食指导报告';
                $remark   = '医生已为你出具了膳食指导报告，请点击查看！';
            }
            //TODO 发生微信模板消息
            $array = [
                'first'    => CommonUtil::hideFirstWord($consumerInfo['realName']) . "的健康报告已生成",
                'keyword1' => $this->userInfo['hospitalName'],
                'keyword2' => $keyword2,
                'keyword3' => $this->userInfo['outpatientName'] . '医生',
                'keyword4' => date('Y-m-d H:i', time()),
                'remark'   => $remark
            ];

            $send = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::HEALTH_TEMPLATE, $data['consumer_id'], $url);

            if ( !empty($send) && $send['messageId'] != '') {
                $signService = new SignService();
                $signService->operationSign($data['consumer_id'], $interventionId, $signType, 0, $send['messageId']);
            }
        }

        (new ReportAnalyzeService())->have($data['consumer_id'], $consumerInfo['pregnancyState'], 'gdm');
        DoctorOperationService::doctorOperation(
            $consumerInfo,
            $this->userInfo['id'],
            'gdm',
            Constant::INSTRUCT_TYPE[$consumerInfo['pregnancyState']]['gdm'],
            $this->userInfo['relOutpatientId'],
            1);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 食物交换表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-12 11:12:30
     */
    public function selectFoodExchange()
    {
        $data = [
            'foodType'       => input('foodType'),
            'page'           => input('page'),
            'pageSize'       => input('pageSize'),
            'foodName'       => input('foodName'),
            'operationToken' => input('operationToken'),
        ];
        if ($data['foodType'] == NULL) {
            self::returnMsg(4400);
        }

        $intervention = new InterventionModel();
        $where        = [
            ['category', '=', $data['foodType']],
        ];

        if ($data['foodName'] != NULL) {
            $where[] = ['fd_name', 'like', '%' . $data['foodName'] . '%'];
        }
        $foodList =
            $intervention->selectFoodList($where, $data['page'], $data['pageSize']);
        $result   = [];
        if ($data['operationToken'] != NULL) {
            $foodArr   = $foodList->toArray();
            $foodArray = $foodArr['data'];
            if ( !empty($foodArray) && $foodArray != NULL) {
                $list = Cache::store('redis')->get(
                    sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $data['foodType'])
                );
                if ($list != NULL && $list != FALSE) {
                    $arr   = json_decode($list, TRUE);
                    $array = json_decode($arr['foodList'], TRUE);
                    $flag  = 0;
                    foreach ($foodArray as $item => $value) {
                        foreach ($array as $item1 => $value1) {
                            if ($value['fdName'] == $value1['fdName']) {
                                $flag = 1;
                                continue;
                            }
                        }
                        $foodArray[$item]['flag'] = $flag;
                        $flag                     = 0;
                    }
                    $data['page']     = $data['page'] == NULL ? 1 : $data['page'];
                    $data['pageSize'] = $data['pageSize'] == NULL ? 15 : $data['pageSize'];
                    $result           = [
                        'data' => $foodArray,
                        'page' => getPage($data['page'], $data['pageSize'], count($foodArray)),
                    ];
                }
            }
        }

        self::returnMsg(200, $result == NULL ? $foodList : $result);
    }

    /**
     * 方法描述 记录食物交换表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-12 19:14:30
     */
    public function insertFoodExchange()
    {
        $data     = [
            'foodList'       => input('foodList'),
            'foodType'       => input('foodType'),
            'operationToken' => input('operationToken'),
        ];
        $validate = new Validate(
            [
                'foodList'       => 'require',
                'foodType'       => 'require',
                'operationToken' => 'require',
            ]
        );
        if ( !$validate->check($data)) {
            self::returnMsg(4400);
        }

        Cache::store('redis')->set(
            sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $data['foodType']),
            json_encode($data),
            1800
        );

        self::returnMsg(200);
    }

    public function getFoodExchange(Request $request)
    {

        $operationToken = $request->get('operationToken', '');
        if ($operationToken == '') {
            self::returnMsg(4400);
        }

        $foodList = [];
        foreach (Constant::FOOD_EXCHANGE_TYPE as $item => $value) {
            $list =
                Cache::store('redis')->get(sprintf(Constant::REDIS_FOOD_EXCHANGE, $operationToken, $value));
            if ($list != NULL) {
                $arr              = json_decode($list, TRUE);
                $food             = json_decode($arr['foodList'], TRUE);
                $foodList[$value] = $food;
            }
        }

        self::returnMsg(200, $foodList);
    }

    /**
     * 方法描述 根据热卡模板值查询相应模板
     *
     * @param    $hotCardValue 热卡模板值
     * @author   zhd
     * @date     2019-08-21 14:20:30
     */
    public function selectHotCardTemplate($hotCardValue)
    {
        /** 查询缓存 */
        $distribution = (new StudioService())->targetRecipeTemplate($hotCardValue, $this->userInfo['relOutpatientId']);
        $target       = empty($distribution['defaultRecipe']) ? $distribution['computer'] : $distribution['defaultRecipe'];

        $result = [
            'distributionList' => $target['distributionList'],
            'oldRecipe'        => $distribution['oldRecipe'],
            'radio'            => $target['radio'],
            'recipe'           => $target['recipe'],
            'weightRatio'      => $target['weightRatio']
        ];

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询健康报告列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-09-19 19:46:30
     */
    public function selectInterventionList(Request $request)
    {

        $data = [
            'consumerId'     => input('consumerId'),
            'birthId'        => input('deliveryId', ''),
            'pregnancyState' => input('pregnancyState', Constant::PREGNANCY_STATE[1]),
            'page'           => input('page'),
            'pageSize'       => input('pageSize'),
            'extraType'      => input('extraType')
        ];

        if ($data['consumerId'] == NULL) {
            self::returnMsg(4400);
        }

        if ( !is_numeric($data['birthId'])) $data['birthId'] = findConsumerLastDeliveryId($data['consumerId']);
        $data['hospitalId'] = $this->userInfo['hospital_id'];
        $data['doctorId']   = $this->userInfo['id'];
        $data['page']       = $data['page'] == NULL ? 1 : $data['page'];
        $data['pageSize']   = $data['pageSize'] == NULL ? 15 : $data['pageSize'];

        $interventionModel = new InterventionModel();
        $result            = $interventionModel->selectInterventionList($data);

        self::returnMsg(200, $result);
    }

    private function getGiTable()
    {
        $array             = [];
        $interventionModel = new InterventionModel();
        /** 查询低GI食物表 */
        $giTableLow = Cache::store('redis')->get(Constant::REDIS_GI_TABLE_LOW_TEMPLATE);
        if ($giTableLow == NULL) {
            $giLowTable = $interventionModel->queryDataDict('food_gi_table_low');
            Cache::store('redis')->set(Constant::REDIS_GI_TABLE_LOW_TEMPLATE, $giLowTable, 43200);
            $array['giLowTable'] = $giLowTable;
        } else {
            $array['giLowTable'] = $giTableLow;
        }

        /** 查询中GI食物表 */
        $giTableMedium = Cache::store('redis')->get(Constant::REDIS_GI_TABLE_MEDIUM_TEMPLATE);
        if ($giTableMedium == NULL) {
            $giMediumTable = $interventionModel->queryDataDict('food_gi_table_medium');
            Cache::store('redis')->set(Constant::REDIS_GI_TABLE_MEDIUM_TEMPLATE, $giTableMedium, 43200);
            $array['giMediumTable'] = $giMediumTable;
        } else {
            $array['giMediumTable'] = $giTableMedium;
        }

        return $array;
    }

    /**
     * 方法描述 计算饼图
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-09-19 19:46:30
     */
    public function countWeightRatio(Request $request)
    {
        $param = $request->post();

        if ( !isset($param['distributionList']) || $param['distributionList'] == NULL) {
            self::returnMsg(4400);
        }

        if ( !isset($param['recipe']) || $param['recipe'] == NULL) {
            self::returnMsg(4400);
        }

        $weightRatio = CalculatUtil::calculateWeightRatio($param['distributionList']);

        foreach ($weightRatio['food'] as $item => $value) {
            $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
        }

        $oldDistributionList = isset($param['oldDistributionList']) && !empty($param['oldDistributionList']) ? $param['oldDistributionList'] : [];

        // 计算一天食谱举例
        $distribution = is_array($param['distributionList']) ? $param['distributionList'] : json_decode($param['distributionList'], TRUE);
        $food         = $param['recipe'];

        if ( !empty($distribution)) {

            // 查询获取默认食物
            $defaultFood = $this->getDefaultFood();

            foreach ($food as $key => $word) {
                foreach ($distribution as $item => $value) {
                    if ( !empty($value)) {
                        foreach ($value as $i => $v) {
                            if ($i == 'total') continue;
                            if ($v == "0" || $v == "") {
                                $food[$key][$item][$i] = [];
                            } else {
                                if (empty($food[$key][$item][$i])) {
                                    // 如果是空 则查询默认食物 计算份数
                                    // 如果是谷薯类 8＞末位≥3时，末位为5； 末位＜3，末位为0，不进位；食材末位≥8，向前进一位，保持末位为0
                                    $food[$key][$item][$i][] = [
                                        'foodName'  => $defaultFood[$item][$i]['foodName'],
                                        'foodValue' => $this->specialRound($defaultFood[$item][$i]['baseValue'] * $v, $item),
                                        'foodUnit'  => $defaultFood[$item][$i]['foodUnit'],
                                        'baseValue' => $defaultFood[$item][$i]['baseValue'],
                                    ];

                                } else {
                                    if (count($food[$key][$item][$i]) > 1) {
                                        if ( !empty($oldDistributionList) && $oldDistributionList[$item][$i] != $v) {
                                            $food[$key][$item][$i]   = [];
                                            $food[$key][$item][$i][] = [
                                                'foodName'  => $defaultFood[$item][$i]['foodName'],
                                                'foodValue' => $this->specialRound($defaultFood[$item][$i]['baseValue'] * $v, $item),
                                                'foodUnit'  => $defaultFood[$item][$i]['foodUnit'],
                                                'baseValue' => $defaultFood[$item][$i]['baseValue'],
                                            ];
                                        }
                                    } else {
                                        $food[$key][$item][$i][0]['foodValue'] = $this->specialRound($food[$key][$item][$i][0]['baseValue'] * $v, $item);
                                    }
                                    /*foreach ($food[$key][$item][$i] as $i1 => $v1) {

                                        $food[$key][$item][$i][$i1]['foodValue'] = $this->specialRound($food[$key][$item][$i][$i1]['baseValue'] * $v, $item);
                                    }*/
                                }
                            }
                        }
                    }
                }
            }
        }

        $weightRatio['recipe'] = $food;

        self::returnMsg(200, ['weightRatio' => $weightRatio]);
    }

    /**
     * 方法描述 获取一日食谱食物列表
     *
     * @param
     * @name time
     * @return array
     * @author   zhd
     * @date 2020-10-28 17:43:30
     */
    public function getExchangeFoodList(Request $request)
    {

        $category = $request->get('category', '');
        $search   = $request->get('search', '');
        $page     = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);

        if ($category == '') {
            self::returnMsg(4400);
        }

        $interventionModel = new InterventionModel();

        $row = [];
        if ($search != '') {
            $row[] = ['food_name', 'like', '%' . $search . '%'];
        }
        $result = $interventionModel->getExchangeFoodList($category, $row, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    private function addOgttException($consumerId, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $weiXin = new Weixin();
        $ogtt   = $weiXin->queryCommon('t_consumer_illness',
            [
                'consumer_id'   => $consumerId,
                'delivery_id'   => $birthId,
                'is_delete'     => 0,
                'op_status'     => 0,
                'illness_label' => Constant::OGTT_EXCEPTION,
            ], 'id');

        // 如果没有ogtt异常标签 则新增该标签
        if (empty($ogtt)) {
            $weiXin->insertCommon('t_consumer_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'illness_label' => Constant::OGTT_EXCEPTION]);
        }
    }

    private function fixKcalSummary($consumerId, $current_group, $birthId = '')
    {
        $weiXin = new Weixin();
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $userKcalSummary = $weiXin->queryCommon('t_user_kcal_summary',
            [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'record_date' => date('Y-m-d', time()),
                'is_delete'   => 0,
            ],
            '*'
        );

        if ( !empty($userKcalSummary)) {
            $weiXin->updateCommon('t_user_kcal_summary',
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'record_date' => date('Y-m-d', time())
                ], ['current_group' => $current_group]);
        }
    }

    private function fixCopy($consumerId, $groupLabelOld, $groupLabel, $birthId = '')
    {
        $groupLabelKeys = array_keys(WxConsumerInfoModel::GROUP_LABELS);
        $key            = array_search(Constant::DISEASE_GROUP, $groupLabelKeys);
        $keyOld         = array_search($groupLabelOld, $groupLabelKeys);
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $consumer              = new WxConsumerInfoModel();
        $consumer->id          = $consumerId;
        $consumer->group_label = $groupLabel;

        list($txt, $keyword) = (new EvaluationService)->getSuggestion(
            $consumer,
            TRUE,
            ($key > $keyOld) ? $groupLabelOld : FALSE
        );
        (new EvaluationService)->addResult($consumer, $txt, $keyword);

        /** 记录转组 */
        $weiXin = new Weixin();
        $weiXin->insertCommon(
            't_log_group',
            [
                'group_label'          => $groupLabel,
                'original_group_label' => $groupLabelOld,
                'consumer_id'          => $consumerId,
                'delivery_id'          => $birthId,
                'create_by'            => $this->userInfo['id'],
                'is_group_change'      => $key > $keyOld ? 1 : 0,
                'is_ogtt'              => 1,
            ]
        );
    }

    /**
     * 方法描述 获取食物交换法的默认食物
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-10-28 14:06:30
     */
    private function getDefaultFood()
    {

        $interventionModel = new InterventionModel();
        $defaultFood       = $interventionModel->selectDict('default_exchange_food');
        $result            = [];
        foreach ($defaultFood as $item => $value) {
            $result[$value['category']][$value['meal']] = ['foodName' => $value['foodName'], 'baseValue' => $value['baseValue'], 'foodUnit' => $value['foodUnit']];
        }

        return $result;
    }

    /**
     * 方法描述 针对谷薯类的round
     *
     * @param
     * @name time
     * @author   zhd
     */
    private function specialRound($foodValue, $category)
    {
        // 如果是谷薯类 8＞末位≥3时，末位为5； 末位＜3，末位为0，不进位；食材末位≥8，向前进一位，保持末位为0
        $foodValue = round($foodValue);
        if ($category != 'valley_potato') {
            return $foodValue;
        }
        $num = substr($foodValue, -1);
        if (3 <= $num && $num < 8) {
            $foodValue = substr($foodValue, 0, -1) . '5';
        }
        if ($num < 3) {
            $foodValue = substr($foodValue, 0, -1) . '0';
        }
        if ($num >= 8) {
            $foodValue = intval(substr($foodValue, 0, -1)) + 1 . '0';
        }

        return $foodValue;
    }
}