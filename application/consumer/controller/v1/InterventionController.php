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
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\InterventionTemplateUtil;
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
    public function queryConsumerInterventionInfo(Request $request)
    {
        $userInfo = $request->userInfo;
        $data = [
            'interventionId'        => input('interventionId'),
        ];

        $weiXin = new Weixin();
        if ($data['interventionId'] == null) {
            self::returnMsg(4400);
        }
        $data = $weiXin->queryCommon(
            't_log_intervention',
            [
                'id'        => $data['interventionId'],
                'is_delete' => 0,
                'op_status' => 0,
            ],
            'consumer_id consumerId,
                   physical_activity_level physicalActivityLevel,
                   total_heat hotCardValue,
                   fasting_plasma_glucose fastingPlasmaGlucose,
                   one_hour_blood_glucose oneHourBloodGlucose,
                   two_hour_blood_glucose twoHourBloodGlucose,
                   food_exchange foodExchange'
        );

        if ($data['consumerId'] == null) {
            self::returnMsg(4400);
        }
        $interventionModel = new InterventionModel();
        /** 查询妈妈相关信息 */
        $consumerInfo = $interventionModel->selectConsumerInfo($data['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        if ($consumerInfo == Constant::OTHER_DISEASE_GROUP) {
            self::returnMsg(5006);
        }
        if ($consumerInfo['isEvaluation'] == 0) {
            self::returnMsg(6004);
        }
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        /** 替换数值后的小数 */
        $consumerInfo['height'] = str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['height']);
        $consumerInfo['nowWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['nowWeight']);
        /** 替换.00 */
        $consumerInfo['pregnancyWeight'] =
            str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['pregnancyWeight']);
        /** 替换.00 */
        $consumerInfo['weightDifference'] =
            str_replace(Constant::REPLACE_NUMBER, '', $consumerInfo['weightDifference']);
        $consumerInfo['age'] = birthday($consumerInfo['birthDate']);
        /** 若查询到的妈妈信息为低危组 ，则直接返回妈妈信息 */
        if ($consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP || $data['physicalActivityLevel'] == null) {
            /** 计算bmi */
            $bmi = CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']);
            $consumerInfo['bmi'] = ceil($bmi);
            $consumerInfo['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);

            self::returnMsg(200, ['consumerInfo' => $consumerInfo]);
        }

        /** 查询redis */
        $interventionInfo = Cache::store('redis')->get(
            sprintf(Constant::REDIS_INTERVENTION, $data['consumerId'], $data['physicalActivityLevel'])
        );

        if ($interventionInfo == null
            || $consumerInfo['pregnancyWeight'] != $interventionInfo['consumerInfo']['pregnancyWeight']
        ) {

            /** 计算bmi */
            $bmi = CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']);
            /** 查询相应体力活动水平的值 */
            $itemValue = $weiXin->queryCommon(
                't_sys_dict_item',
                ['item_key' => $data['physicalActivityLevel'], 'is_delete' => 0],
                'item_value'
            );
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
            } else {
                /** 计算热卡 */
                $daily = CalculatUtil::dailylcal(
                    $consumerInfo['height'],
                    round($bmi, 2),
                    $consumerInfo['lastMenstrual'],
                    $itemValue['item_value']
                );
                /** 计算相应的干预指导模板值 */
                $value = InterventionTemplateUtil::calculateTempValue($daily);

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
                }
            }

            if ($flag == 1) {
                $distribution = $temp;
            } else {
                /** 查询模板值对应的干预数据 */
                $distribution = $weiXin->queryCommon(
                    't_nutrition_distribution',
                    ['template_type' => $target, 'is_delete' => 0],
                    'distribution_list distributionList,weight_ratio weightRatio,recipe'
                );
                $distribution['distributionList'] = json_decode($distribution['distributionList'], true);

                $weightRatio = json_decode($distribution['weightRatio'], true);
                foreach ($weightRatio['food'] as $item => $value) {
                    $weightRatio['food'][$item]['name'] = $value['name'].$value['weight']."g\n(".$value['heat'].'千卡)';
                }

                $distribution['weightRatio'] = $weightRatio;
                $distribution['recipe'] = json_decode($distribution['recipe'], true);
            }

            $consumerInfo['bmi'] = round($bmi, 2);
            $gestationalWeek = gestationalWeek($consumerInfo['lastMenstrual']);
            $consumerInfo['gestationalWeek'] = $gestationalWeek;

            $distribution['consumerInfo'] = $consumerInfo;
            /** 热卡 */
            $distribution['calorie'] = $data['hotCardValue'] == null ? $target : $data['hotCardValue'];
            /** 查询gi列表 */
            $giList = $weiXin->queryDataDict('gi_list', 1, 99);
            $giArray = $giList->toArray();
            $distribution['giList'] = $giArray['data'];

            Cache::store('redis')->set(
                sprintf(Constant::REDIS_INTERVENTION, $data['consumerId'], $data['physicalActivityLevel']),
                $distribution,
                600
            );
        } else {
            $distribution = $interventionInfo;
            if ($data['hotCardValue'] != null) {
                if ($distribution['calorie'] != $data['hotCardValue']) {
                    /** 查询热卡模板缓存 */
                    $temp =
                        Cache::store('redis')->get(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $data['hotCardValue']));
                    $distribution['distributionList'] = $temp['distributionList'];
                    $distribution['weightRatio'] = $temp['weightRatio'];
                    $distribution['recipe'] = $temp['recipe'];
                }
            }
        }

        $lastWeight = $interventionModel->queryConsumerLastWeight($data['consumerId']);
        if (!empty($lastWeight) && $lastWeight['weight'] != null) {
            $distribution['consumerInfo']['nowWeight'] = $lastWeight['weight'];
            $distribution['consumerInfo']['weightDifference'] = ($distribution['consumerInfo']['nowWeight'] * 100
                    - $distribution['consumerInfo']['pregnancyWeight'] * 100) / 100;
        }

        if ($distribution['consumerInfo']['lastMenstrual'] != $consumerInfo['lastMenstrual']) {
            $distribution['consumerInfo']['lastMenstrual'] = $consumerInfo['lastMenstrual'];
            $distribution['consumerInfo']['gestationalWeek'] = gestationalWeek($consumerInfo['lastMenstrual']);
        }

        $distribution['consumerInfo']['age'] = $consumerInfo['age'];

        if ((isset($data['operationToken']) && $data['operationToken'] != null) || !isset($data['foodExchange'])) {
            foreach (Constant::FOOD_EXCHANGE_TYPE as $item => $value) {
                $list =
                    Cache::store('redis')->get(sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $value));
                if ($list != null) {
                    $arr = json_decode($list, true);
                    $food = json_decode($arr['foodList'], true);
                    $distribution['foodList'][$value] = $food;
                }
            }
        }
        // 如果存在 interventionId ,则认为是从历史干预列表进来的
        if (isset($data['interventionId']) && $data['interventionId'] != null) {

            $distribution['foodList'] = json_decode($data['foodExchange'], true);
            $distribution['biochemical']['fastingPlasmaGlucose'] = $data['fastingPlasmaGlucose'];
            $distribution['biochemical']['oneHourBloodGlucose'] = $data['oneHourBloodGlucose'];
            $distribution['biochemical']['twoHourBloodGlucose'] = $data['twoHourBloodGlucose'];
        }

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

        self::returnMsg(200, $distribution);
    }

}