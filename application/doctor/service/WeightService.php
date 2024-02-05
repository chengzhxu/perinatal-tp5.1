<?php

namespace app\doctor\service;

use app\common\model\Weixin;
use app\common\service\DoctorOperationService;
use app\common\service\InterventionService;
use app\common\service\SignService;
use app\common\service\StudioService;
use app\common\service\TagsService;
use app\consumer\service\ReportCollectService;
use app\doctor\model\InterventionModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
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
        if ($computer['weightRatio'] != NULL) {
            $weightRatio = $computer['weightRatio'];
            foreach ($weightRatio['food'] as $item => $value) {
                $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
            }
            $result['weightRatio'] = $weightRatio;
        }
        $result['recipe'] = $computer['recipe'];
        return $result;
    }

    public function saveLoseWeightReport($consumerInfo, $param, $doctor)
    {
        $weiXin = new Weixin();
        if (!empty($param['reportId'])) {
            $reportId = $param['reportId'];
        } else {
            $foodList = (new InterventionService())->customFoodList($param['operationToken']);
            $reportId = $weiXin->insertCommon('t_lose_weight_report',
                [
                    'consumer_id' => $param['consumerId'],
                    'doctor_id' => $doctor['id'],
                    'activity_level' => $param['activityLevel'],
                    'total_heat' => $param['totalHeat'],
                    'current_weight' => $consumerInfo['nowWeight'],
                    'current_height' => $consumerInfo['height'],
                    'current_age' => birthdayAccurate($consumerInfo['birthDate'], date('Y-m-d', time())),
                    'is_save' => 1,
                    'recipe' => json_encode($param['recipe']),
                    'custom_exchange_food' => json_encode($foodList),
                    'distribution_list' => json_encode($param['distributionList']),
                    'weight_ratio' => $param['distributionList'] == NULL ? "" : json_encode(CalculatUtil::calculateWeightRatio($param['distributionList'])),
                    'doctor_advice' => $param['doctorAdvice'],
                ]
            );
            (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'lose_weight', ['isSave' => 1]);
        }

        // 给患者打上医学减重的标签
        $tagId = $weiXin->queryCommon('t_common_tags', ['name' => '医学减重组'], 'id');
        if (!empty($tagId)) {
            try {
                (new TagsService())->makeConsumerTag([
                    'consumerId' => $param['consumerId'],
                    'hospitalId' => $doctor['hospitalId'],
                    'tagId' => $tagId['id'],
                    'type' => 0
                ]);
            } catch (\Exception $e) {
            }
        }

        switch ($param['type']) {
            // 打印报告
            case 2 :
                $weiXin->updateCommon('t_lose_weight_report', ['id' => $reportId, 'is_delete' => 0], ['is_print' => 1]);
                (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'lose_weight', ['isPrint' => 1]);
                $weiXin->insertCommon('t_log_print',
                    [
                        'consumer_id' => $param['consumerId'],
                        'doctor_id' => $doctor['id'],
                        'report_type' => Constant::LOSE_WEIGHT,
                        'report_id' => $reportId,
                    ]);
                break;

            // 发送报告
            case 3 :
                $weiXin->updateCommon('t_lose_weight_report', ['id' => $reportId, 'is_delete' => 0], ['is_send' => 1]);
                (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'lose_weight', ['isSend' => 1]);
                $array = [
                    'keyword1' => $doctor['hospitalName'],
                    'keyword2' => '医学减重食谱',
                    'keyword3' => $doctor['outpatientName'] . '医生',
                    'keyword4' => date('Y-m-d H:i', time()),
                ];
                $send = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::LOSE_WEIGHT_REPORT_TEMPLATE, $param['consumerId'], $reportId);

                if (!empty($send) && $send['messageId'] != '') {
                    $signService = new SignService();
                    $signService->operationSign($param['consumerId'], $reportId, 9, 0, $send['messageId']);
                }
                break;
        }

        DoctorOperationService::doctorOperation(
            $consumerInfo,
            $doctor['id'],
            'lose_weight',
            Constant::INSTRUCT_TYPE['progestation']['lose_weight'],
            $doctor['relOutpatientId'],
            1);
        return $reportId;
    }

    public function requestLoseWeightReport($reportId, $doctor)
    {
        $weiXin = new Weixin();
        $result = $weiXin->queryCommon('t_lose_weight_report', ['id' => $reportId, 'is_delete' => 0], 'id reportId, consumer_id consumerId, activity_level activityLevel, total_heat totalHeat, current_weight currentWeight, current_height currentHeight, current_age currentAge, is_save isSave, is_send isSend, is_print isPrint, recipe, distribution_list distributionList,weight_ratio weightRatio, custom_exchange_food customExchangeFood, doctor_advice doctorAdvice, create_time createTime');
        if (empty($result)) {
            return ['code' => 4400, 'data' => [], 'message' => '报告不存在'];
        }
        $consumerInfo = (new InterventionModel())->selectConsumerInfo($result['consumerId']);
        // 现在注册没选性别，后面注册添加后放开 强制修改为女性
        $consumerInfo['sex'] = 2;
        $bmi = round(CalculatUtil::bmi($result['currentHeight'] / 100, $result['currentWeight']), 2);
        // 替换掉用户的基本信息
        $consumerInfo['nowWeight'] = $result['currentWeight'];
        $consumerInfo['height'] = $result['currentHeight'];
        $consumerInfo['age'] = $result['currentAge'];
        $consumerInfo['bmi'] = $bmi;
        $consumerInfo['hospitalName'] = $doctor['hospitalName'];
        $consumerInfo['outpatientName'] = $doctor['outpatientName'];

        $result['consumerInfo'] = $consumerInfo;
        if (!empty($result['distributionList'])) {
            $result['distributionList'] = json_decode($result['distributionList'], TRUE);
        }
        if (!empty($result['weightRatio'])) {
            $weightRatio = json_decode($result['weightRatio'], TRUE);
            foreach ($weightRatio['food'] as $item => $value) {
                $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
            }
            $result['weightRatio'] = $weightRatio;
        }
        if (!empty($result['recipe'])) {
            $result['recipe'] = json_decode($result['recipe'], TRUE);
        }
        if (!empty($result['customExchangeFood'])) {
            $result['customExchangeFood'] = json_decode($result['customExchangeFood'], TRUE);
        }
        return ['code' => 200, 'data' => $result, 'message' => 'success'];
    }

    public function requestConsumerLoseWeightReport($reportId, $consumer)
    {
        $weiXin = new Weixin();
        $result = $weiXin->queryCommon('t_lose_weight_report', ['id' => $reportId, 'is_delete' => 0, 'is_send' => 1], 'id reportId, consumer_id consumerId, activity_level activityLevel, total_heat totalHeat, current_weight currentWeight, current_height currentHeight, current_age currentAge, is_save isSave, is_send isSend, is_print isPrint, recipe, distribution_list distributionList,weight_ratio weightRatio, custom_exchange_food customExchangeFood, doctor_advice doctorAdvice, create_time createTime, doctor_id doctorId');
        if (empty($result)) {
            return ['code' => 4400, 'data' => [], 'message' => '报告不存在'];
        }

        $bmi = round(CalculatUtil::bmi($result['currentHeight'] / 100, $result['currentWeight']), 2);
        // 替换掉用户的基本信息
        // 现在注册没选性别，后面注册添加后放开 强制修改为女性
        $consumer['sex'] = 2;
        $consumer['nowWeight'] = $result['currentWeight'];
        $consumer['height'] = $result['currentHeight'];
        $consumer['age'] = $result['currentAge'];
        $consumer['bmi'] = $bmi;
        $result['consumerInfo'] = $consumer;

        if (!empty($result['distributionList'])) {
            $result['distributionList'] = json_decode($result['distributionList'], TRUE);
        }
        if (!empty($result['weightRatio'])) {
            $weightRatio = json_decode($result['weightRatio'], TRUE);
            foreach ($weightRatio['food'] as $item => $value) {
                $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
            }
            $result['weightRatio'] = $weightRatio;
        }
        if (!empty($result['recipe'])) {
            $result['recipe'] = json_decode($result['recipe'], TRUE);
        }
        if (!empty($result['customExchangeFood'])) {
            $result['customExchangeFood'] = json_decode($result['customExchangeFood'], TRUE);
        }
        $result['foodTemplateList'] = (new InterventionService())->queryDietTemplate();

        return ['code' => 200, 'data' => $result, 'message' => 'success'];
    }
}