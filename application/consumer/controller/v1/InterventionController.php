<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/10/8 10:15
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\InterventionService;
use app\common\service\WeightService;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Controller;
use think\facade\Cache;
use think\Request;

/**
 * Class InterventionController
 *
 * @package app\consumer\controller\v1
 */
class InterventionController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 方法描述 点击进入干预指导页面加载相应数据
     *
     * @author   zhd
     * @date     2019-08-10 13:42:30
     * @param consumerId             消费者id
     * @param $physicalActivityLevel 体力活动水平
     */
    public function queryConsumerInterventionInfo(Request $request, InterventionService $interventionService)
    {

        $userInfo = $request->userInfo;
        $interventionId = $request->get('interventionId', '');
        if ($interventionId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__)
        );

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($userInfo['id']);

        $result = $interventionService->getInterventionInfo(['interventionId' => $interventionId, 'consumerId' => $userInfo['id']], $consumerInfo);
        $this->nextWeightRatioAndList($interventionService, $interventionId, $result);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 点击进入干预指导页面加载相应数据
     *
     * @author   zhd
     * @date     2019-08-10 13:42:30
     * @param consumerId             消费者id
     * @param $physicalActivityLevel 体力活动水平
     */
    public function queryConsumerInterventionInfoOld(Request $request)
    {
        $userInfo = $request->userInfo;
        $data = [
            'interventionId' => input('interventionId'),
        ];

        $weiXin = new Weixin();
        $interventionModel = new InterventionModel();
        if ($data['interventionId'] != null) {
            $data = $interventionModel->selectInterventionInfo($data['interventionId']);
            if ($data['consumerId'] == null) {
                self::returnMsg(5603);
            }
            if ($data['currentGroup'] == null) {
                $data['currentGroup'] = $userInfo['group_label'];
            }
        } else {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $consumerInfo = $interventionModel->selectConsumerInfo($userInfo['id']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        // 2020-10-12 开启其他疾病组的干预指导权限 注释此判断
        /*if ($consumerInfo == Constant::OTHER_DISEASE_GROUP) {
            self::returnMsg(5006);
        }*/

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            1,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        /** 替换数值后的小数 */
        $consumerInfo['height'] = str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['height']);
        /** 替换.00 */
        $consumerInfo['pregnancyWeight'] =
            str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['pregnancyWeight']);

        $consumerInfo['age'] = birthday($consumerInfo['birthDate']);

        $week = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
        $consumerInfo['pregnancy'] = $week == 'mid' ? 'middle' : $week;

        // 加入体重信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($data['consumerId']);
        if ($data['interventionId'] != null) {
            $consumer->births = $data['currentBirths'];
        }
        $weightDate = (new WeightService())->weightCurves('doctor', $consumer, $data['createTime']);

        if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $data['currentWeight']), 2);
        } else {
            $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);
        }

        if (!isset($data['currentGroup']) && $consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $consumerInfo['groupLabel'] = Constant::HIGH_RISK_GROUP;
        }

        /** 若查询到的妈妈信息为低危组 ，则直接返回妈妈信息 */
        if (isset($data['currentGroup']) && ($data['currentGroup'] == Constant::LOW_RISK_GROUP || $data['currentGroup'] == Constant::OTHER_DISEASE_GROUP)) {

            $consumerInfo['groupLabel'] = $data['currentGroup'];
            /** 计算bmi */
            $consumerInfo['bmi'] = $bmi;
            $consumerInfo['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);

            $consumerInfo['weightReport'] = $weightDate;

            if (isset($data['interventionId']) && $data['interventionId'] != null) {
                /** 设置用户当时的生化指标 */
                $consumerInfo['biochemical']['physicalActivityLevel'] = $data['physicalActivityLevel'];
                $consumerInfo['biochemical']['fastingPlasmaGlucose'] = $data['fastingPlasmaGlucose'] == '0.00' ? " " : $data['fastingPlasmaGlucose'];
                $consumerInfo['biochemical']['oneHourBloodGlucose'] = $data['oneHourBloodGlucose'] == '0.00' ? " " : $data['oneHourBloodGlucose'];
                $consumerInfo['biochemical']['twoHourBloodGlucose'] = $data['twoHourBloodGlucose'] == '0.00' ? " " : $data['twoHourBloodGlucose'];

                /** 设置用户当时的孕周体重 */
                if ($data['currentGestationalWeek'] != null) {
                    $consumerInfo['gestationalWeek'] = $data['currentGestationalWeek'];
                }

                /** 设置生成报告时 用户当时的体重 */
                $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $data['currentWeight']);

                /** 设置生成报告时 用户当时的体重差值 */
                $consumerInfo['weightDifference'] =
                    str_replace(
                        Constant::REPLACE_NUMBER,
                        '',
                        sprintf("%.2f", $data['currentWeight'] - $consumerInfo['pregnancyWeight'])
                    );

                $giTable = $this->getGiTable();
                $consumerInfo['giLowTable'] = $giTable['giLowTable'];
                $consumerInfo['giMediumTable'] = $giTable['giMediumTable'];
                $consumerInfo['doctorAdvice'] = $data['doctorAdvice'];

                // 将权限信息加入结果中
                $consumerInfo['permissions']['tableEachMeal'] = $data['tableEachMeal'];
                $consumerInfo['permissions']['recipesCase'] = $data['recipesCase'];
                $consumerInfo['permissions']['exchangeFoodTable'] = $data['exchangeFoodTable'];
                $consumerInfo['permissions']['exerciseAdvice'] = $data['exerciseAdvice'];
                $consumerInfo['permissions']['giFoodTable'] = $data['giFoodTable'];
                $consumerInfo['permissions']['doctorAdviceValue'] = $data['doctorAdviceValue'];
                $consumerInfo['permissions']['printFunction'] = $data['printFunction'];
                $consumerInfo['permissions']['foodExchangeMethod'] = $data['foodExchangeMethod'];
                $consumerInfo['illness'] = json_decode($data['illnessLabel'], true);
                $consumerInfo['births'] = $data['currentBirths'];
                /** 计算报告创建日期时的年龄 */
                $consumerInfo['age'] = birthdayAccurate($consumerInfo['birthDate'], $data['createTime']);
                $consumerInfo['pregnancyState'] = $data['pregnancyState'];
            }

            self::returnMsg(200, ['consumerInfo' => $consumerInfo]);
        }

        /** 查询redis */
        $interventionInfo = Cache::store('redis')->get(
            sprintf(Constant::REDIS_INTERVENTION, $data['consumerId'], $data['physicalActivityLevelString'], $data['hotCardValue'])
        );

        if ($interventionInfo == null
            || $consumerInfo['pregnancyWeight'] != $interventionInfo['consumerInfo']['pregnancyWeight']
        ) {

            /** 计算bmi */
            $bmi = CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']);
            /** 查询相应体力活动水平的值 */
            $flag = 0;
            $temp = [];
            $target = 0;
            if ($data['hotCardValue'] != null) {
                /** 查询热卡模板缓存 */
                $temp =
                    Cache::store('redis')->get(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $data['hotCardValue']));
                $target = $data['hotCardValue'];
                if (!empty($temp)) {
                    $flag = 1;
                }
            }

            if ($flag == 1) {
                $distribution = $temp;
            } else {
                /** 查询模板值对应的干预数据 */
                $distribution = $weiXin->queryCommon(
                    't_nutrition_distribution',
                    ['template_type' => $target, 'is_delete' => 0],
                    'distribution_list distributionList, weight_ratio weightRatio, recipe, old_recipe oldRecipe'
                );
                $distribution['distributionList'] = json_decode($distribution['distributionList'], true);

                $weightRatio = json_decode($distribution['weightRatio'], true);
                foreach ($weightRatio['food'] as $item => $value) {
                    $weightRatio['food'][$item]['name'] = $value['name'].$value['weight']."g\n(".$value['heat'].'千卡)';
                }

                $distribution['weightRatio'] = $weightRatio;
                $distribution['recipe'] = [json_decode($distribution['recipe'], true)];
                $distribution['oldRecipe'] = json_decode($distribution['oldRecipe'], true);
            }

            $consumerInfo['bmi'] = round($bmi, 2);
            $gestationalWeek = gestationalWeek($consumerInfo['lastMenstrual']);
            $consumerInfo['gestationalWeek'] = $gestationalWeek;

            $distribution['consumerInfo'] = $consumerInfo;
            /** 热卡 */
            $distribution['calorie'] = $data['hotCardValue'];
            /** 查询gi列表 */
            $giList = $weiXin->queryDataDict('gi_list', 1, 99);
            $giArray = $giList->toArray();
            $distribution['giList'] = $giArray['data'];

            Cache::store('redis')->set(
                sprintf(
                    Constant::REDIS_INTERVENTION,
                    $data['consumerId'],
                    $data['physicalActivityLevelString'],
                    $distribution['calorie']
                ),
                $distribution,
                600
            );
        } else {
            $distribution = $interventionInfo;
        }

        /** 重置分配表 和 饼图 */
        if ($data['distributionList'] != null && $data['distributionList'] != 'null' && $data['weightRatio'] != null) {

            $distribution['distributionList'] = json_decode($data['distributionList'], true);
            if (!is_array($distribution['distributionList'])) {
                $distribution['distributionList'] = json_decode($distribution['distributionList'], true);
            }
            $weightRatioNew = json_decode($data['weightRatio'], true);
            foreach ($weightRatioNew['food'] as $item => $value) {
                $weightRatioNew['food'][$item]['name'] = $value['name'].$value['weight']."g\n(".$value['heat'].'千卡)';
            }

            $distribution['weightRatio'] = $weightRatioNew;
        }

        // 将医嘱部分添加到结果中
        $distribution['doctorAdvice'] = $data['doctorAdvice'];
        // 将权限信息加入结果中
        $distribution['permissions']['tableEachMeal'] = $data['tableEachMeal'];
        $distribution['permissions']['recipesCase'] = $data['recipesCase'];
        $distribution['permissions']['exchangeFoodTable'] = $data['exchangeFoodTable'];
        $distribution['permissions']['exerciseAdvice'] = $data['exerciseAdvice'];
        $distribution['permissions']['giFoodTable'] = $data['giFoodTable'];
        $distribution['permissions']['doctorAdviceValue'] = $data['doctorAdviceValue'];
        $distribution['permissions']['printFunction'] = $data['printFunction'];
        $distribution['permissions']['foodExchangeMethod'] = $data['foodExchangeMethod'];
        $distribution['illness'] = json_decode($data['illnessLabel'], true) == null ? [] : json_decode($data['illnessLabel'], true);
        // 如果一日食谱举例值为空 则加载老食谱举例值
        if (!is_array($distribution['oldRecipe'])) {
            $distribution['oldRecipe'] = json_decode($distribution['oldRecipe'], true);
        }
        $distribution['recipe'] = $data['recipe'] == null ? $distribution['oldRecipe'] : json_decode($data['recipe'], true);
        unset($distribution['oldRecipe']);

        $lastWeight = $interventionModel->queryConsumerLastWeight($data['consumerId']);
        if (!empty($lastWeight) && $lastWeight['weight'] != null) {
            $distribution['consumerInfo']['nowWeight'] =
                str_replace(Constant::REPLACE_NUMBER, '', $lastWeight['weight']);
            if (isset($distribution['consumerInfo']['pregnancyWeight']) && $distribution['consumerInfo']['pregnancyWeight'] != '') {
                $distribution['consumerInfo']['weightDifference'] = str_replace(
                    Constant::REPLACE_NUMBER,
                    '',
                    sprintf(
                        "%.2f",
                        ($lastWeight['weight'] * 100 - $distribution['consumerInfo']['pregnancyWeight'] * 100) / 100
                    )
                );
            }
        }

        if ($distribution['consumerInfo']['lastMenstrual'] != $consumerInfo['lastMenstrual']) {
            $distribution['consumerInfo']['lastMenstrual'] = $consumerInfo['lastMenstrual'];
            $distribution['consumerInfo']['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);
        }

        $distribution['consumerInfo']['age'] = $consumerInfo['age'];

        // 则认为是从历史干预列表进来的
        $distribution['foodList'] = json_decode($data['foodExchange'], true);
        $distribution['biochemical']['physicalActivityLevel'] = $data['physicalActivityLevel'];
        $distribution['biochemical']['fastingPlasmaGlucose'] = $data['fastingPlasmaGlucose'] == '0.00' ? " " : $data['fastingPlasmaGlucose'];
        $distribution['biochemical']['oneHourBloodGlucose'] = $data['oneHourBloodGlucose'] == '0.00' ? " " : $data['oneHourBloodGlucose'];
        $distribution['biochemical']['twoHourBloodGlucose'] = $data['twoHourBloodGlucose'] == '0.00' ? " " : $data['twoHourBloodGlucose'];
        $distribution['consumerInfo']['births'] = $data['currentBirths'];
        /** 计算报告创建日期时的年龄 */
        $distribution['consumerInfo']['age'] = birthdayAccurate($consumerInfo['birthDate'], $data['createTime']);

        /** 设置生成报告时 用户当时的孕周 */
        if ($data['currentGestationalWeek'] != null) {
            $distribution['consumerInfo']['gestationalWeek'] = $data['currentGestationalWeek'];
        }

        /** 设置生成报告时 用户当时的体重 */
        $distribution['consumerInfo']['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $data['currentWeight']);;

        if (isset($distribution['consumerInfo']['pregnancyWeight']) && $distribution['consumerInfo']['pregnancyWeight'] != '') {
            /** 设置生成报告时 用户当时的体重差值 */
            $distribution['consumerInfo']['weightDifference'] =
                str_replace(
                    Constant::REPLACE_NUMBER,
                    '',
                    sprintf(
                        "%.2f",
                        ($data['currentWeight'] * 100 - $distribution['consumerInfo']['pregnancyWeight'] * 100) / 100
                    )
                );
        }

        /** 设置建立报告时的分组 */
        $distribution['consumerInfo']['groupLabel'] = $data['currentGroup'];

        /** 查询食物交换表模板 */
        $result = $interventionModel->queryDataDict(Constant::FOOD_EXCHANGE_TEMPLATE);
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

        $arr = json_decode($data['foodExchange'], true);
        if (!empty($arr) && $arr != null) {
            foreach ($arr as $item => $value) {
                $distribution['foodTemplateList'][$item] =
                    array_merge($distribution['foodTemplateList'][$item], $value);
            }
        }

        $giTable = $this->getGiTable();
        $distribution['giLowTable'] = $giTable['giLowTable'];
        $distribution['giMediumTable'] = $giTable['giMediumTable'];

        // 加入体重数据
        $distribution['weightReport'] = $weightDate;

        self::returnMsg(200, $distribution);
    }

    private function getGiTable()
    {
        $array = [];
        $interventionModel = new InterventionModel();
        /** 查询低GI食物表 */
        $giTableLow = Cache::store('redis')->get(Constant::REDIS_GI_TABLE_LOW_TEMPLATE);
        if ($giTableLow == null) {
            $giLowTable = $interventionModel->queryDataDict('food_gi_table_low');
            Cache::store('redis')->set(Constant::REDIS_GI_TABLE_LOW_TEMPLATE, $giLowTable, 43200);
            $array['giLowTable'] = $giLowTable;
        } else {
            $array['giLowTable'] = $giTableLow;
        }

        /** 查询中GI食物表 */
        $giTableMedium = Cache::store('redis')->get(Constant::REDIS_GI_TABLE_MEDIUM_TEMPLATE);
        if ($giTableMedium == null) {
            $giMediumTable = $interventionModel->queryDataDict('food_gi_table_medium');
            Cache::store('redis')->set(Constant::REDIS_GI_TABLE_MEDIUM_TEMPLATE, $giTableMedium, 43200);
            $array['giMediumTable'] = $giMediumTable;
        } else {
            $array['giMediumTable'] = $giTableMedium;
        }

        return $array;
    }

    private function nextWeightRatioAndList(InterventionService $interventionService, $interventionId, &$result)
    {
        if ((!isset($result['distributionList']) || !isset($result['weightRatio'])) && in_array($result['consumerInfo']['groupLabel'], [Constant::HIGH_RISK_GROUP, Constant::DISEASE_GROUP])) {
            $weiXin = new Weixin();
            $hosOut = $weiXin->selectHosOut($result['doctorId']);
            $diet = $interventionService->dietInfo($result['consumerInfo']['groupLabel'], $result['calorie'], $hosOut['hosOutId'], $result['pregnancyState']);
            if (!isset($result['distributionList'])) {
                $result['distributionList'] = $diet['distributionList'];
                $weiXin->updateCommon('t_log_intervention', ['id' => $interventionId], ['distribution_list' => json_encode($diet['distributionList'], JSON_UNESCAPED_UNICODE)]);
            }
            if (!isset($result['weightRatio'])) {
                $result['weightRatio'] = $diet['weightRatio'];
                $weiXin->updateCommon('t_log_intervention', ['id' => $interventionId], ['weight_ratio' => json_encode($diet['weightRatio'], JSON_UNESCAPED_UNICODE)]);
            }
        }
    }
}