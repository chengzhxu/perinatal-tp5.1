<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/4 15:17
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\consumer\service\PushControlService;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use think\facade\Config;

class EventService
{

    /**
     * 方法描述 发送事件
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-06-04 15:18:30
     */
    public function sendEvent($event, $data, $birthId = '')
    {

        switch ($event) {
            // 体重预警事件
            case 'weight_warning' :

                return $this->weightWarning($data['consumer'], $data['weightChange'], $data['gestationAge'], $birthId);
                break;

            // 检查体重增长是否异常
            case 'check_weight_exception' :

                return $this->checkWeightWarning($data['consumerId'], $data['bmi'], $birthId);
                break;

            // 计算饮食plus热卡
            case 'calculate_plus_kcal':

                $this->kcalCalculate($data, $birthId);
                break;

            // 检查是否24未完成OGTT
            case 'check_ogtt' :

                $this->checkOgtt($data['consumerId'], $data['isSendOgtt'], $data['lastMenstrual'], $birthId);
                break;

            // 检查目标随访日是否已经预约人数已满
            case 'check_visit_limit' :

                return $this->checkVisitLimit($data['outpatientId'], $data['appointmentDate'], $data['type']);
                break;

            case 'send_custom_message' :
                return $this->sendCustomMessage($data['consumerId'], $data['openId'], $data['event']);
                break;
            default:
        }
    }

    /**
     * 方法描述 体重预警
     *
     * @param
     * @name time
     * @return array
     * @author   zhd
     * @date     2020-6-1 17:56:30
     */
    private function weightWarning($consumer, $weightChange, $gestationAge, $birthId = '')
    {
//        $weightChange = (string)$weightChange;

        $weightService = new WeightService();
        $curveWeight = $weightService->lastCurveWeight($consumer->id, $birthId);
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumer->id);
        $isLast = 0;
        if ($curveWeight['gestationAge'] == $gestationAge) {
            $isLast = 1;
        }
        // 计算bmi
        $bmi = round(CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight), 2);

        $rangeValue = $weightService->getRangeValue($bmi);
        $rangeValue[0] = $curveWeight['lowLimit'] . '-' . $curveWeight['upperLimit'];

        $warningType = '';
        $warningString = '';
        $resultArray = [];
        $update = 1;

        $weiXin = new Weixin();
        $warning = $weiXin->queryCommon('t_consumer_warning',
            ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
            'id, weight_warning weightWarning');

        if ($isLast == 0) {

            // 1. 判断是否是孕中晚期
            // 体重中取出来的周是第xx周
            if ($curveWeight['gestationAge'] > Constant::EARLY_PREGNANCY) {
                // 2. 判断最新的数据是否体重异常
                $exception = $this->sendEvent('check_weight_exception', ['consumerId' => $consumer->id, 'bmi' => $bmi], $birthId);
                // 体重异常 并且原因是增重过快
                if ($exception['warningFlag'] == 1 && $exception['type'] == 3) {
                    $warningRes = $weightService->checkWeightTooFast($consumer->id, $bmi, $gestationAge, $curveWeight['lowLimit'], $curveWeight['upperLimit']);
                    $warningType = $warningRes['warning'];
                    $resultArray = $warningRes['result'];
                    $warningString = $warningRes['warningString'];
                    if ($warningType == '') {
                        $update = 0;
                    }
                }

                // 若体重异常 且异常原因不是增重过快 则不改变预警值
                if ($exception['warningFlag'] == 1 && $exception['type'] != 3) {
                    $update = 0;
                }
            } else {
                $update = 0;
            }
        } else {
            // 孕早期
            if ($gestationAge <= Constant::EARLY_PREGNANCY) {

                // bmi小于30 非肥胖
                if (CommonUtil::floatcmp($bmi, Constant::MAX_BIM) == 0) {

                    if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_UPPER) == 2) {
                        // 超重预警
                        $warningType = '孕早期-bmi小于28-超重预警';
                        $warningString = '增重过多';
                        $resultArray[0] = Config::get('corveweight.early.non_obese.overweight.key1');
                        $resultArray[1] = Config::get('corveweight.early.non_obese.overweight.key2');
                        $resultArray[2] = Config::get('corveweight.early.non_obese.overweight.key3');
                    } else if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_MINIMUM) == 0) {
                        // 减重预警
                        $warningType = '孕早期-bmi小于28-减重预警';
                        $warningString = '减重';
                        $resultArray[0] = Config::get('corveweight.early.non_obese.weight_loss.key1');
                        $resultArray[1] = Config::get('corveweight.early.non_obese.weight_loss.key2');
                        $resultArray[2] = Config::get('corveweight.early.non_obese.weight_loss.key3');
                    }
                } else {
                    if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_UPPER) == 2) {
                        // 增重预警
                        $warningType = '孕早期-bmi大等28-增重预警';
                        $warningString = '增重过多';
                        $resultArray[0] = Config::get('corveweight.early.obese.overweight.key1');
                        $resultArray[1] = Config::get('corveweight.early.obese.overweight.key2');
                        $resultArray[2] = Config::get('corveweight.early.obese.overweight.key3');
                    } else if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_MINIMUM) == 0) {
                        // 减重预警
                        $warningType = '孕早期-bmi大等28-减重预警';
                        $warningString = '减重';
                        $resultArray[0] = Config::get('corveweight.early.obese.minus.key1');
                    }
                }

            } else {

                if ($curveWeight['gestationAge'] > Constant::EARLY_PREGNANCY && $curveWeight['gestationAge'] <= 28) {
                    $str = "中";
                } else {
                    $str = "晚";
                }

                // 孕中晚期
                if (CommonUtil::floatcmp($bmi, Constant::MAX_BIM) == 0 && CommonUtil::floatcmp($weightChange, $curveWeight['lowLimit']) == 0) {
                    // 减重预警
                    $warningType = '孕中晚期-bmi小于28-增重过少预警';
                    $warningString = '增重过少';
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.little.key1'));
                    $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.little.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.little.key3');
                } else if (CommonUtil::floatcmp($bmi, Constant::MAX_BIM) >= 1 && CommonUtil::floatcmp($weightChange, $curveWeight['lowLimit']) == 0) {
                    // 减重预警
                    $warningType = '孕中晚期-bmi大等28-增重过少预警';
                    $warningString = '增重过少';
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.minus.key1'));
                    $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.minus.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.minus.key3');
                } else if (CommonUtil::floatcmp($weightChange, $curveWeight['upperLimit']) == 2) {
                    // 增重预警
                    $warningType = '孕中晚期-增重预警';
                    $warningString = '增重过多';
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.overweight.key1'));
                    $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.overweight.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.overweight.key3');
                } else {

                    $warningRes = $weightService->checkWeightTooFast($consumer->id, $bmi, $gestationAge, $curveWeight['lowLimit'], $curveWeight['upperLimit']);
                    $warningType = $warningRes['warning'];
                    $resultArray = $warningRes['result'];
                    $warningString = $warningRes['warningString'];
                }
            }
        }

        // 如果命中预警 则进行预警处理
        if ($warningType != '') {

            // 新增或者修改 用户预警表信息
            if (empty($warning)) {
                $weiXin->insertCommon('t_consumer_warning',
                    ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'weight_warning' => 1, 'remark' => $warningString]);
            } else {
                $warningPush = $weiXin->queryCommon('t_log_warning_push',
                    ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'gestational_week' => $gestationAge - 1, 'is_delete' => 0], 'is_push');
                // 查询当前周有没有处理过，没有就重置
                $operationType = empty($warningPush) ? 0 : $warningPush['is_push'];
                $weiXin->updateCommon('t_consumer_warning',
                    ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                    ['weight_warning' => 1, 'remark' => $warningString, 'operation_type' => $operationType]);
            }

            // 新增用户预警记录表
            $weiXin->insertCommon('t_log_consumer_warning',
                ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'remark' => $warningType, 'warning_type' => 'weight']);
        } else {

            if (!empty($warning) && $update == 1) {
                $warningPush = $weiXin->queryCommon('t_log_warning_push',
                    ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'gestational_week' => $gestationAge - 1, 'is_delete' => 0], 'is_push');
                // 查询当前周有没有处理过，没有就重置
                $operationType = empty($warningPush) ? 0 : $warningPush['is_push'];
                $weiXin->updateCommon('t_consumer_warning',
                    ['consumer_id' => $consumer->id, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                    ['weight_warning' => 0, 'remark' => '增重合理', 'operation_type' => $operationType]);
            }
        }

        return join(";", $resultArray);
    }

    /**
     * 方法描述 检查是否体重状态异常
     *
     * @param $consumerId
     * @param $bmi
     * @return array
     * @author   zhd
     * @date     2020-06-09 14:25:30
     * @name  time
     */
    private function checkWeightWarning($consumerId, $bmi, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $weightService = new WeightService();
        $curveWeight = $weightService->lastCurveWeight($consumerId, $birthId);

        // 孕早期
        $warningFlag = 0;
        $type = 0;
        $message = [];

        if (!$curveWeight) return ['warningFlag' => $warningFlag, 'type' => $type, 'message' => $message];

        $gestationAge = $curveWeight['gestationAge'];
        $weightChange = $curveWeight['weightChange'];

        if ($gestationAge <= Constant::EARLY_PREGNANCY) {

            // bmi小于30 非肥胖
            if ($bmi < Constant::MAX_BIM) {

                if ($weightChange > Constant::WEIGHT_UPPER) {
                    // 超重预警
                    $warningFlag = 1;
                    $type = 1;
                } else if ($weightChange < Constant::WEIGHT_MINIMUM) {
                    // 减重预警
                    $warningFlag = 1;
                    $type = 2;
                }
                if ($warningFlag == 1) {
                    array_push($message, config('corveweight.early.non_obese')['overweight']['key3']);
                    array_push($message, config('corveweight.early.non_obese')['overweight']['key4']);
                } else {
                    array_push($message, config('corveweight.early.non_obese')['reasonable']['key3']);
                }

            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    // 增重预警
                    $warningFlag = 1;
                    $type = 1;
                    array_push($message, config('corveweight.early.obese')['overweight']['key3']);
                    array_push($message, config('corveweight.early.obese')['overweight']['key4']);
                } else if ($weightChange < Constant::WEIGHT_MINIMUM) {
                    // 减重预警
                    $warningFlag = 1;
                    $type = 2;
                    array_push($message, config('corveweight.early.obese')['minus']['key2']);
                }

                if ($warningFlag == 0) {
                    array_push($message, config('corveweight.early.obese')['reasonable']['key2']);
                }
            }

        } else {

            // 孕中晚期
            if ($bmi < Constant::MAX_BIM && $weightChange < $curveWeight['lowLimit']) {
                // 减重预警
                $warningFlag = 1;
                $type = 2;
                array_push($message, config('corveweight.late.common')['little']['key4']);
                array_push($message, config('corveweight.late.common')['little']['key3']);
            } else if ($bmi >= Constant::MAX_BIM && $weightChange < $curveWeight['lowLimit']) {
                // 减重预警
                $warningFlag = 1;
                $type = 2;
                array_push($message, config('corveweight.late.common')['little']['key4']);
                array_push($message, config('corveweight.late.common')['little']['key3']);
            } else if ($weightChange > $curveWeight['upperLimit']) {
                // 增重预警
                $warningFlag = 1;
                $type = 1;
                array_push($message, config('corveweight.late.common')['overweight']['key3']);
                array_push($message, config('corveweight.late.common')['overweight']['key4']);
            } else {

                $warningRes = $weightService->checkWeightTooFast($consumerId, $bmi, $gestationAge, $curveWeight['lowLimit'], $curveWeight['upperLimit']);
                $warningType = $warningRes['warning'];
                if ($warningType != '') {
                    $warningFlag = 1;
                    $type = 3;
                }
            }

            if ($warningFlag == 0) {
                array_push($message, config('corveweight.late.common')['reasonable']['key3']);
            }
        }

        return ['warningFlag' => $warningFlag, 'type' => $type, 'message' => $message];
    }

    private function kcalCalculate($data, $birthId = '')
    {
        $weiXin = new Weixin();

        // 1. 查询该条记录的信息
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($data['consumerId']);
        $queryWhere = [
            'consumer_id' => $data['consumerId'],
            'delivery_id' => $birthId,
            'record_date' => $data['recordDate'],
            'record_type' => $data['recordType'],
            'record_key' => $data['recordKey'],
            'op_status' => 0,
            'is_delete' => 0,
        ];

        $minus = 0;
        $plus = 0;
        $res = $weiXin->queryCommon('t_user_record_result', $queryWhere, 'record_key, record_value, value_unit');

        if (!empty($res) && $res['record_value'] != NULL && $res['value_unit'] != NULL) {
            if ($data['flag'] == 2) {
                // 1.1 计算需要扣除的热卡
                $baseValue = $weiXin->queryCommon('t_sys_dict_item', ['id' => $res['value_unit'], 'is_delete' => 0, 'op_status' => 0], 'item_value1');
                if (!empty($baseValue) && $baseValue['item_value1'] != NULL) {
                    $minus = $baseValue['item_value1'] * $res['record_value'];
                }
            }
        }

        // 1.2 计算需要加上的热卡值
        $plusValue = $weiXin->queryCommon('t_sys_dict_item', ['id' => $data['valueUnit'], 'is_delete' => 0, 'op_status' => 0], 'item_value1');
        if (!empty($plusValue) && $plusValue['item_value1'] != NULL) {
            $plus = $plusValue['item_value1'] * $data['recordValue'];
        }

        // 1.3 查询用户今日热卡记录汇总表
        $summary = $weiXin->queryCommon('t_user_kcal_summary', [
            'consumer_id' => $data['consumerId'],
            'delivery_id' => $birthId,
            'is_delete' => 0,
            'record_date' => $data['recordDate'],
        ], '*');

        // 查询食物热卡
        $energyKcal = $weiXin->queryCommon('t_standard_food', ['id' => $data['recordKey'], 'is_delete' => 0], 'energy_kcal');

        $foodBaseKcal = (!empty($energyKcal['energy_kcal']) && $energyKcal['energy_kcal'] > 0 ? $energyKcal['energy_kcal'] : 0) / 100;

        if (!empty($summary)) {
            $field = $this->switchField($data['recordType']);
            $pmVal = ($plus - $minus) * $foodBaseKcal;

            $totalKcal = $summary['total_kcal'] + $pmVal;
            $fieldKcal = $summary[$field] + $pmVal;
            $weiXin->updateCommon('t_user_kcal_summary',
                [
                    'consumer_id' => $data['consumerId'],
                    'delivery_id' => $birthId,
                    'record_date' => $data['recordDate']
                ],
                [
                    'total_kcal' => $totalKcal > 0 ? $totalKcal : 0,
                    $field => $fieldKcal > 0 ? $fieldKcal : 0,
                ]);
        } else {
            $field = $this->switchField($data['recordType']);

            $totalKcal = $summary['total_kcal'] - $minus + $plus;
            $fieldKcal = $summary[$field] - $minus + $plus;

            $weiXin->insertCommon('t_user_kcal_summary', [
                'consumer_id' => $data['consumerId'],
                'delivery_id' => $birthId,
                'record_date' => $data['recordDate'],
                'total_kcal' => $totalKcal > 0 ? $totalKcal : 0,
                $field => $fieldKcal > 0 ? $fieldKcal : 0,
            ]);
        }

    }

    private function checkOgtt($consumerId, $isSendOgtt, $lastMenstrual, $birthId)
    {
        if ($isSendOgtt == 0) {
            $weiXin = new Weixin();
            $res = $weiXin->queryCommon('t_biochemical_results',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'indicator_code' => 1001, 'is_delete' => 0, 'op_status' => 0], 'id');
            if (empty($res)) {
                $week = week($lastMenstrual, '', 1);
                if ($week >= 24) {
                    $wxConsumerInfoModel = new WxConsumerInfoModel();
                    $consumerInfo = $wxConsumerInfoModel->getOpenId($consumerId);
                    $content = BaseUtil::querySendMsg(8, 0, 2);
                    if ($content != '') {
                        //判断用户是否关闭推送
                        if (!(new PushControlService())->getControlConsumer('ogtt', $consumerId)) {
                            //subSendCustomMsg($consumerInfo['openId'], $content, 1);
                            BaseUtil::sendInterventionInfo([], $consumerInfo['openId'], 1, 'detection_start_reminder', $consumerId);

                            $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], ['is_send_ogtt' => 1]);
                        }
                    }
                }
            } else {
                $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], ['is_send_ogtt' => 1]);
            }
        }
    }

    private function switchField($recordType)
    {
        switch ($recordType) {
            case 3001:
                return 'breakfast_kcal';
                break;
            case 3002:
                return 'breakfast_plus_kcal';
                break;
            case 3003:
                return 'lunch_kcal';
                break;
            case 3004:
                return 'lunch_plus_kcal';
                break;
            case 3005:
                return 'dinner_kcal';
                break;
            case 3006:
                return 'dinner_plus_kcal';
                break;
            default:
        }

    }

    private function checkVisitLimit($outpatientId, $appointmentDate, $type)
    {

        $weiXin = new Weixin();
        $visitLimit = $weiXin->queryCommon('t_visit_limit',
            [
                'hospital_outpatient_id' => $outpatientId,
                'is_open' => 0,
                'is_delete' => 0
            ], 'id, am_num amNum, pm_num pmNum, num');

        if (empty($visitLimit)) {
            return TRUE;
        }

        $visitType = [0];
        if ($type == 1 || $type == 2) {
            array_push($visitType, $type);
        }

        $num = $weiXin->countCommon('t_consumer_visit',
            [
                ['rel_outpatient_id', '=', $outpatientId],
                ['is_delete', '=', 0],
                ['appointment_date', '=', $appointmentDate],
                ['visit_type', 'in', $visitType],
                ['op_status', '=', 0]
            ]);

        if (!empty($visitLimit['num']) && $num > $visitLimit['num']) {
            return FALSE;
        }

        return TRUE;
    }

    private function sendCustomMessage($consumerId, $openId, $event)
    {

        $weiXin = new Weixin();

        // 查询扫码关注信息
        $attention = $weiXin->queryCommonOrder('t_attention', ['attention_user' => $consumerId, 'user_type' => 2, 'source_type' => 3, 'is_delete' => 0], 'attention_source', 'id desc');

        if (empty($attention)) {
            $this->defaultMessagePush($openId, $event);

            return FALSE;
        }

        $data = $weiXin->queryCommon('t_push_custom_message', ['rel_outpatient_id' => $attention['attention_source'], 'push_event' => $event, 'is_delete' => 0, 'is_open' => 1], 'push_message pushMessage');
        // 若未设置 则推送默认文案
        if (empty($data) || $data['pushMessage'] == '') {

            $this->defaultMessagePush($openId, $event);

            return FALSE;
        }

        // 发送自定义事件消息
        subSendCustomMsg($openId, $data['pushMessage'], WxUserInfoModel::USER_TYPE_CONSUMER);

        return TRUE;
    }

    public function defaultMessagePush($event, $pregnancyState)
    {
        $message = [];
        if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {
            switch ($event) {
                case 'ffq' :
                case 'gdm' :
                    array_push($message, (new PushService())->getEvaluationResultPushTitle(7));

                    return $message;
                    /*if ($pushTitle = (new PushService())->getEvaluationResultPushTitle(7)) {
                        subSendCustomMsg($openId, $pushTitle, WxUserInfoModel::USER_TYPE_CONSUMER);
                    }*/
                    break;

                default:
                    return $message;
            }
        } else {
            return $message;
        }

    }
}