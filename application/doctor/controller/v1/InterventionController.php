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

use app\common\model\Weixin;
use app\doctor\model\InterventionModel;
use app\doctor\validate\InterventionValidate;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\InterventionTemplateUtil;
use app\utils\RemarkUtil;
use think\facade\Cache;
use think\Request;
use think\Validate;

/**
 * 描述：干预指导
 * Class InterventionController
 *
 * @package app\doctor\controller\v1
 */
class InterventionController extends UserInfoController
{
    /**
     * 方法描述 点击进入干预指导页面加载相应数据
     *
     * @author   zhd
     * @date     2019-08-10 13:42:30
     * @param consumerId             消费者id
     * @param $physicalActivityLevel 体力活动水平
     */
    public function queryInterventionInfo()
    {
        $data = [
            'consumerId'            => input('consumerId'),
            'physicalActivityLevel' => input('physicalActivityLevel'),
            'operationToken'        => input('operationToken'),
            'hotCardValue'          => input('hotCardValue'),
        ];
        if ($data['consumerId'] == null) {
            self::returnMsg(4400);
        }
        if ($this->userInfo['verify_status'] != 3) {
            self::returnMsg(4409);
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
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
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

        if ($interventionInfo == null) {
            $weiXin = new Weixin();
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
            if ($data['hotCardValue'] != null) {
                /** 查询热卡模板缓存 */
                $temp =
                    Cache::store('redis')->get(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $data['hotCardValue']));
                if ($temp) {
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
                $target = 0;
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

        if ($data['operationToken'] != null) {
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

        /** 查询食物交换表模板 */
        $result = $interventionModel->queryDataDict('food_exchange_template');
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

    /**
     * 方法描述 : 点击生成干预指导
     *
     * @author   zhd
     * @date     2019-08-11 12:27:30
     * @param
     */
    public function insertInterventionInfo()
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
        ];
        $weiXin = new Weixin();
        if ($data['consumer_id'] != null) {
            $groupLabel =
                $weiXin->queryCommon(
                    't_wx_consumer_info',
                    ['id' => $data['consumer_id'], 'is_delete' => 0],
                    'group_label'
                );
            $intervention = new InterventionValidate();
            if ($groupLabel['group_label'] == Constant::LOW_RISK_GROUP) {
                // 校验参数
                if (!$intervention->scene('check')->check($data)) {
                    self::returnMsg(4400, [], $intervention->getError());
                }
            } else {
                // 校验参数
                if (!$intervention->scene('checkSign')->check($data)) {
                    self::returnMsg(4400, [], $intervention->getError());
                }
            }
        } else {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        if ($data['gi_type'] != null) {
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
        if ($data['gi_list'] != null) {
            $giList = explode(',', $data['gi_list']);
            $giTypeArr = explode(',', $giType['item_value2']);
            if (!empty($giList)) {
                foreach ($giList as $item => $value) {
                    $dataTwo = [
                        ['giList.food_type', '=', $value],
                        ['giList.gi_value', $giTypeArr[1], $giType['item_value1']],
                        ['giList.gi_value', $giTypeArr[0], $giType['item_value']],
                        ['giList.is_delete', '=', 0],
                    ];
                    $intervention = new InterventionModel();
                    $value = $intervention->selectGiList($dataTwo);
                    if (!empty($value)) {
                        $key = $value[0]['foodType'];
                        $result[$key] = $value;
                    }
                }
            }
        }

        /** 插入log记录表 */
        $weiXin->insertCommon(
            't_log_intervention',
            [
                'doctor_id'               => $this->userInfo['id'],
                'consumer_id'             => $data['consumer_id'],
                'physical_activity_level' => $data['physical_activity_level'],
                'fasting_plasma_glucose'  => $data['fasting_plasma_glucose'],
                'one_hour_blood_glucose'  => $data['one_hour_blood_glucose'],
                'two_hour_blood_glucose'  => $data['two_hour_blood_glucose'],
                'total_heat'              => $data['total_heat'],
                'gi_list'                 => $data['gi_list'],
                'gi_type'                 => $data['gi_type'],
            ]
        );

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 食物交换表
     *
     * @author   zhd
     * @date     2019-08-12 11:12:30
     * @param
     * @name time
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
        if ($data['foodType'] == null) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $intervention = new InterventionModel();
        $where = [
            ['category', '=', $data['foodType']],
        ];

        if ($data['foodName'] != null) {
            $where[] = ['fd_name', 'like', '%'.$data['foodName'].'%'];
        }
        $foodList =
            $intervention->selectFoodList($where, $data['page'], $data['pageSize']);
        $result = [];
        if ($data['operationToken'] != null) {
            $foodArr = $foodList->toArray();
            $foodArray = $foodArr['data'];
            if (!empty($foodArray) && $foodArray != null) {
                $list = Cache::store('redis')->get(
                    sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $data['foodType'])
                );
                if ($list != null && $list != false) {
                    $arr = json_decode($list, true);
                    $array = json_decode($arr['foodList'], true);
                    $flag = 0;
                    foreach ($foodArray as $item => $value) {
                        foreach ($array as $item1 => $value1) {
                            if ($value['fdName'] == $value1['fdName']) {
                                $flag = 1;
                                continue;
                            }
                        }
                        $foodArray[$item]['flag'] = $flag;
                        $flag = 0;
                    }
                    $data['page'] = $data['page'] == null ? 1 : $data['page'];
                    $data['pageSize'] = $data['pageSize'] == null ? 15 : $data['pageSize'];
                    $result = [
                        'data' => $foodArray,
                        'page' => getPage($data['page'], $data['pageSize'], count($foodArray)),
                    ];
                }
            }
        }

        self::returnMsg(200, $result == null ? $foodList : $result);
    }

    /**
     * 方法描述 记录食物交换表
     *
     * @author   zhd
     * @date     2019-08-12 19:14:30
     * @param
     * @name time
     */
    public function insertFoodExchange()
    {
        $data = [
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
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_FOOD_EXCHANGE, $data['operationToken'], $data['foodType']),
            json_encode($data),
            600
        );

        self::returnMsg(200);
    }

    /**
     * 方法描述 根据热卡模板值查询相应模板
     *
     * @author   zhd
     * @date     2019-08-21 14:20:30
     * @param    $hotCardValue 热卡模板值
     */
    public function selectHotCardTemplate($hotCardValue)
    {
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        /** 查询缓存 */
        $temp = Cache::store('redis')->get(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $hotCardValue));
        if ($temp == null || $temp == false) {
            $weiXin = new Weixin();
            $distribution = $weiXin->queryCommon(
                't_nutrition_distribution',
                ['template_type' => $hotCardValue, 'is_delete' => 0],
                'distribution_list distributionList,weight_ratio weightRatio,recipe recipe'
            );
            if (!empty($distribution)) {
                $weightRatio = json_decode($distribution['weightRatio'], true);
                foreach ($weightRatio['food'] as $item => $value) {
                    $weightRatio['food'][$item]['name'] = $value['name'].$value['weight']."g\n(".$value['heat'].'千卡)';
                }
                $distribution['distributionList'] = json_decode($distribution['distributionList'], true);
                $distribution['recipe'] = json_decode($distribution['recipe'], true);
                $distribution['weightRatio'] = $weightRatio;
                /** 添加入缓存 */
                Cache::store('redis')->set(
                    sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $hotCardValue),
                    $distribution,
                    43200
                );
            }
        } else {
            $distribution = $temp;
        }
        self::returnMsg(200, $distribution);
    }

}