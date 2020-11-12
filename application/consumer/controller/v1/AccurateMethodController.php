<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/10/13 14:00
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\AccurateMethodModel;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use app\utils\SequenceUtil;
use think\Request;

class AccurateMethodController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 查询精准报告列表
     *
     * @author   zhd
     * @date 2020-10-13 11:44:30
     * @param
     * @name time
     */
    public function getAccurateReportList(Request $request)
    {

        $userInfo = $request->userInfo;

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        $accurateMethodModel = new AccurateMethodModel();
        $prefix = '24/72h膳食回顾报告';
        $result = $accurateMethodModel->getAccurateReportList($userInfo['id'], $prefix, ['accurate.is_send' => 1], $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取已生成的报告的信息
     *
     * @author   zhd
     * @date 2020-10-12 10:38:30
     * @param Request $request
     * @name time
     * @return array
     */
    public function getAccurateReportInfo(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $reportId = $request->get("reportId", '');

        if ($consumerId == '' || $reportId == '') {
            self::returnMsg(4400);
        }

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $result = [];

        // 用户信息
        $consumerInfo = [
            'realName' => $consumerInfo['realName'],
            'age' => birthday($consumerInfo['birthDate']),
            'profession' => $consumerInfo['profession'],
            'height' => round($consumerInfo['height']),
            'pregnancyWeight' => round($consumerInfo['pregnancyWeight']),
            'bmi' => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1),
            'births' => $consumerInfo['births'],
            'registrationNumber' => $userInfo['registration_number']
        ];

        // 报告信息
        $weiXin = new Weixin();
        $res = $weiXin->queryCommon('t_food_accurate', ['is_delete' => 0, 'id' => $reportId, 'consumer_id' => $consumerId], '*');

        if (empty($res)) {
            self::returnMsg(4400, [], '报告信息不存在');
        }

        if ($res['report_start_date'] == $res['report_end_date']) {
            $reportDate = date('Y/m/d', strtotime($res['report_start_date']));
        } else {
            $reportDate = date('Y/m/d', strtotime($res['report_start_date'])) . '~' . date('Y/m/d', strtotime($res['report_end_date']));
        }

        $prefix = '24/72h膳食回顾报告';
        $report = [
            'totalKcal' => $res['total_kcal'],
            'targetKcal' => $res['target_kcal'],
            'dayNutrientIntake' => ['cho' => $res['d_cho'], 'protein' => $res['d_protein'], 'fat' => $res['d_fat']],
            'recommended' => ['cho' => $res['r_cho'], 'protein' => $res['r_protein'], 'fat' => $res['r_fat']],
            'currentIntake' => ['cho' => $res['current_intake_cho'], 'protein' => $res['current_intake_protein'], 'fat' => $res['current_intake_fat']],
            'recommendedIntake' => ['cho' => $res['recommended_intake_cho'], 'protein' => $res['recommended_intake_protein'], 'fat' => $res['recommended_intake_fat']],
            'otherNutrients' => json_decode($res['other_nutrients'], true),
            'doctorAdvice' => $res['doctor_advice'],
            'reportName' => $prefix . $reportDate,
            'reportCreateDate' => date('Y/m/d', strtotime($res['create_time'])),
            'isSend' => $res['is_send'],
            'isPrint' => $res['is_print'],
            'isSave' => $res['is_save']
        ];

        $consumerInfo['gestationalWeek'] = $res['current_gestational_week'];

        $result['consumerInfo'] = $consumerInfo;
        $result['report'] = $report;

        // 查询这几天的饮食记录
        $bloodSugarModel = new BloodSugarModel();
        $standard = [
            ['result.is_delete' ,'=', 0],
            ['result.op_status' ,'=', 0],
            ['result.consumer_id' ,'=', $consumerId],
            ['indicator.report_code' ,'=', 'meals_record_plus'],
            ['indicator.is_delete' ,'=', 0],
            ['indicator.op_status' ,'=', 0],
            ['result.record_date', '>=', $res['report_start_date']],
            ['result.record_date', '<=', $res['report_end_date']],
            ['dict.code', '=', 'standard_food_unit'],
        ];
        $standardFood = $bloodSugarModel->selectStandardFoodForPlus($standard);

        // 2. 查询营养补充剂信息
        $nutritionAgent = [
            ['result.is_delete' ,'=', 0],
            ['result.op_status' ,'=', 0],
            ['result.consumer_id' ,'=', $consumerId],
            ['indicator.report_code' ,'=', 'meals_record_plus'],
            ['indicator.is_delete' ,'=', 0],
            ['indicator.op_status' ,'=', 0],
            ['result.record_date', '>=', $res['report_start_date']],
            ['result.record_date', '<=', $res['report_end_date']],
            ['dict.code', '=', 'nutrition_agent_unit'],
        ];
        $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($nutritionAgent);
        $foodRecord = array_merge($standardFood, $nutritionAgent);

        if (!empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $result['food'][$value['recordDate']][$value['indicatorCode']][] = $value;
            }
        }

        ksort($result['food']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 精准日历
     *
     * @author   zhd
     * @date 2020-10-22 10:52:30
     * @name time
     * @param Request $request
     */
    public function accurateCalendar(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        $date = $request->get("date", date('Y-m-d', time()));

        $date = date('Y-m', strtotime($date));

        $accurateMethodModel = new AccurateMethodModel();
        // 查询饮食记录的日期
        $dateList = $accurateMethodModel->queryRecordDateMonth($consumerId, $date);

        $foodRecord = [];
        if (!empty($dateList)) {
            foreach ($dateList as $item => $value) {
                $foodRecord[$value['recordDate']] = 2;
            }
        }

        // 先查询记录六餐记录的日期
        $continuousDate = $accurateMethodModel->queryContinuousDate($consumerId, $date);
        if (!empty($continuousDate)) {
            foreach ($continuousDate as $item => $value) {
                $foodRecord[$value['recordDate']] = 1;
            }
        }

        $beginDate = date('Y-m-01', strtotime($date));
        $endDate = date('Y-m-d', strtotime("$beginDate +1 month -1 day"));
        $timeSequence = SequenceUtil::timeSequence($beginDate, $endDate, 3);

        if (!empty($foodRecord)) {
            foreach ($foodRecord as $item => $value) {
                $timeSequence[$item] = $value;
            }
        }

        self::returnMsg(200, $timeSequence);
    }
}