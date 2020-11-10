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
use app\consumer\model\BloodSugarModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\utils\BaseUtil;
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
}