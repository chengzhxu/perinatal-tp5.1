<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WeightService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 17:15
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\service;

use app\admin\model\HospitalModel;
use app\common\model\ConsumerPregnancyWeightModel;
use app\common\model\ConsumerWeightModel;
use app\common\model\LogHandleModel;
use app\common\model\PregnantWeightReferenceModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo;
use app\doctor\repo\WxConsumerInfoRepo;
use app\common\repo\ConsumerWeightRepo;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\Send;
use think\facade\Config;

class WeightService
{

    use Send;

    /**
     * 计算孕周, 当孕妇自己修改体重的时候
     *
     * @param WxConsumerInfoModel $consumer
     * @param $date
     * @param $weight
     * @return bool
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-08-15 11:29
     *
     */
    public function changePregnancyWeight(WxConsumerInfoModel $consumer, $date, $weight, $birthId = '')
    {
        if ($consumer->pregnancy_state != Constant::PREGNANCY_STATE[1]) return FALSE;
        if ($date < $consumer->last_menstrual) return FALSE;
        if ($date >= dueDate($consumer->last_menstrual)) return FALSE;
        $consumerId = $consumer->id;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 1.根据日期，计算是那一次孕周
        // 末次生理期=孕1周的第一天

        // 计算孕周
        $gestationAge = week($consumer->last_menstrual, strtotime($date), 0);
        $prevDays = ($gestationAge - 1) * 7;
        $nextDays = $gestationAge * 7;

        $startWeekDate = date("Y-m-d", strtotime("+" . $prevDays . " days", strtotime($consumer->last_menstrual)));
        $endWeekDate = date("Y-m-d", strtotime("+" . $nextDays . " days", strtotime($consumer->last_menstrual)));

        $where = [];
        $where[] = ['record_date', '>=', $startWeekDate];
        $where[] = ['record_date', '<', $endWeekDate];

        $orderBy = ['record_date' => 'DESC'];

        // 获得当前日期所在孕周所有的记录
        $consumerWeight = ConsumerWeightRepo::getConsumerWeight($consumerId, $where, $orderBy, $birthId);

        if (empty($consumerWeight)) return FALSE;

        $weight = $consumerWeight['weight'];

        // 更新当前孕周的体重
        $where = [];
        $where[] = ['consumer_id', '=', $consumerId];
        $where[] = ['delivery_id', '=', $birthId];
        $where[] = ['gestation_age', '=', $gestationAge];

        $weightChange = $weight - $consumer->pregnancy_weight;

        ConsumerPregnancyWeightRepo::updateData(['pregnancy_weight' => $weight, 'weight_change' => $weightChange], $where);

        // 向事件中心发送体重预警事件
        $resMsg = '';
        if ($consumer->births == 1) {
            $resMsg = (new EventService())->sendEvent('weight_warning', ['consumer' => $consumer, 'weightChange' => $weightChange, 'gestationAge' => $gestationAge]);
        }

        return $resMsg;
    }

    /**
     * 修改或者新增某一天的体重
     *
     * @param $consumer
     * @param $date
     * @param $weight
     * @param string $remark
     * @return bool
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019/10/11 19:31
     *
     */
    public function day($consumer, $date, $weight, $remark = '', $birthId = '')
    {
        $consumerId = $consumer->id;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if (strpos($date, '.')) $date = str_replace('.', '-', $date);

        $consumerWeight = ConsumerWeightModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('delivery_id', $birthId)
            ->where('record_date', $date)
            ->find();

        if (is_null($consumerWeight)) {
            $consumerWeight = new ConsumerWeightModel;
            $consumerWeight->consumer_id = $consumerId;
            $consumerWeight->delivery_id = $birthId;
        }

        $consumerWeight->record_date = $date;
        $consumerWeight->weight = $weight;
        !empty($remark) && $consumerWeight->record_remark = $remark;
        $consumerWeight->save();

        //如果是孕前 - 更新用户当前体重信息
//        if ($consumer->pregnancy_state != Constant::PREGNANCY_STATE[0] && !empty($consumer->last_menstrual)) {
//            $model = new Weixin();
//            $where = [
//                ['consumer_id', '=', $consumerId],
//                ['delivery_id', '=', $birthId],
//                ['is_delete', '=', 0],
//                ['record_date', '<', $consumer->last_menstrual]
//            ];
//            $lastRow = $model->queryCommonOrder('t_consumer_weight', $where, 'record_date', 'record_date desc');
//            if (!$lastRow || $lastRow['record_date'] <= $date) {     //更新用户当前体重信息
//                $consumerSet = ['now_weight' => $weight];
//                $model->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerSet);
//                LogHandleModel::consumerUpdate($consumerId, __METHOD__, $birthId, $consumer, $consumerSet);
//                $model->updateCommon('t_delivery_result', ['id' => $birthId], ['now_weight' => $weight]);
//            }
//        }

        // 找最新体重给 当前体重
        $model = new Weixin();
        $new = $model->queryCommonOrder('t_consumer_weight', ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], 'weight', 'record_date desc');
        if (!empty($new)) {
            $consumerSet = ['now_weight' => $new['weight']];
            $model->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerSet);
            LogHandleModel::consumerUpdate($consumerId, __METHOD__, $birthId, $consumer, $consumerSet);
            if ($birthId > 0) {
                $model->updateCommon('t_delivery_result', ['id' => $birthId], $consumerSet);
            }
        }

        // TODO 更改孕妇体重表
        // 判断是孕几周
        return $this->changePregnancyWeight($consumer, $date, $weight, $birthId);
    }


    /**
     * 记录体重后，要重新计算孕妇体重表中的t_consumer_pregnancy_weight
     * 字段pregnancy_weight和weight_change
     *
     * @param WxConsumerInfoModel $consumer
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   Dylan
     * @datetime 2019-08-14 20:55
     */
    public function resetWeight(WxConsumerInfoModel $consumer, $birthId = '')
    {
        $consumerId = $consumer->id;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 1.先重新计算每次孕周的体重
        // 1.1获得每天记录的体重
        $consumerWeights = ConsumerWeightRepo::getConsumerWeights($consumerId, [], ['record_date' => 'ASC'], $birthId);

        $weiXin = new Weixin();

        $lastMenstrual = $consumer->last_menstrual;
        $pregnancyWeight = $consumer->pregnancy_weight;
        if ($birthId) {
            $delivery = $weiXin->queryCommon('t_delivery_result', ['id' => $birthId, 'is_delete' => 0], 'pregnancy_date, pregnancy_weight');
            if (!empty($delivery['pregnancy_date'])) $lastMenstrual = $delivery['pregnancy_date'];
            if (!empty($delivery['pregnancy_weight'])) $pregnancyWeight = $delivery['pregnancy_weight'];
        }

        $weekWeights = [];
        foreach ($consumerWeights as $consumerWeight) {

            if ($consumerWeight['record_date'] < $lastMenstrual) continue;

            $gestationAge = week($lastMenstrual, strtotime($consumerWeight['record_date']), 0);

            $weekWeights[$gestationAge] = $consumerWeight['weight'];
        }

        // 重置孕妇孕周体重数据
        ConsumerPregnancyWeightRepo::updateData(
            ['pregnancy_weight' => 0.00, 'weight_change' => NULL],
            [['consumer_id', '=', $consumerId], ['delivery_id', '=', $birthId], ['gestation_age', '<>', 0]]
        );

        $where = ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestation_age' => 0];
        $weiXin->updateCommon('t_consumer_pregnancy_weight', $where, ['weight_change' => 0]);

        // 重新赋值新的数据
        foreach ($weekWeights as $week => $value) {
            $weightChange = $value - $pregnancyWeight;
            ConsumerPregnancyWeightRepo::updateData(
                ['pregnancy_weight' => $value, 'weight_change' => $weightChange],
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestation_age' => $week]
            );
        }
    }

    /**
     * 删除指定用户的曲线
     *
     * @param WxConsumerInfoModel $consumer
     * @return int
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2020/4/7 14:51
     *
     */
    public function delCurve(WxConsumerInfoModel $consumer)
    {
        $consumerId = $consumer->id;

        return ConsumerPregnancyWeightRepo::delCurveWeight($consumerId);
    }


    /**
     * 重置孕妇体重的上限和下限
     *
     * @param WxConsumerInfoModel $consumer
     * @param $bmi
     * @param bool $isUpdate
     * @return bool
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-08-17 15:00
     *
     */
    public function resetCurve($consumerId, $bmi, $isUpdate = FALSE, $birthId = '')
    {
//        $weights = CalculatUtil::curve($bmi);
        $weights = $this->getWeightCurve($bmi);
//        $consumerId = $consumer->id;
        if (empty($consumerId) || empty($weights)) {
            return FALSE;
        }
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

//        $where = ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0];
//        $item = ConsumerPregnancyWeightModel::where($where)->find();

        if ($isUpdate) {
            foreach ($weights as &$weight) {
                $data = [
                    'weight_low_limit' => $weight['lowestweight'],
                    'weight_upper_limit' => $weight['highestweight'],
                    'weight_midline_limit' => $weight['midlineWeight']
                ];

                $set = ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestation_age' => $weight['week']];
                ConsumerPregnancyWeightRepo::updateData($data, $set);
            }
        } else {
            $list = [];
            foreach ($weights as &$weight) {
                $list[] = [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'pregnancy_weight' => 0,
                    'gestation_age' => $weight['week'],
                    'weight_low_limit' => $weight['lowestweight'],
                    'weight_upper_limit' => $weight['highestweight'],
                    'weight_midline_limit' => $weight['midlineWeight']
                ];
            }

            unset($weights);

            $model = new ConsumerPregnancyWeightModel;
            try {
                $model->insertAll($list);
                ConsumerPregnancyWeightRepo::updateData(['weight_change' => 0],
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'gestation_age' => 0]);
            } catch (\Exception $e) {
                return FALSE;
            }
        }

        return TRUE;
    }

    /**
     * 获得体重曲线的所有数据
     *
     * @param string $type
     * @param WxConsumerInfoModel $consumer
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-21 14:48
     *
     */
    public function weightCurves($type, WxConsumerInfoModel $consumer, $currentDate = '', $week = '', $birthId = '')
    {
        $consumerId = $consumer->id;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $pregnancyWeight = $consumer->pregnancy_weight;
        $lastMenstrual = $consumer->last_menstrual;
        $births = $consumer->births;
        if ($birthId) {
            $delivery = (new Weixin())->queryCommon('t_delivery_result', ['id' => $birthId, 'consumer_id' => $consumerId, 'is_delete' => 0], 'pregnancy_date, pregnancy_weight, births');
            if (empty($delivery)) {
                // 这里为空 说明胎次id和用户id不匹配 是错误的
                return [];
            }
            if (!empty($delivery['pregnancy_date'])) $lastMenstrual = $delivery['pregnancy_date'];
            if (!empty($delivery['pregnancy_weight'])) $pregnancyWeight = $delivery['pregnancy_weight'];
            if (!empty($delivery['births'])) $births = $delivery['births'];
        }

        $bmi = CalculatUtil::bmi($consumer->height / 100, $pregnancyWeight);
        $bmi = round($bmi, 2);

        $str = '孕前BMI ';
        if ($bmi < Constant::LIMIT_BIM) {
            $bmiRange = $str . '< ' . Constant::LIMIT_BIM;
        } else if ($bmi < 24) {
            $bmiRange = $str . Constant::LIMIT_BIM . '-' . 23.9;
        } else if ($bmi < Constant::MAX_BIM) {
            $bmiRange = $str . 24.0 . '-' . 27.9;
        } else {
            $bmiRange = $str . '>= ' . Constant::MAX_BIM;
        }

        $bmiRange .= 'kg/㎡ 的体重曲线';

        $curves = $this->getCurves($consumerId, $birthId);

        if ($birthId && empty($curves)) {
            $this->resetCurve($consumerId, $bmi, FALSE, $birthId);
            $this->resetWeight($consumer, $birthId);
            $curves = $this->getCurves($consumerId, $birthId);
        }

        $curveWeight = $this->lastCurveWeight($consumerId, $birthId);

        $curve = [
            "gestationAge" => "0",
            "lowLimit" => "0",
            "weightChange" => "0",
            "upperLimit" => "0",
            "midlineLimit" => "0",
            "pregnancyWeight" => "0.00"
        ];

        if (empty($curves)) {
            $curves = [$curve];

            return [
                'message' => '',
                'bmiRange' => $bmiRange,
                'lastCurveWight' => [],
                'weightCurve' => $curves,
                'births' => $births,
                'messageArray' => []
            ];
        } else if ($curves[0]['gestationAge'] != 0) {
            array_unshift($curves, $curve);
        }

        $data = [
            'bmiRange' => $bmiRange,
            'lastCurveWight' => $curveWeight,
            'weightCurve' => $curves,
            'births' => $births,
        ];

        if ($type === 'consumer') {
            list($msg, $advice) = $this->dealWeightCurveMsg(
                $bmi,
                $curveWeight['gestationAge'],
                $curveWeight['weightChange'],
                $curveWeight['lowLimit'],
                $curveWeight['upperLimit'],
                $consumer
            );
            $data['message'] = join("；", $msg);
            $data['messageArray'] = $msg;
            $data['advice'] = $advice;

            // 检查是否体重异常
            $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumer->id, 'bmi' => $bmi], $birthId);
            $data['weightFlag'] = $exception['type'];

        } else {
            $msg = $this->dealDoctorWeightCurveMsg(
                $bmi,
                $curveWeight['gestationAge'],
                $curveWeight['weightChange'],
                $curveWeight['lowLimit'],
                $curveWeight['upperLimit'],
                $consumer
            );

            $data['message'] = join("；", $msg);
            $data['messageArray'] = $msg;
        }

        if ($currentDate != '') {

            $currentWeight = [];
            if ($week == '') {
                $week = week($lastMenstrual, strtotime($currentDate));
            }

            $week = $week > 40 ? 40 : $week;

            // 体重增长记录里是记的第xx周
            $currentWeek = $data['weightCurve'][$week + 1];
            $currentWeight['currentWeight'] = $currentWeek['weightChange'];

            // 判断是孕早中晚期
            $status = getGestationalWeek($lastMenstrual, $currentDate, $week);
            if ($status == 'early') {
                $currentWeight['adviceWeight'] = '0-2';//$bmi < 28 ? '0.5-2' : '0-2';
            } else {
                $currentWeight['adviceWeight'] = $currentWeek['lowLimit'] . '-' . $currentWeek['upperLimit'];
            }

            $currentWeight['weightPlusValue'] = plusWeightValue($bmi);

            $data['currentWeight'] = $currentWeight;
        }

        return $data;
    }


    /**
     * 获得孕妇的体重曲线
     *
     * @param $consumerId
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-15 15:33
     *
     */
    public function getCurves($consumerId, $birthId)
    {
        $curves = ConsumerPregnancyWeightRepo::weightCurve($consumerId, $birthId);

        $result = [];
        $gestationAgeArr = [];
        foreach ($curves as $item) {
            if (!in_array($item['gestationAge'], $gestationAgeArr)) {
                $gestationAgeArr[] = $item['gestationAge'];
                if (is_null($item['weightChange']) || $item['weightChange'] === '') {
                    $item['weightChange'] = '';
                } else if ($item['weightChange'] == '0.00') {
                    $item['weightChange'] = 0;
                }

                $item['gestationAge'] = strval($item['gestationAge']);

                //去除小数末尾的0
                $item['lowLimit'] = floatval($item['lowLimit']);
                $item['upperLimit'] = floatval($item['upperLimit']);
                $item['midlineLimit'] = floatval($item['midlineLimit']);

                $result[] = $item;
            }
        }

        return $result;

//        return array_map(function (&$item) {
//            if (is_null($item['weightChange']) || $item['weightChange'] === '') {
//                $item['weightChange'] = '';
//            } else if ($item['weightChange'] == '0.00') {
//                $item['weightChange'] = 0;
//            }
//
//            $item['gestationAge'] = strval($item['gestationAge']);
//
//            //去除小数末尾的0
//            $item['lowLimit']     = floatval($item['lowLimit']);
//            $item['upperLimit']   = floatval($item['upperLimit']);
//            $item['midlineLimit'] = floatval($item['midlineLimit']);
//
//            return $item;
//
//        }, $curves);
    }

    /**
     * 获得最新一次的体重数据
     *
     * @param $consumerId
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-09-17
     *
     */
    public function lastWeight($consumerId, $birthId = '')
    {
        $orderBy = ['record_date' => 'DESC'];

        return ConsumerWeightRepo::getConsumerWeight($consumerId, [], $orderBy, $birthId);
    }

    /**
     * 获得最新一次的孕周体重数据
     *
     * @param $consumerId
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-15 15:43
     *
     */
    public function lastCurveWeight($consumerId, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return ConsumerPregnancyWeightRepo::lastCurveWeight($consumerId, $birthId);
    }


    /**
     * 获取孕期增重参考范围值
     */
    public function getWeightCurve($bmi)
    {
        if ($bmi > 999) $bmi = 999;
        $where = [
            ['min_bmi', '<=', $bmi],
            ['max_bmi', '>', $bmi]
        ];
        $field = [
            'weeks as week', 'min_val as lowestweight', 'max_val as highestweight'
        ];

        $result = PregnantWeightReferenceModel::where($where)->field($field)->select();
        foreach ($result as &$row) {
            if ($row['week'] <= 14) {     //0-14周上限值计算得出
                $row['highestweight'] = round(1 / 7 * $row['week'], 1);
            }

            $row['midlineWeight'] = round(($row['lowestweight'] + $row['highestweight']) / 2, 1);
        }
        $result[] = [
            'week' => 0,
            'lowestweight' => number_format(0, 2),
            'highestweight' => number_format(0, 2),
            'midlineWeight' => number_format(0, 2)
        ];

        return $result;
    }


    /**
     * 方法描述 : 当前其中提示语信息
     *  不同BMI对应的增重显示
     *   孕前BMI（kg/m2）        孕中晚期的体重增长率(kg/周）        总体体重增长范围（kg）
     *   体重不足   <18.5                 0.44-0.58                       12.5-18
     *    标准体重  18.5-24.9             0.35-0.50                       11.5-16
     *    超重    25.0-29.9               0.23-0.33                       7-11.5
     *    肥胖    ≥30.0                  0.17-0.27                        5-9
     *
     * @param $type
     * @param $bmi : 身体质量指数
     * @param $gestationAge : 孕周
     * @param $weightChange : 改变值
     * @param $lowLimit
     * @param $upperLimit
     * @return array
     * @author   rule
     * @datetime 2019/8/3 12:41
     */
    public function dealWeightCurveMsg($bmi, $gestationAge, $weightChange, $lowLimit, $upperLimit, WxConsumerInfoModel $consumer)
    {

        $resultArray = [];
        $advice = [];
        $weightChange = (string)$weightChange;
        // 孕早期
        if ($gestationAge <= Constant::EARLY_PREGNANCY) {

            // 若孕妇为多胎
            if ($consumer->births > 1) {
                $resultArray[0] = Config::get('corveweight.births.common');

                $advice = config('weightadvice.early.births');

                return [$resultArray, $advice];
            }

            //非肥胖
            if ($bmi < Constant::MAX_BIM) {
                //增长过多
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.overweight.key3');
                    $resultArray[3] = Config::get('corveweight.early.non_obese.overweight.key4');
                    $advice = config('weightadvice.early.non_obese.overweight');
                } else if ($weightChange < Constant::WEIGHT_MINIMUM) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.little.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.little.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.little.key3');
                    $resultArray[3] = Config::get('corveweight.early.non_obese.little.key4');
                    $advice = config('weightadvice.early.non_obese.little');
                    /*} elseif (Constant::WEIGHT_MINIMUM <= $weightChange && $weightChange  < Constant::WEIGHT_LIMIT) {
                        $resultArray[0] = Config::get('corveweight.early.non_obese.weight_loss.key1');
                        $resultArray[1] = Config::get('corveweight.early.non_obese.weight_loss.key2');
                        $resultArray[2] = Config::get('corveweight.early.non_obese.weight_loss.key3');
                        $advice = config('weightadvice.early.non_obese.weight_loss');*/
                } else {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.reasonable.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.reasonable.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.reasonable.key3');
                    $advice = config('weightadvice.early.non_obese.reasonable');
                }
            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.obese.overweight.key3');
                    $resultArray[3] = Config::get('corveweight.early.obese.overweight.key4');
                    $advice = config('weightadvice.early.obese.overweight');
                } else if ($weightChange < Constant::WEIGHT_MINIMUM) {
                    $resultArray[0] = Config::get('corveweight.early.obese.minus.key1');
                    $advice = config('weightadvice.early.obese.minus');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.obese.reasonable.key1');
                    $advice = config('weightadvice.early.obese.reasonable');
                }
            }
        } else {
            if ($gestationAge > Constant::EARLY_PREGNANCY && $gestationAge <= 28) {
                $str = "中";
                $week = 'middle';
            } else {
                $str = "晚";
                $week = 'late';
            }

            // 若孕妇为多胎
            if ($consumer->births > 1) {
                $resultArray[0] = Config::get('corveweight.births.common');

                $advice = config('weightadvice.' . $week . '.births');

                return [$resultArray, $advice];
            }

            $rangeValue = $this->getRangeValue($bmi);
            $rangeValue[0] = $lowLimit . '-' . $upperLimit;

            // 新改 2020-06-02
            if ($bmi < Constant::MAX_BIM && $weightChange < $lowLimit) {
                // BMI < 30 增重过少
                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.little.key1'));
                $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.little.key2'));
                $resultArray[2] = Config::get('corveweight.late.common.little.key4');
                $resultArray[3] = Config::get('corveweight.late.common.little.key3');

                $advice = config('weightadvice.' . $week . '.non_obese.little');
            } else if ($bmi >= Constant::MAX_BIM && $weightChange < $lowLimit) {
                // BMI >= 30 增重过少
                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.minus.key1'));
                $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.minus.key2'));
                $resultArray[2] = Config::get('corveweight.late.common.minus.key3');
                $resultArray[3] = Config::get('corveweight.late.common.minus.key4');

                $advice = config('weightadvice.' . $week . '.obese.little');
            } else {
                // 增重过多
                if ($weightChange > $upperLimit) {
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.overweight.key1'));
                    $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.overweight.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.overweight.key3');
                    $resultArray[3] = Config::get('corveweight.late.common.overweight.key4');

                    $advice = config('weightadvice.' . $week . '.common.overweight');
                } else {

                    // 增重合理 需判断是否增重过快
                    $warningRes = $this->checkWeightTooFast($consumer->id, $bmi, $gestationAge, $lowLimit, $upperLimit);
                    $resultArray = $warningRes['result'];

                    $advice = config('weightadvice.' . $week . '.common.reasonable');

                    // 如果为空 则为增重合理的结果
                    if (empty($resultArray)) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.reasonable.key1'));
                        $resultArray[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.reasonable.key2'));
                        $resultArray[2] = Config::get('corveweight.late.common.reasonable.key3');

                        $advice = config('weightadvice.' . $week . '.common.too_fast');
                    }
                }
            }
        }

        return [$resultArray, $advice];
    }

    /**
     * 方法描述 获取范围值
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-06-01 14:29:30
     */
    public function getRangeValue($bmi)
    {
        switch ($bmi) {
            // bmi小于18.5
            case CommonUtil::floatcmp($bmi, Constant::LIMIT_BIM) == 0:
                return ['0.37-0.56', '11-16'];
                break;
            // bmi大于30
            case CommonUtil::floatcmp($bmi, Constant::MAX_BIM) >= 1:
                return ['0.15-0.3', '5-9'];
                break;
            // bmi大于18.5 小于 25
            case CommonUtil::floatcmp($bmi, Constant::LIMIT_BIM) >= 1 && CommonUtil::floatcmp($bmi, 24) == 0:
                return ['0.26-0.48', '8-14'];
                break;
            // bmi大于25 小于 30
            case CommonUtil::floatcmp($bmi, 24) >= 1 && CommonUtil::floatcmp($bmi, Constant::MAX_BIM) == 0:
                return ['0.22-0.37', '7-11'];
                break;
        }
    }

    /**
     * 医生体重
     *
     * @param $bmi
     * @param $gestationAge
     * @param $weightChange
     * @param $lowLimit
     * @param $upperLimit
     * @return array
     * @author   Dylan
     * @datetime 2019/11/15 15:26
     *
     */
    public function dealDoctorWeightCurveMsg($bmi, $gestationAge, $weightChange, $lowLimit, $upperLimit, WxConsumerInfoModel $consumer)
    {
        $result = [];
        $weightChange = (string)$weightChange;
        // 孕早期
        if ($gestationAge <= Constant::EARLY_PREGNANCY) {
            //非肥胖
            if ($bmi < Constant::MAX_BIM) {
                $obese = 'non_obese';
                //增长过多
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $type = 'overweight';
                } else if ($weightChange < Constant::WEIGHT_LIMIT) {
                    $type = 'little';
                    /*} elseif (Constant::WEIGHT_MINIMUM <= $weightChange && $weightChange < Constant::WEIGHT_MINIMUM) {
                        $type = 'weight_loss';*/
                } else {
                    $type = 'reasonable';
                }
            } else {
                $obese = 'obese';
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $type = 'overweight';
                } else if ($weightChange < Constant::WEIGHT_MINIMUM) {
                    $type = 'minus';
                } else {
                    $type = 'reasonable';
                }
            }

            $result[] = config('doctorweight.early.' . $obese . '.' . $type . '.key1');

            return $result;
        }

        // 孕中期  孕晚期
        if ($gestationAge > Constant::EARLY_PREGNANCY && $gestationAge <= 28) {
            $str = "中";
        } else {
            $str = "晚";
        }

        if ($weightChange > $upperLimit) {
            $type = 'overweight';
        } else if ($weightChange < $lowLimit) {
            $type = 'little';
        } else {
            $warningRes = $this->checkWeightTooFast($consumer->id, $bmi, $gestationAge, $lowLimit, $upperLimit);
            $resultArray = $warningRes['result'];

            $type = empty($resultArray) ? 'reasonable' : 'too_fast';
        }
        $rangeValue = $this->getRangeValue($bmi);
        $rangeValue[0] = $lowLimit . '-' . $upperLimit;

        $replaceArr = [$str, $rangeValue[0], $rangeValue[1]];

        $result[] = str_replace(['midnight', 'interval', 'increase'], $replaceArr, config('doctorweight.late.common.' . $type . '.key1'));

        return $result;
    }


    /**
     * 方法描述 检查是否体重增重正常 但是增重过快
     *
     * @param    $consumer
     * @param $bmi
     * @name  time
     * @param $bmi
     * @return array
     * @author   zhd
     * @date     2020-06-02 15:24:30
     */
    public function checkWeightTooFast($consumerId, $bmi, $gestationAge, $lowLimit, $upperLimit)
    {
        // 判断是否增重过快
        $pregnancy = \app\consumer\repo\ConsumerWeightRepo::selectConsumerPregnancyWeight($consumerId);

        $warningType = '';
        $warningString = '';
        $array = [];

        if (!empty($pregnancy) && count($pregnancy) >= 3) {
            $rem = 1;
            foreach ($pregnancy as $item => $value) {
                // 连续4周每周增重超过最大增长值 或 2周增重超过最大增重值得两倍
                if (isset($pregnancy[$item + 1]) && $value['gestationAge'] - 1 == $pregnancy[$item + 1]['gestationAge']) {
                    $rem++;
                } else {
                    break;
                }
            }

            $rangeValue = $this->getRangeValue($bmi);
            if ($lowLimit && $upperLimit) $rangeValue[0] = $lowLimit . '-' . $upperLimit;
            $maxValue = explode('-', $rangeValue[0]);
            // 连续2周有值
            if (3 <= $rem && $rem < 5) {
                if ($pregnancy[0]['gestationAge'] - $gestationAge < 3) {

                    if ($pregnancy[0]['weightChange'] - $pregnancy[1]['weightChange'] > $maxValue[1] * 2 &&
                        $pregnancy[1]['weightChange'] - $pregnancy[2]['weightChange'] > $maxValue[1] * 2) {
                        // 连续2周超过对应每周增长率最大值2倍 预警
                        $warningType = '孕中晚期-2周-增重过快';
                        $warningString = '增重过快';
                        $array[0] = Config::get('corveweight.late.common.too_fast.key1');
                        $array[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.too_fast.key2'));
                        $array[2] = Config::get('corveweight.late.common.too_fast.key3');
                    }
                }
            }

            $flag = 0;
            // 连续4周有值
            if ($rem >= 5) {

                if ($pregnancy[0]['weightChange'] - $pregnancy[1]['weightChange'] > $maxValue[1] * 2 &&
                    $pregnancy[1]['weightChange'] - $pregnancy[2]['weightChange'] > $maxValue[1] * 2) {
                    // 连续2周超过对应每周增长率最大值2倍 预警
                    if ($pregnancy[0]['gestationAge'] - $gestationAge < 3) {
                        $warningType = '孕中晚期-2周-增重过快';
                        $warningString = '增重过快';
                        $array[0] = Config::get('corveweight.late.common.too_fast.key1');
                        $array[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.too_fast.key2'));
                        $array[2] = Config::get('corveweight.late.common.too_fast.key3');
                    }

                    $flag = 1;
                }

                if ($flag == 0) {
                    if ($pregnancy[0]['weightChange'] - $pregnancy[1]['weightChange'] > $maxValue[1] &&
                        $pregnancy[1]['weightChange'] - $pregnancy[2]['weightChange'] > $maxValue[1] &&
                        $pregnancy[2]['weightChange'] - $pregnancy[3]['weightChange'] > $maxValue[1] &&
                        $pregnancy[3]['weightChange'] - $pregnancy[4]['weightChange'] > $maxValue[1]) {
                        // 连续4周增重超过对应BMI每周增长率最大值 预警
                        if ($pregnancy[0]['gestationAge'] - $gestationAge < 5) {
                            $warningType = '孕中晚期-4周-增重过快';
                            $warningString = '增重过快';
                            $array[0] = Config::get('corveweight.late.common.too_fast.key1');
                            $array[1] = str_replace(['interval', 'increase'], [$rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.too_fast.key2'));
                            $array[2] = Config::get('corveweight.late.common.too_fast.key3');
                        }
                    }
                }
            }
        }

        return ['warning' => $warningType, 'result' => $array, 'warningString' => $warningString];
    }

    public function getWeightReportInfo($consumerId, $reportId, $isStore = FALSE)
    {

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $weiXin = new Weixin();
        $res = $weiXin->queryCommon('t_weight_report', ['id' => $reportId, 'is_delete' => 0],
            'id reportId,record_date recordDate, current_births currentBirths, diet_advice dietAdvice, other_diet_advice otherDietAdvice, sport_advice sportAdvice, is_save isSave, is_send isSend, is_print isPrint, doctor_advice doctorAdvice, current_gestational_week currentGestationalWeek, weight_curve weightCurve, message_array messageArray, weight_flag weightFlag');
        if (empty($res)) {
            self::returnMsg(4400, '报告信息未找到');
        }

        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1);
        $lastMenstrual = $consumerInfo['lastMenstrual'];

        $consumerInfo = [
            'realName' => $consumerInfo['realName'],
            'profession' => $consumerInfo['profession'],
            'height' => $consumerInfo['height'],
            'pregnancyWeight' => $consumerInfo['pregnancyWeight'],
            'bmi' => $bmi,
            'gestationalWeek' => $res['currentGestationalWeek'],
            'births' => $res['currentBirths'],
            'registrationNumber' => $consumerInfo['registrationNumber'],
            'age' => birthdayAccurate($consumerInfo['birthDate'], $res['recordDate']),
            'isEvaluation' => $consumerInfo['isEvaluation'],
        ];

        $report = [
            'advice' => [
                'diet' => json_decode($res['dietAdvice'], TRUE),
                'otherDiet' => json_decode($res['otherDietAdvice'], TRUE),
                'sport' => json_decode($res['sportAdvice'], TRUE),
            ],
            'reportId' => $res['reportId'],
            'doctorAdvice' => $res['doctorAdvice'],
            'isSave' => $res['isSave'],
            'isSend' => $res['isSend'],
            'isPrint' => $res['isPrint'],
            'weightCurve' => json_decode($res['weightCurve'], TRUE),
            'messageArray' => json_decode($res['messageArray'], TRUE),
            'weightFlag' => $res['weightFlag'],
            'recordDate' => $res['recordDate'],
        ];

        // 获取体重曲线数据
        // 加入体重曲线信息
        $consumer = new WxConsumerInfoModel();
        $consumer->id = $consumerId;
        $consumer->height = $consumerInfo['height'];
        $consumer->pregnancy_weight = $consumerInfo['pregnancyWeight'];
        $consumer->last_menstrual = $lastMenstrual;
        $consumer->is_evaluation = $consumerInfo['isEvaluation'];
        $consumer->births = $res['currentBirths'];
        //3.1 加入体重模块信息
        $standardRecordService = new StandardRecordService();
        $weightDate = $standardRecordService->weightReport($consumer, $consumerInfo['bmi'], $report['recordDate'], 0, splitWeek($res['currentGestationalWeek']));
        $report['weightInfo'] = $weightDate;

        $result = ['userInfo' => $consumerInfo, 'weight' => $report];

        if ($isStore) {         //医院商城配置
            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, ['hospital.id']);
            $store = [];
            if ($hospital) {
                $itemVal = $res['weightFlag'] == 1 ? 'fat' : ($res['weightFlag'] == 2 ? 'thin' : 'normal');
                $store = (new HospitalStoreService())->findStoreByHospital($hospital['id'], 'weight', $itemVal, 'pregnant');
            }
            $result['store'] = $store;
        }

        return $result;
    }


    /**
     * 获取用户最近体重增长数据
     */
    public function fetchLastWeightList($consumerId, $pregnancyWeight = 0, $lastMenstrual = '', $bmi = 0, $birthId = '')
    {
        if (!$consumerId || !$pregnancyWeight || !$bmi) return [];

        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $model = new Weixin();

        //因为增重参照表没有0周，所以 gestation_age+1
        $sql = "select record_date, weight from t_consumer_weight 
                where consumer_id = {$consumerId} and delivery_id = {$birthId} and is_delete = 0 
                order by record_date desc limit 3";
        $weightList = $model->queryBySql($sql);

        if (!$weightList) return [];

        $where = [
            ['min_bmi', '<=', $bmi],
            ['max_bmi', '>=', $bmi],
        ];
        $weekRes = $model->queryCommonsOrder('t_pregnant_weight_reference', $where, 'weeks, min_val, max_val', 'id');
        $weekArr = [];
        foreach ($weekRes as $w) {
            $weekArr[$w['weeks']] = [
                'minVal' => $w['min_val'],
                'maxVal' => $w['max_val']
            ];
        }

        $result = [];
        foreach ($weightList as $row) {
            $weeks = '';
            if ($lastMenstrual) list($weeks, $days) = gestationalWeek($lastMenstrual, strtotime($row['record_date']), FALSE);
            $weekItem = !empty($weekArr[$weeks]) ? $weekArr[$weeks] : [];
            if (!$weekItem) continue;

            $diffWeight = round($row['weight'] - $pregnancyWeight, 1);
            $item = [
                'bmi' => $bmi,
                'weeks' => $weeks,
                'diffWeight' => $diffWeight,
                'minVal' => $weekItem['minVal'],
                'maxVal' => $weekItem['maxVal'],
            ];
            $type = 0;          //增重正常
            if ($diffWeight > $weekItem['maxVal']) {
                $type = 1;          //增重过多
            } else if ($diffWeight < $weekItem['minVal']) {
                $type = 2;          //增重过少
            }
            $item['type'] = $type;

            $result[] = $item;
        }

        return $result;
    }

}