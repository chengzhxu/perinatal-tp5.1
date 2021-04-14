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


use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\service\WeightService;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Send;
use think\Db;

class ScriptController
{

    use Send;

    /**
     * 方法描述 重置体重曲线上下中线
     *
     * @author   zhd
     * @date 2021-04-13 16:31:30
     * @param
     * @name time
     */
    public function resetWeightCurve()
    {
        $res = Db::name('z_reset_weight_list')
            ->where(['flag' => 0])
            ->limit(2000)
            ->select();

        $weightService = new WeightService();
        $weiXin = new Weixin();
        foreach ($res as $item => $value) {
            $bmi = CalculatUtil::bmi($value['height']  / 100, $value['pregnancy_weight']);
            $bmi = round($bmi, 2);

            $consumer = new WxConsumerInfoModel();
            $consumer->id = $value['id'];
            $consumer->last_menstrual = $value['last_menstrual'];
            $consumer->pregnancy_weight = $value['pregnancy_weight'];

            $weightService->resetCurve($consumer, $bmi, true);
            $weightService->resetWeight($consumer);

            $weiXin->updateCommon('z_reset_weight_list', ['id' => $value['id']], ['flag' => 1]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 重新计算体重预警状态
     *
     * @author   zhd
     * @date ${DATE} ${TIME}
     * @param
     * @name time
     */
    public function resetWeightWarning()
    {
        $res = Db::table('z_reset_weight_list')
            ->where(['flag' => 1, 'weight' => 0])
            ->limit(2000)
            ->select();

        $weightService = new WeightService();
        $weiXin = new Weixin();

        foreach ($res as $item => $value) {
            $bmi = CalculatUtil::bmi($value['height']  / 100, $value['pregnancy_weight']);
            $bmi = round($bmi, 2);

            $this->weightWarning($value['id'], $value['gestation_age'], $value['weight_change'], $value['weight_low_limit'], $value['weight_upper_limit'], $bmi, $weightService, $weiXin);

            $weiXin->updateCommon('z_reset_weight_list', ['id' => $value['id']], ['weight' => 1]);
        }

        self::returnMsg();
    }

    private function weightWarning($consumerId, $gestationAge, $weightChange, $lowLimit, $upperLimit, $bmi, WeightService $weightService, Weixin $weiXin)
    {

        $warningType = '';
        $warningString = '';
        $resultArray = [];
        $update = 1;

        // 孕早期
        if ($gestationAge < Constant::EARLY_PREGNANCY) {

            // bmi小于30 非肥胖
            if ($bmi < Constant::MAX_BIM) {

                if ($weightChange > Constant::WEIGHT_UPPER) {
                    // 超重预警
                    $warningType = '孕早期-bmi小于30-超重预警';
                    $warningString = '增重过多';
                    $resultArray[0] = config('corveweight.early.non_obese.overweight.key1');
                    $resultArray[1] = config('corveweight.early.non_obese.overweight.key2');
                    $resultArray[2] = config('corveweight.early.non_obese.overweight.key3');
                } elseif ($weightChange < Constant::WEIGHT_MINIMUM) {
                    // 减重预警
                    $warningType = '孕早期-bmi小于30-减重预警';
                    $warningString = '减重';
                    $resultArray[0] = config('corveweight.early.non_obese.weight_loss.key1');
                    $resultArray[1] = config('corveweight.early.non_obese.weight_loss.key2');
                    $resultArray[2] = config('corveweight.early.non_obese.weight_loss.key3');
                }
            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    // 增重预警
                    $warningType = '孕早期-bmi大等30-增重预警';
                    $warningString = '增重过多';
                } elseif ($weightChange < Constant::WEIGHT_MINIMUM ) {
                    // 减重预警
                    $warningType = '孕早期-bmi大等30-减重预警';
                    $warningString = '减重';
                }
            }

        } else {

            // 孕中晚期
            if ($bmi < Constant::MAX_BIM && $weightChange < $lowLimit) {
                // 减重预警
                $warningType = '孕中晚期-bmi小于30-增重过少预警';
                $warningString = '增重过少';
            } elseif ($bmi >= Constant::MAX_BIM && $weightChange < $lowLimit) {
                // 减重预警
                $warningType = '孕中晚期-bmi大等30-增重过少预警';
                $warningString = '增重过少';
            }elseif ($weightChange > $upperLimit) {
                // 增重预警
                $warningType = '孕中晚期-增重预警';
                $warningString = '增重过多';
            } else {

                $warningRes = $weightService->checkWeightTooFast($consumerId, $bmi, $gestationAge);
                $warningType = $warningRes['warning'];
                $warningString = $warningRes['warningString'];
            }
        }

        if ($warningType != '') {
            if (empty($warning)) {
                $weiXin->insertCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'weight_warning' => 1, 'remark' => $warningString]);
            } else {
                if ($warning['weightWarning'] != 1) {
                    $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 1, 'remark' => $warningString]);
                }
            }

            $weiXin->insertCommon('t_log_consumer_warning', ['consumer_id' => $consumerId, 'remark' => $warningType, 'warning_type' => 'weight']);
        } else {

            if (!empty($warning) && $warning['weightWarning'] == 1 && $update == 1) {
                $weiXin->updateCommon('t_consumer_warning', ['consumer_id' => $consumerId, 'is_delete' => 0, 'op_status' => 0], ['weight_warning' => 0, 'remark' => '增重合理']);
            }
        }
    }

}