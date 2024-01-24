<?php

namespace app\doctor\service;

use app\common\model\Weixin;
use app\common\service\InterventionService;
use app\common\service\StudioService;
use app\utils\CalculatUtil;
use app\utils\Constant;

class WeightService
{
    public function initLoseWeightReport($consumerInfo, $data)
    {
        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['nowWeight']), 2);
        $consumerInfo['bmi'] = $bmi;
        $consumerInfo['age'] = birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', time()));

        $weixin = new Weixin();
        /** 计算热卡 */
        if (isset($data['hotCardValue']) && $data['hotCardValue'] != NULL) {
            $kcal = $data['hotCardValue'];
        } else {
            /** 查询相应体力活动水平的值 */
            $itemValue = $weixin->queryCommon('t_sys_dict_item', ['item_key' => $data['activityLevel'], 'is_delete' => 0], 'item_value');
            $kcal = CalculatUtil::dailyLcalorLoseWeight($consumerInfo['sex'], $consumerInfo['nowWeight'], $consumerInfo['height'], $consumerInfo['age'], $itemValue['item_value']);
        }

        $distribution['consumerInfo'] = $consumerInfo;
        /** 热卡 */
        $distribution['calorie'] = $kcal;

        /** 查询食物交换表模板 */
        $interventionService = new InterventionService();
        $distribution['foodTemplateList'] = $interventionService->queryDietTemplate();
        $distribution['foodList'] = $interventionService->customFoodList($data['operationToken']);

        if (isset($param['foodExchange']) && $param['foodExchange'] != NULL) {
            $arr = json_decode($param['foodExchange'], TRUE);
            if (!empty($arr) && $arr != NULL)
                foreach ($arr as $item => $value)
                    $distribution['foodTemplateList'][$item] = array_merge($distribution['foodTemplateList'][$item], $value);
        }
        if (!empty($kcal)) {
            $distribution = array_merge($distribution, $this->selectHotCardTemplate($kcal));
        }
        return $distribution;
    }

    public function selectHotCardTemplate($hotCardValue)
    {
        // 获取系统内置模板 暂时不支持医院自定义食谱
        $computer = (new StudioService())->hotCardTemplate($hotCardValue, 'lose_weight_template');
        /** 查询模板值对应的干预数据 */
        $result['distributionList'] = $computer['distributionList'];
        $result['weightRatio'] = $computer['weightRatio'];
        $result['recipe'] = $computer['recipe'];
        return $result;
    }
}