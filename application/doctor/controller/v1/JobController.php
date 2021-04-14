<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/3 14:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Send;
use think\Db;

class JobController
{

    use Send;
    /**
     * 方法描述 体重预警模板发送
     *
     * @author   zhd
     * @date     2020-06-03 14::27:30
     * @param
     * @name time
     */
    public function weightWarningTemplate()
    {

        $jObModel = new JobModel();
        $weightWarning = $jObModel->selectWeightWarningList();
        if (empty($weightWarning)) {
            trace('未查找到预警人群，任务结束');
            self::returnMsg(200, [], '未查找到预警人群，任务结束');
        }

        $outpatient = [];
        foreach ($weightWarning as $item => $value) {
            $outpatient[$value['attention_source']] = $value['countNum'];
        }

        $doctor = $jObModel->selectOutpatientDoctor(array_keys($outpatient));
        if (empty($doctor)) {
            trace('门诊医生为空，任务结束');
            self::returnMsg(200, [], '门诊医生为空，任务结束');
        }

        foreach ($doctor as $item => $value) {
            $array = [
                'keyword2' => $outpatient[$value['id']] . Constant::INDICATORS_EXCEPTION_INFO,
            ];
            BaseUtil::sendInterventionInfo($array, $value['openid'], 0, Constant::INDICATORS_EXCEPTION);
        }

        self::returnMsg();
    }

    public function sendSendOgtt()
    {
        $content = BaseUtil::querySendMsg(8, 0, 2);
        if ($content != '') {
            $jobModel = new JobModel();
            $ogttList = $jobModel->getSendOgttList();
            if (!empty($ogttList)) {
                $weiXin = new Weixin();
                foreach ($ogttList as $i => $v) {
                    //subSendCustomMsg($v['openid'], $content, 1);
                    BaseUtil::sendInterventionInfo([], $v['openid'], 1, 'detection_start_reminder', '');

                    $weiXin->updateCommon('t_wx_consumer_info', ['id' => $v['consumerId']], ['is_send_ogtt' => 1]);
                }
            }
        }

        self::returnMsg();
    }

    public function fixDueDate() {

        $result = Db::table('t_wx_consumer_info')
            ->whereRaw("last_menstrual IS NOT NULL AND due_date IS NULL")
            ->field('id, last_menstrual')
            ->select();

        if (!empty($result)) {
            $weiXin = new Weixin();
            foreach ($result as $item => $value) {
                $weiXin->updateCommon('t_wx_consumer_info', ['id' => $value['id']], ['due_date' => dueDate($value['last_menstrual'])]);
            }
        }

        return count($result);
    }

    /**
     * 处理已完善完信息但未作过GDM的患者 及 未生成体重曲线的患者
     */
    public function createWeightCurve()
    {
        $bloodSugarModel = new BloodSugarModel();
        $result = $bloodSugarModel->selectCommon('t_wx_consumer_info', ['is_evaluation' => 0, 'perfect_status' => 1], 'id, height, pregnancy_weight pregnancyWeight');

        if (!empty($result)) {
            foreach ($result as $item => $value) {
                $consumer = new WxConsumerInfoModel();
                $consumer->id = $value['id'];
                $bmi = round(CalculatUtil::bmi($value['height']  / 100, $value['pregnancyWeight']), 2);

                $weightService = new WeightService();
                $weightService->resetCurve($consumer, $bmi);
            }
        }
    }

    /**
     * 方法描述 修改其他疾病组的测评结果
     *
     * @author   zhd
     * @date 2020-11-25 10:46:30
     * @param
     * @name time
     */
    public function fixOtherGroupResult()
    {

        $jobModel = new JobModel();
        $res = $jobModel->getOtherGroupList();

        $evaluationService = new EvaluationService();
        if (!empty($res)) {
            foreach ($res as $i => $v) {

                $consumer = new WxConsumerInfoModel();
                $consumer->id = $v['consumerId'];
                // 当前组是转组
                $evaluation = json_decode($v['evaluationKeyword'], true);

                if (count($evaluation) === 2) {
                    $keyword = ['高血压', '高脂血症'];
                    $txt = '亲爱的孕妈妈，您患有高血压和高脂血症，亟需引起重视。
妊娠期高血压疾病严重威胁母婴健康，可出现抽搐、水肿、心肾功能衰竭、胎儿生长受限、胎盘早剥等情况。
而妊娠期高脂血症可增加母体发生妊娠期糖尿病、子痫前期、妊娠期高脂性胰腺炎的危险，且产后发生心血管疾病的危险亦显著增高。同时也会增加了早产、巨大儿及小于胎龄儿等风险。
因此，建议孕妈妈及时向医生咨询，并关注日常的饮食与运动管理，定期复诊。
';
                    $txt = str_replace("\n", "<br />", $txt);
                    $evaluationService->addResult($consumer, $txt, $keyword);

                }

                if (in_array('高血压', $evaluation)) {
                    $keyword = ['高血压'];
                    $txt = '亲爱的孕妈妈，您患有高血压，亟需引起重视。
妊娠期高血压疾病严重威胁母婴健康，可出现抽搐、水肿、心肾功能衰竭、胎儿生长受限、胎盘早剥等情况。妊娠期高血压与膳食有着密不可分的联系。
因此建议孕妈妈及时向医生咨询，并关注日常的饮食，定期复诊
';
                    $txt = str_replace("\n", "<br />", $txt);
                    $evaluationService->addResult($consumer, $txt, $keyword);
                }

                if (in_array('高脂血症', $evaluation)) {
                    $keyword = ['高脂血症'];
                    $txt = '亲爱的孕妈妈，您患有高脂血症，亟需引起重视，妊娠期高脂血症可增加母体发生妊娠期糖尿病、子痫前期、妊娠期高脂性胰腺炎的危险，且产后发生心血管疾病的危险亦显著增高。同时也会增加了早产、巨大儿及小于胎龄儿等风险。
因此，建议孕妈妈及时向医生咨询，并关注日常的饮食与运动管理，定期复诊。
';
                    $txt = str_replace("\n", "<br />", $txt);
                    $evaluationService->addResult($consumer, $txt, $keyword);
                }
            }
        }
    }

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

            $weightService->resetCurve($consumer, $bmi, true);
            $weightService->resetWeight($consumer);


        }

        self::returnMsg();
    }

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

            $rangeValue = $weightService->getRangeValue($bmi);

            $this->weightWarning($value['id'], $value['gestation_age'], $value['weight_change'], $value['weight_low_limit'], $value['weight_upper_limit'], $rangeValue, $bmi, $weightService, $weiXin);
        }

    }

    private function weightWarning($consumerId, $gestationAge, $weightChange, $lowLimit, $upperLimit, $rangeValue, $bmi, WeightService $weightService, Weixin $weiXin)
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
                    $resultArray[0] = config('corveweight.early.obese.overweight.key1');
                    $resultArray[1] = config('corveweight.early.obese.overweight.key2');
                    $resultArray[2] = config('corveweight.early.obese.overweight.key3');
                } elseif ($weightChange < Constant::WEIGHT_MINIMUM ) {
                    // 减重预警
                    $warningType = '孕早期-bmi大等30-减重预警';
                    $warningString = '减重';
                    $resultArray[0] = config('corveweight.early.obese.minus.key1');
                }
            }

        } else {

            if ($gestationAge >= Constant::EARLY_PREGNANCY && $gestationAge < 29) {
                $str = "中";
            } else {
                $str = "晚";
            }

            // 孕中晚期
            if ($bmi < Constant::MAX_BIM && $weightChange < $lowLimit) {
                // 减重预警
                $warningType = '孕中晚期-bmi小于30-增重过少预警';
                $warningString = '增重过少';
                $resultArray[0] = str_replace('midnight', $str, config('corveweight.late.common.little.key1'));
                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, $rangeValue[0], $rangeValue[1]], config('corveweight.late.common.little.key2'));
                $resultArray[2] = config('corveweight.late.common.little.key3');
            } elseif ($bmi >= Constant::MAX_BIM && $weightChange < $lowLimit) {
                // 减重预警
                $warningType = '孕中晚期-bmi大等30-增重过少预警';
                $warningString = '增重过少';
                $resultArray[0] = str_replace('midnight', $str, config('corveweight.late.common.minus.key1'));
                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, $rangeValue[0], $rangeValue[1]], config('corveweight.late.common.minus.key2'));
                $resultArray[2] = config('corveweight.late.common.minus.key3');
            }elseif ($weightChange > $upperLimit) {
                // 增重预警
                $warningType = '孕中晚期-增重预警';
                $warningString = '增重过多';
                $resultArray[0] = str_replace('midnight', $str, config('corveweight.late.common.overweight.key1'));
                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, $rangeValue[0], $rangeValue[1]], config('corveweight.late.common.overweight.key2'));
                $resultArray[2] = config('corveweight.late.common.overweight.key3');
            } else {

                $warningRes = $weightService->checkWeightTooFast($consumerId, $bmi, $gestationAge);
                $warningType = $warningRes['warning'];
                $resultArray = $warningRes['result'];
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