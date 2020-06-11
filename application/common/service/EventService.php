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
use app\utils\CalculatUtil;
use app\utils\Constant;
use think\facade\Config;

class EventService
{

    /**
     * 方法描述 发送事件
     *
     * @author   zhd
     * @date     2020-06-04 15:18:30
     * @param
     * @name time
     */
    public function sendEvent($event, $data)
    {

        switch ($event) {
            // 体重预警事件
            case 'weight_warning' :

                return $this->weightWarning($data['consumer'], $data['weightChange'], $data['gestationAge']);
                break;

            // 检查体重增长是否异常
            case 'check_weight_exception' :

                return $this->checkWeightWarning($data['consumerId'], $data['bmi']);
                break;
            default:
        }
    }

    /**
     * 方法描述 体重预警
     *
     * @author   zhd
     * @date     2020-6-1 17:56:30
     * @param
     * @name time
     * @return array
     */
    private function weightWarning($consumer, $weightChange, $gestationAge)
    {
        $weightChange = (string)$weightChange;

        $weightService = new WeightService();
        $curveWeight = $weightService->lastCurveWeight($consumer->id);
        $isLast = 0;
        if ($curveWeight['gestationAge'] == $gestationAge) {
            $isLast = 1;
        }
        // 计算bmi
        $bmi = round(CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight), 2);

        $rangeValue = $weightService->getRangeValue($bmi);

        $warningType = '';
        $warningString = '';
        $resultArray = [];
        $update = 1;

        $weiXin = new Weixin();
        $warning = $weiXin->queryCommon('t_consumer_warning', ['consumer_id' => $consumer->id, 'is_delete' => 0, 'op_status' => 0], 'id, weight_warning weightWarning');

        if ($isLast == 0) {

            // 1. 判断是否是孕中晚期
            if ($curveWeight['gestationAge'] >= Constant::EARLY_PREGNANCY) {
                // 2. 判断最新的数据是否体重异常
                $exception = $this->sendEvent('check_weight_exception', ['consumerId' => $consumer->id, 'bmi' => $bmi]);
                // 体重异常 并且原因是增重过快
                if ($exception['warningFlag'] == 1 && $exception['type'] == 3) {
                    $warningRes = $weightService->checkWeightTooFast($consumer->id, $bmi, $gestationAge);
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
            if ($gestationAge < Constant::EARLY_PREGNANCY) {

                // bmi小于30 非肥胖
                if ($bmi < Constant::MAX_BIM) {

                    if ($weightChange > Constant::WEIGHT_UPPER) {
                        // 超重预警
                        $warningType = '孕早期-bmi小于30-超重预警';
                        $warningString = '增重过多';
                        $resultArray[0] = Config::get('corveweight.early.non_obese.overweight.key1');
                        $resultArray[1] = Config::get('corveweight.early.non_obese.overweight.key2');
                        $resultArray[2] = Config::get('corveweight.early.non_obese.overweight.key3');
                    } elseif ($weightChange < Constant::WEIGHT_MINIMUM) {
                        // 减重预警
                        $warningType = '孕早期-bmi小于30-减重预警';
                        $warningString = '减重';
                        $resultArray[0] = Config::get('corveweight.early.non_obese.weight_loss.key1');
                        $resultArray[1] = Config::get('corveweight.early.non_obese.weight_loss.key2');
                        $resultArray[2] = Config::get('corveweight.early.non_obese.weight_loss.key3');
                    }
                } else {
                    if ($weightChange > Constant::WEIGHT_UPPER) {
                        // 增重预警
                        $warningType = '孕早期-bmi大等30-增重预警';
                        $warningString = '增重过多';
                        $resultArray[0] = Config::get('corveweight.early.obese.overweight.key1');
                        $resultArray[1] = Config::get('corveweight.early.obese.overweight.key2');
                        $resultArray[2] = Config::get('corveweight.early.obese.overweight.key3');
                    } elseif ($weightChange < Constant::WEIGHT_MINIMUM ) {
                        // 减重预警
                        $warningType = '孕早期-bmi大等30-减重预警';
                        $warningString = '减重';
                        $resultArray[0] = Config::get('corveweight.early.obese.minus.key1');
                    }
                }

            } else {

                if ($curveWeight['gestationAge'] >= Constant::EARLY_PREGNANCY && $curveWeight['gestationAge'] < 29) {
                    $str = "中";
                } else {
                    $str = "晚";
                }

                // 孕中晚期
                if ($bmi < Constant::MAX_BIM && $weightChange < $curveWeight['lowLimit']) {
                    // 减重预警
                    $warningType = '孕中晚期-bmi小于30-增重过少预警';
                    $warningString = '增重过少';
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.little.key1'));
                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, $rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.little.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.little.key3');
                } elseif ($bmi >= Constant::MAX_BIM && $weightChange < $curveWeight['lowLimit']) {
                    // 减重预警
                    $warningType = '孕中晚期-bmi大等30-增重过少预警';
                    $warningString = '增重过少';
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.minus.key1'));
                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, $rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.minus.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.minus.key3');
                }elseif ($weightChange > $curveWeight['upperLimit']) {
                    // 增重预警
                    $warningType = '孕中晚期-增重预警';
                    $warningString = '增重过多';
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.common.overweight.key1'));
                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, $rangeValue[0], $rangeValue[1]], Config::get('corveweight.late.common.overweight.key2'));
                    $resultArray[2] = Config::get('corveweight.late.common.overweight.key3');
                } else {

                    $warningRes = $weightService->checkWeightTooFast($consumer->id, $bmi, $gestationAge);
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
                $weiXin->insertCommon('t_consumer_warning', ['consumer_id' => $consumer->id, 'weight_warning' => 1, 'remark' => $warningString]);
            } else {
                if ($warning['weightWarning'] != 1) {
                    $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $consumer->id, 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 1, 'remark' => $warningString]);
                }
            }

            // 新增用户预警记录表
            $weiXin->insertCommon('t_log_consumer_warning', ['consumer_id' =>$consumer->id, 'remark' => $warningType, 'warning_type' => 'weight']);
        } else {

            if (!empty($warning) && $warning['weightWarning'] == 1 && $update == 1) {
                $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $consumer->id, 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 0, 'remark' => '增重合理']);
            }
        }

        return join(";", $resultArray);
    }

    /**
     * 方法描述 检查是否体重状态异常
     *
     * @author   zhd
     * @date     2020-06-09 14:25:30
     * @name  time
     * @param $consumerId
     * @param $bmi
     * @return array
     */
    private function checkWeightWarning($consumerId, $bmi)
    {
        $weightService = new WeightService();
        $curveWeight = $weightService->lastCurveWeight($consumerId);

        $gestationAge = $curveWeight['gestationAge'];

        $weightChange = $curveWeight['weightChange'];

        // 孕早期
        $warningFlag = 0;
        $type = 0;
        if ($gestationAge < Constant::EARLY_PREGNANCY) {

            // bmi小于30 非肥胖
            if ($bmi < Constant::MAX_BIM) {

                if ($weightChange > Constant::WEIGHT_UPPER) {
                    // 超重预警
                    $warningFlag = 1;
                    $type = 1;
                } elseif ($weightChange < Constant::WEIGHT_MINIMUM) {
                    // 减重预警
                    $warningFlag = 1;
                    $type = 2;
                }
            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    // 增重预警
                    $warningFlag = 1;
                    $type = 1;
                } elseif ($weightChange < Constant::WEIGHT_MINIMUM ) {
                    // 减重预警
                    $warningFlag = 1;
                    $type = 2;
                }
            }

        } else {

            // 孕中晚期
            if ($bmi < Constant::MAX_BIM && $weightChange < $curveWeight['lowLimit']) {
                // 减重预警
                $warningFlag = 1;
                $type = 2;
            } elseif ($bmi >= Constant::MAX_BIM && $weightChange < $curveWeight['lowLimit']) {
                // 减重预警
                $warningFlag = 1;
                $type = 2;
            }elseif ($weightChange > $curveWeight['upperLimit']) {
                // 增重预警
                $warningFlag = 1;
                $type = 1;
            } else {

                $warningRes = $weightService->checkWeightTooFast($consumerId, $bmi, $gestationAge);
                $warningType = $warningRes['warning'];
                if ($warningType != '') {
                    $warningFlag = 1;
                    $type = 3;
                }
            }
        }

        return ['warningFlag' => $warningFlag, 'type' => $type];
    }
}