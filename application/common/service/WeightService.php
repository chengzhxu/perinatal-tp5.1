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


use app\common\model\ConsumerPregnancyWeightModel;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo;
use app\common\repo\ConsumerWeightRepo;
use app\utils\CalculatUtil;
use app\utils\Constant;
use think\facade\Config;

class WeightService
{
    /**
     * 记录体重后，要重新计算孕妇体重表中的t_consumer_pregnancy_weight
     * 字段pregnancy_weight和weight_change
     *
     * @author   Dylan
     * @datetime 2019-08-14 20:55
     * @param  WxConsumerInfoModel  $consumer
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function resetWeight(WxConsumerInfoModel $consumer)
    {
        $consumerId = $consumer->id;

        // 1.先重新计算每次孕周的体重
        // 1.1获得每天记录的体重
        $consumerWeights = ConsumerWeightRepo::getConsumerWeights($consumerId);

        $lastMenstrual = $consumer->last_menstrual;
        $pregnancyWeight = $consumer->pregnancy_weight;
        $startDate = date_create($lastMenstrual);


        $weekWeights = [];
        foreach ($consumerWeights as $consumerWeight) {

            if ($consumerWeight['record_date'] < $lastMenstrual) continue;
            if ($consumerWeight['record_date'] > dueDate($lastMenstrual)) continue;

            $endDate = date_create($consumerWeight['record_date']);

            $days = date_diff($endDate, $startDate)->days;

            // 计算孕周
            if ($days % 7 === 0) {
                $gestationAge = $days/7 + 1;
            } else {
                $gestationAge = floor($days/7) + 1;
            }

            $weekWeights[$gestationAge] = $consumerWeight['weight'];
        }

        // 重置孕妇孕周体重数据
        ConsumerPregnancyWeightRepo::updateData(
            ['pregnancy_weight' => 0.00, 'weight_change' => null],
            ['consumer_id' => $consumerId]
        );

        // 重新赋值新的数据
        foreach ($weekWeights as $week => $value) {
            $weightChange = $value - $pregnancyWeight;
            ConsumerPregnancyWeightRepo::updateData(
                ['pregnancy_weight' => $value, 'weight_change' => $weightChange],
                ['consumer_id' => $consumerId, 'gestation_age' => $week]
            );
        }

    }

    /**
     * 重置孕妇体重的上限和下限
     *
     * @author   Dylan
     * @datetime 2019-08-17 15:00
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $bmi
     * @param  bool  $isUpdate
     * @return bool
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     */
    public function resetCurve(WxConsumerInfoModel $consumer, $bmi, $isUpdate = false)
    {
        $weights = CalculatUtil::curve($bmi);

        $consumerId = $consumer->id;

        if (empty($consumerId)) return false;

        if (empty($weights)) return false;

        if ($isUpdate) {
            foreach ($weights as &$weight) {
                $data = [
                    'weight_low_limit' => $weight['lowestweight'],
                    'weight_upper_limit' => $weight['highestweight'],
                ];

                ConsumerPregnancyWeightRepo::updateData($data, ['consumer_id' => $consumerId, 'gestation_age' => $weight['week']]);
            }
        } else {
            $list = [];
            foreach ($weights as &$weight) {
                $list[] = [
                    'consumer_id'        => $consumerId,
                    'pregnancy_weight'   => 0,
                    'gestation_age'      => $weight['week'],
                    'weight_low_limit'   => $weight['lowestweight'],
                    'weight_upper_limit' => $weight['highestweight'],
                ];
            }

            unset($weights);

            $model = new ConsumerPregnancyWeightModel;

            try {
                $model->insertAll($list);
            } catch (\Exception $e) {
                return false;
            }
        }

        return true;
    }

    /**
     * 获得体重曲线的所有数据
     *
     * @author   Dylan
     * @datetime 2019-08-21 14:48
     *
     * @param  WxConsumerInfoModel  $consumer
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function weightCurves(WxConsumerInfoModel $consumer)
    {
        $consumerId = $consumer->id;

        $bmi = CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);
        $bmi = round($bmi, 2);

        $str = '适用于BMI';
        if ($bmi < Constant::LIMIT_BIM) {
            $bmiRange = $str . '< ' . Constant::LIMIT_BIM;
        } elseif ($bmi < 25) {
            $bmiRange = $str . '在 ' . Constant::LIMIT_BIM . '-' . 25;
        } elseif ($bmi < Constant::MAX_BIM) {
            $bmiRange = $str . '在 ' . 25 . '-' . Constant::MAX_BIM;
        } else {
            $bmiRange = $str . '> ' . Constant::MAX_BIM;
        }
        $curves = $this->getCurves($consumerId);

        $curveWeight = $this->lastCurveWight($consumerId);

        $curve = [
            "gestationAge"    => "0",
            "lowLimit"        => "0",
            "weightChange"    => "0",
            "upperLimit"      => "0",
            "pregnancyWeight" => "0.00"
        ];

        if (empty($curves)) {
            $curves = [$curve];
            return [
                'message'     => '',
                'bmiRange' => $bmiRange,
                'lastCurveWight' => [],
                'weightCurve' => $curves,
            ];
        }



        array_unshift($curves, $curve);

        $msg = $this->dealWeightCurveMsg(
            $bmi,
            $curveWeight['gestationAge'],
            $curveWeight['weightChange'],
            $curveWeight['lowLimit'],
            $curveWeight['upperLimit']
        );



        $data = [
            'message'     => join(";", $msg),
            'bmiRange' => $bmiRange,
            'lastCurveWight' => $curveWeight,
            'weightCurve' => $curves,
        ];

        return $data;
    }


    /**
     * 获得孕妇的体重曲线
     *
     * @author   Dylan
     * @datetime 2019-08-15 15:33
     *
     * @param $consumerId
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getCurves($consumerId)
    {
        $curves = ConsumerPregnancyWeightRepo::weightCurve($consumerId);

        return array_map(function (&$item){
            if (is_null($item['weightChange']) || $item['weightChange'] === '') {
                $item['weightChange'] = '';
            } else if ($item['weightChange'] < 0 || $item['weightChange'] == '0.00') {
                $item['weightChange'] = 0;
            }

            $item['gestationAge'] = strval($item['gestationAge']);

            return $item;

        }, $curves);
    }

    /**
     * 获得最新一次的体重数据
     *
     * @author   Dylan
     * @datetime 2019-08-15 15:43
     *
     * @param $consumerId
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function lastCurveWight($consumerId)
    {
        return ConsumerPregnancyWeightRepo::lastCurveWight($consumerId);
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
     * @author   rule
     * @datetime 2019/8/3 12:41
     * @param $gestationAge  : 孕周
     * @param $weightChange  : 改变值
     * @param $lowLimit
     * @param $upperLimit
     * @param $bmi  : 身体质量指数
     * @return array
     */
    public function dealWeightCurveMsg($bmi, $gestationAge, $weightChange, $lowLimit, $upperLimit)
    {
        $resultArray = [];
        // 孕早期
        if ($gestationAge < Constant::EARLY_PREGNANCY) {
            //非肥胖
            if ($bmi < Constant::MAX_BIM) {
                //增长过多
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.overweight.key3');
                } elseif ($weightChange < Constant::WEIGHT_LIMIT) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.little.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.little.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.little.key3');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.reasonable.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.reasonable.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.reasonable.key3');
                }
            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.obese.overweight.key3');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.obese.reasonable.key1');
                }
            }
        } else {
            if ($gestationAge >= Constant::EARLY_PREGNANCY && $gestationAge < 29) {
                $str = "中";
            } else {
                $str = "晚";
            }
            // 0.44-0.58
            if ($bmi < Constant::LIMIT_BIM) {
                if ($weightChange > $upperLimit) {
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.overweight.key2'));
                    $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                } else {
                    if ($weightChange < $lowLimit) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.little.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                    } else {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                    }
                }
                //0.17-0.27
            } else {
                if ($bmi > Constant::MAX_BIM) {
                    if ($weightChange > $upperLimit) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.overweight.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                    } else {
                        if ($weightChange < $lowLimit) {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.little.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                        } else {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                        }
                    }
                    //0.35-0.50
                } else {
                    if ($bmi >= Constant::LIMIT_BIM && $bmi <= 24.9) {
                        if ($weightChange > $upperLimit) {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.overweight.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                        } else {
                            if ($weightChange < $lowLimit) {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.little.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                            } else {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                            }
                        }
                        //0.23-0.33
                    } else {
                        if ($bmi >=25  && $bmi <= 29.9) {
                            if ($weightChange > $upperLimit) {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.overweight.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                            } else {
                                if ($weightChange < $lowLimit) {
                                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.little.key2'));
                                    $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                                } else {
                                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                                    $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                                }
                            }
                        }
                    }
                }
            }
        }

        return $resultArray;
    }

}