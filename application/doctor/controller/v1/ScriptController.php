<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/14 14:20
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\ConsumerPregnancyWeightModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo;
use app\common\repo\ConsumerWeightRepo;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\WeightService;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\Send;
use think\Db;
use think\facade\Cache;
use think\Request;

class ScriptController
{

    use Send;

    /**
     * 方法描述 重置体重曲线上下中线
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2021-04-13 16:31:30
     */
    public function resetWeightCurve()
    {
        $res = Db::query('SELECT 
  c.id,
  c.`height`,
  c.pregnancy_weight,
  c.last_menstrual,
  warning.`weight_warning`,
  warning.id warningId
  
FROM
  t_consumer_pregnancy_weight a
  JOIN t_wx_consumer_info c ON a.`consumer_id` = c.`id`
  LEFT JOIN t_consumer_warning warning ON warning.`consumer_id` = c.`id` AND warning.`is_delete` = 0
WHERE a.consumer_id NOT IN 
  (SELECT 
    consumer_id 
  FROM
    t_consumer_pregnancy_weight 
  WHERE gestation_age = 0)
  and a.consumer_id = 22545 
GROUP BY a.consumer_id ');

        $weiXin = new Weixin();
        $model = new ConsumerPregnancyWeightModel;
        $weightService = new WeightService();

        foreach ($res as $item => $value) {
            $bmi = CalculatUtil::bmi($value['height'] / 100, $value['pregnancy_weight']);
            $bmi = round($bmi, 2);

            $redis = '';
            switch ($bmi) {
                case $bmi < 18.5 :
                    $redis = 'redis:weight:curve:low';
                    break;
                case 18.5 <= $bmi && $bmi < 25 :
                    $redis = 'redis:weight:curve:middle';
                    break;
                case 25 <= $bmi && $bmi < 30 :
                    $redis = 'redis:weight:curve:high';
                    break;
                case 30 <= $bmi :
                    $redis = 'redis:weight:curve:fat';
                    break;
            }

            $list = Cache::store('redis')->get($redis);
            if ($list == NULL) {
                // 计算曲线数值
//                $list = CalculatUtil::curve($bmi);
                $list = $weightService->getWeightCurve($bmi);
                Cache::store('redis')->set($redis, $list, 1800);
            }
            ConsumerPregnancyWeightRepo::delCurveWeight($value['id']);
            $birthId = findConsumerLastDeliveryId($value['id']);
            $weights = [];
            foreach ($list as &$weight) {
                $weights[] = [
                    'consumer_id' => $value['id'],
                    'delivery_id' => $birthId,
                    'pregnancy_weight' => 0,
                    'gestation_age' => $weight['week'],
                    'weight_low_limit' => $weight['lowestweight'],
                    'weight_upper_limit' => $weight['highestweight'],
                    'weight_midline_limit' => $weight['midlineWeight']
                ];
            }

            $model->insertAll($weights);
            unset($list);
            unset($weights);
            $flag = $this->resetWeight($value['id'], $value['last_menstrual'], $value['pregnancy_weight'], $birthId);

            if ($flag === TRUE) {
                $curveWeight = $weightService->lastCurveWeight($value['id']);
                if (!empty($curveWeight)) {
                    $this->weightWarning($value['id'], $curveWeight['gestationAge'], $curveWeight['weightChange'], $curveWeight['lowLimit'], $curveWeight['upperLimit'],
                        $bmi, $value['warningId'], $value['weight_warning'], $weightService, $weiXin, $birthId);
                }
            }

        }

        self::returnMsg(200, ['count' => count($res)]);
    }

    /**
     * 方法描述 重新计算体重预警状态
     *
     * @param
     * @name time
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function resetWeightWarning()
    {
        $res = Db::table('z_reset_weight_list')
            ->alias('weight')
            ->join('t_consumer_warning warning', 'warning.consumer_id = weight.id and warning.is_delete = 0', 'left')
            ->field('weight.*, warning.id warningId, warning.weight_warning')
            ->where(['flag' => 1, 'weight' => 0])
            ->limit(1000)
            ->select();

        $weightService = new WeightService();
        $weiXin = new Weixin();

        foreach ($res as $item => $value) {
            $bmi = CalculatUtil::bmi($value['height'] / 100, $value['pregnancy_weight']);
            $bmi = round($bmi, 2);

            $this->weightWarning($value['id'], $value['gestation_age'], $value['weight_change'], $value['weight_low_limit'], $value['weight_upper_limit'], $bmi, $value['warningId'], $value['weight_warning'], $weightService, $weiXin);

            $weiXin->updateCommon('z_reset_weight_list', ['id' => $value['id']], ['weight' => 1]);
        }

        self::returnMsg();
    }

    private function weightWarning($consumerId, $gestationAge, $weightChange, $lowLimit, $upperLimit, $bmi, $warningId, $weightWarning, WeightService $weightService, Weixin $weiXin, $birthId = '')
    {

        $warningType = '';
        $warningString = '';
        $resultArray = [];
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 孕早期
        if ($gestationAge <= Constant::EARLY_PREGNANCY) {

            // bmi小于30 非肥胖
            if (CommonUtil::floatcmp($bmi, Constant::MAX_BIM) == 0) {

                if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_UPPER) == 2) {
                    // 超重预警
                    $warningType = '孕早期-bmi小于30-超重预警';
                    $warningString = '增重过多';
                    $resultArray[0] = config('corveweight.early.non_obese.overweight.key1');
                    $resultArray[1] = config('corveweight.early.non_obese.overweight.key2');
                    $resultArray[2] = config('corveweight.early.non_obese.overweight.key3');

                } else if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_MINIMUM) == 0) {
                    // 减重预警
                    $warningType = '孕早期-bmi小于30-减重预警';
                    $warningString = '减重';
                    $resultArray[0] = config('corveweight.early.non_obese.weight_loss.key1');
                    $resultArray[1] = config('corveweight.early.non_obese.weight_loss.key2');
                    $resultArray[2] = config('corveweight.early.non_obese.weight_loss.key3');
                }
            } else {
                if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_UPPER) == 2) {
                    // 增重预警
                    $warningType = '孕早期-bmi大等30-增重预警';
                    $warningString = '增重过多';
                } else if (CommonUtil::floatcmp($weightChange, Constant::WEIGHT_MINIMUM) == 0) {
                    // 减重预警
                    $warningType = '孕早期-bmi大等30-减重预警';
                    $warningString = '减重';
                }
            }

        } else {
            // 孕中晚期
            if (CommonUtil::floatcmp($bmi, Constant::MAX_BIM) == 0 && CommonUtil::floatcmp($weightChange, $lowLimit) == 0) {
                // 减重预警
                $warningType = '孕中晚期-bmi小于30-增重过少预警';
                $warningString = '增重过少';
            } else if (CommonUtil::floatcmp($bmi, Constant::MAX_BIM) >= 1 && CommonUtil::floatcmp($weightChange, $lowLimit) == 0) {
                // 减重预警
                $warningType = '孕中晚期-bmi大等30-增重过少预警';
                $warningString = '增重过少';
            } else if (CommonUtil::floatcmp($weightChange, $upperLimit) == 2) {
                // 增重预警
                $warningType = '孕中晚期-增重预警';
                $warningString = '增重过多';
            } else {

                $warningRes = $weightService->checkWeightTooFast($consumerId, $bmi, $gestationAge, $lowLimit, $upperLimit);
                $warningType = $warningRes['warning'];
                $warningString = $warningRes['warningString'];
            }
        }

        if ($warningType != '') {
            if ($warningId == NULL) {
                $weiXin->insertCommon('t_consumer_warning',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'weight_warning' => 1, 'remark' => $warningString]);
            } else {
                $warningPush = $weiXin->queryCommon('t_log_warning_push',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $gestationAge - 1, 'is_delete' => 0], 'is_push');
                // 查询当前周有没有处理过，没有就重置
                $operationType = empty($warningPush) ? 0 : $warningPush['is_push'];
                $weiXin->updateCommon('t_consumer_warning',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                    ['weight_warning' => 1, 'remark' => $warningString, 'operation_type' => $operationType]);
            }

            $weiXin->insertCommon('t_log_consumer_warning',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'remark' => $warningType, 'warning_type' => 'weight']);
        } else {

            if ($warningId != NULL) {
                $warningPush = $weiXin->queryCommon('t_log_warning_push',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestational_week' => $gestationAge - 1, 'is_delete' => 0], 'is_push');
                // 查询当前周有没有处理过，没有就重置
                $operationType = empty($warningPush) ? 0 : $warningPush['is_push'];
                $weiXin->updateCommon('t_consumer_warning',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                    ['weight_warning' => 0, 'remark' => '增重合理', 'operation_type' => $operationType]);
            }
        }
    }

    public function resetWeight($consumerId, $lastMenstrual, $pregnancyWeight, $birthId = '')
    {

        // 1.先重新计算每次孕周的体重
        // 1.1获得每天记录的体重
        $consumerWeights = ConsumerWeightRepo::getConsumerWeights($consumerId, [], ['record_date' => 'ASC']);
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if (empty($consumerWeights)) {
            return FALSE;
        }
        $weekWeights = [];
        foreach ($consumerWeights as $consumerWeight) {

            if ($consumerWeight['record_date'] < $lastMenstrual) continue;
            if ($consumerWeight['record_date'] >= dueDate($lastMenstrual)) continue;

            $gestationAge = week($lastMenstrual, strtotime($consumerWeight['record_date']), 0);

            $weekWeights[$gestationAge] = $consumerWeight['weight'];
        }

        // 重置孕妇孕周体重数据
        ConsumerPregnancyWeightRepo::updateData(
            ['pregnancy_weight' => 0.00, 'weight_change' => NULL],
            [['consumer_id', '=', $consumerId], ['delivery_id', '=', $birthId], ['gestation_age', '<>', 0]]
        );

        $weiXin = new Weixin();
        $birthId = findConsumerLastDeliveryId($consumerId);
        $weiXin->updateCommon('t_consumer_pregnancy_weight',
            [['consumer_id', '=', $consumerId], ['delivery_id', '=', $birthId], ['gestation_age', '=', 0]],
            ['weight_change' => 0]);

        // 重新赋值新的数据
        foreach ($weekWeights as $week => $value) {
            $weightChange = $value - $pregnancyWeight;
            ConsumerPregnancyWeightRepo::updateData(
                ['pregnancy_weight' => $value, 'weight_change' => $weightChange],
                ['consumer_id' => $consumerId, ['delivery_id', '=', $birthId], 'gestation_age' => $week]
            );
        }

        return TRUE;
    }

    public function operationHospitalWarning(Request $request)
    {
        $outpatientId = $request->get('outpatientId', '');
        $operationType = $request->get('operationType', '');
        if ($outpatientId == '' || $operationType == '') {
            self::returnMsg(4400);
        }

        $data = Db::query("SELECT 
  consumerInfo.`last_menstrual` lastMenstrual,
  consumerInfo.`id`,
  warning.weight_warning weightWarning,
  consumerInfo.height,
  consumerInfo.pregnancy_weight pregnancyWeight 
FROM
  t_consumer_warning warning
  JOIN `t_wx_consumer_info` consumerInfo ON warning.`consumer_id` = consumerInfo.id
WHERE warning.consumer_id IN 
  (SELECT DISTINCT attention_user FROM t_attention WHERE attention_source = {$outpatientId} AND source_type = 3 AND is_delete = 0 AND user_type = 2) 
  AND warning.weight_warning = 1 
  AND warning.is_delete = 0 
  AND warning.op_status = 0 ");

        if (empty($data)) {
            self::returnMsg();
        }

        $weiXin = new Weixin();

        foreach ($data as $item => $value) {
            $week = week($value['lastMenstrual'], '', 1);
            $birthId = findConsumerLastDeliveryId($value['id']);

            $warningPush = $weiXin->queryCommon('t_log_warning_push',
                ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_delete' => 0], '*');

            if ($operationType == 1) {

                if ($value['weightWarning'] != 0) {
                    $weiXin->updateCommon('t_consumer_warning',
                        ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                        ['weight_warning' => 0, 'remark' => '增重合理', 'operation_type' => $operationType]);

                    if (empty($warningPush)) {
                        $weiXin->insertCommon('t_log_warning_push',
                            ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_push' => 1]);
                    } else {
                        $weiXin->updateCommon('t_log_warning_push',
                            ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_push' => 0], ['is_push' => 1]);
                    }
                }
            } else {
                // operationType == 2 已处理
                // 若从已处理回到未处理 则检查体重状态
                $bmi = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancy_weight']), 2);
                $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $value['id'], 'bmi' => $bmi], $birthId);
                $remark = switchWeightException($exception['type']);

                $weiXin->updateCommon('t_consumer_warning',
                    ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0],
                    ['weight_warning' => $exception['warningFlag'], 'remark' => $remark, 'operation_type' => $operationType]);

                if (empty($warningPush)) {
                    $weiXin->insertCommon('t_log_warning_push',
                        ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'gestational_week' => $week]);
                } else {
                    $weiXin->updateCommon('t_log_warning_push',
                        ['consumer_id' => $value['id'], 'delivery_id' => $birthId, 'gestational_week' => $week, 'is_push' => 1], ['is_push' => 0]);
                }
            }
        }

        self::returnMsg();
    }

    public function initRiskFeature(Request $request)
    {

        $page = $request->get('page', 1);
        $result = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_risk_screening_result risk', 'consumerInfo.id = risk.consumer_id')
            ->where(
                [
                    'risk.group_label' => Constant::HIGH_RISK_GROUP,
                    'risk.is_delete' => 0,
                ]
            )
            ->field('consumerInfo.id consumerId, consumerInfo.birth_date birthDate, consumerInfo.pregnancy_weight pregnancyWeight, consumerInfo.height, risk.illness_list illnessList')
            ->order('consumerInfo.id')
            ->paginate(500, FALSE, ['page' => $page]);

        if (!empty($result)) {

            $data = $result->toArray()['data'];
            $ids = [];
            $consumer = [];
            foreach ($data as $datum => $value) {
                array_push($ids, $value['consumerId']);
                $consumer[$value['consumerId']] = $value;
                $consumer[$value['consumerId']]['answerList'] = [];
            }

            unset($result);
            $answer = Db::table('t_risk_screening_answer')
                ->where(['is_delete' => 0])
                ->whereIn('consumer_id', $ids)
                ->field('question_code questionCode, answer, consumer_id consumerId')
                ->select();

            foreach ($answer as $i => $v) {
                array_push($consumer[$v['consumerId']]['answerList'], $v);
            }

            $weiXin = new Weixin();
            $evaluationService = new EvaluationService();
            foreach ($consumer as $datum => $value) {
                $illness = json_decode($value['illnessList'], TRUE);
                if (isset($illness['bmi']) && $illness['bmi'][0] === '≥ 24') {
                    $bmi = 24;
                } else if (isset($illness['bmi']) && $illness['bmi'][0] === '< 18.5') {
                    $bmi = 18;
                } else if (isset($illness['bmi']) && $illness['bmi'][0] === TRUE) {
                    $bmi = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);
                } else if (!isset($illness['bmi'])) {
                    $bmi = 20;
                }

                if (isset($illness['age']) && ($illness['age'][0] === '> 45' || $illness['age'][0] === TRUE)) {
                    $age = 46;
                } else {
                    $age = 20;
                }
                list($groupItem, $illnesses, $feature) = $evaluationService->getRiskScreeningIllness(new WxConsumerInfoModel(), $value['answerList'], $bmi, $age);

                $insert = [];
                $birthId = findConsumerLastDeliveryId($value['consumerId']);
                foreach ($feature as $it => $iv) {
                    array_push($insert, ['consumer_id' => $value['consumerId'], 'delivery_id' => $birthId, 'illness' => $iv]);
                }

                $weiXin->insertAllCommon('t_risk_screening_illness', $insert);
            }
        }

        self::returnMsg();
    }
}