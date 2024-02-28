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

use app\admin\model\HospitalModel;
use app\common\abstracts\AbstractWarning;
use app\common\model\Weixin;
use app\consumer\controller\v1\BloodSugarController;
use app\consumer\model\BloodSugarModel;
use app\consumer\service\PushControlService;
use app\consumer\service\ReportCollectService;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use think\facade\Cache;

class BloodSugarService extends AbstractWarning
{

    public function getMonthStatus($date, $consumerId, $lastMenstrual, $birthId = '')
    {
        $bloodSugarModel = new BloodSugarModel();
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $where = [
            'consumer_id' => $consumerId,
            'is_delete' => 0,
            'delivery_id' => $birthId
        ];
        $res = $bloodSugarModel->getMonthStatus($date, $where);
        $result = $this->getKcalStatuses($res, $consumerId);

        // 获取当月第一天
        $beginDate = date('Y-m-01', strtotime($date));
        if ($date == date('Y-m', time())) {
            $endDate = date('Y-m-d', time());
        } else {
            $endDate = date('Y-m-d', strtotime("$beginDate +1 month -1 day"));
        }

        while ($beginDate != $endDate) {
            if (!isset($result[$endDate])) {
                $result[$endDate] = 4;
            }

            $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
        }

        if (!isset($result[$beginDate])) {
            $result[$beginDate] = 4;
        }

        return $result;

    }

    /**
     * 获取孕期的热卡
     */
    public function getKcalByDate($consumerId, $height, $pregnancyWeight, $pregnancyDate, $date, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $bloodSugarModel = new BloodSugarModel();
        $before = $bloodSugarModel->getKcalByDateBefore($consumerId, $date, $birthId);
        if (empty($before)) {
            $after = $bloodSugarModel->getKcalByDateAfter($consumerId, $date, $birthId);

            if ($after['totalHeat'] == NULL) {
                return (new StudioService())->calculateKcal($height, $pregnancyWeight, $pregnancyDate, $after['physical_activity_level'], $date);
            }

            return $after['totalHeat'];
        } else {

            if ($before['totalHeat'] == NULL) {
                return (new StudioService())->calculateKcal($height, $pregnancyWeight, $pregnancyDate, $before['physical_activity_level'], $date);
            }

            return $before['totalHeat'];
        }
    }

    /**
     * 批量判断热卡的状态
     */
    public function getKcalStatuses($values, $consumerId, $flag = 0)
    {
        $result = [];
        if (!empty($values)) {
            $deliveries = (new Weixin())->queryCommonsOrder('t_delivery_result', ['consumer_id' => $consumerId, 'is_delete' => 0], 'pregnancy_date pregnancyDate, delivery_time deliveryTime, is_born isBorn, id', 'is_born, delivery_time desc, pregnancy_date desc, id desc');
            foreach ($values as $value) {
                // 判断是否不完善
                if ($flag == 0) {
                    if (($value['breakfastKcal'] == NULL && $value['lunchKcal'] == NULL) || ($value['breakfastKcal'] == NULL && $value['dinnerKcal'] == NULL)
                        || ($value['lunchKcal'] == NULL && $value['dinnerKcal'] == NULL)) {
                        $result[$value['recordDate']] = 4;
                        continue;
                    }
                }
                // 需要根据记录的日期查找所在期间是孕期还是非孕期
                if (!empty($deliveries)) {
                    $curTime = strtotime($value['recordDate']);
                    foreach ($deliveries as $delivery) {
                        if (!empty($delivery['deliveryTime']) && $curTime >= strtotime($delivery['deliveryTime'])) {
                            // 非孕期
                            break;
                        }
                        if (!empty($delivery['pregnancyDate']) && $curTime >= strtotime($delivery['pregnancyDate'])) {
                            // 孕期
                            $result[$value['recordDate']] = CalculatUtil::kcalRange($delivery['pregnancyDate'], $value['recordDate'], $value['totalKcal'], $value['targetKcal']);
                            break;
                        }
                    }
                }
                if (empty($result[$value['recordDate']])) {
                    // 非孕期
                    $result[$value['recordDate']] = CalculatUtil::nonPregnancyKcalRange($value['totalKcal'], $value['targetKcal']);
                }
            }
        }
        return $result;
    }

    public function operationBloodSugar($recordDate, $recordCode, $indicatorList, $consumer)
    {

        $message = [];
        $weiXin = new Weixin();
        $consumerId = $consumer['id'];
        $birthId = !empty($consumer['birthId']) ? $consumer['birthId'] : findConsumerLastDeliveryId($consumerId);
        if ($recordCode == 'blood_sugar_record') {

            $bloodSugarModel = new BloodSugarModel();
            $blood = $bloodSugars = $bloodSugarModel->selectCommon('t_log_blood_sugar',
                [
                    ['record_date', '=', $recordDate],
                    ['is_delete', '=', 0],
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                ], 'consumer_id consumerId, is_mark isMark, record_value recordValue, record_type recordType');
            $bloodList = [];
            if (!empty($blood)) {
                foreach ($blood as $i => $v) {
                    $bloodList[$v['recordType']] = $v['recordValue'];
                }
            }
            //关闭了推送的用户
            $controlRes = (new PushControlService())->getControlConsumer('blood_sugar');
            $controlConsumerRes = !empty($controlRes['blood_sugar']) ? $controlRes['blood_sugar'] : [];

            //根据记录日期判断妊娠状态
            $pregnancyData = $this->getPregnancyDataByDate($consumerId, $recordDate);
            $pregnancyState = $pregnancyData['isPregnancy'] ? 'pregnancy' : 'non-pregnancy';
            $bloodSugar = $this->bloodContext($bloodSugarModel, $pregnancyState);
            foreach ($indicatorList as $item => $value) {
                if ($value['value'] == '') {
                    $weiXin->updateCommon('t_log_blood_sugar', ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'record_date' => $recordDate, 'record_type' => $value['indicatorCode']], ['is_delete' => 1]);
                } else {
                    $mark = $this->bloodWarning($value['indicatorCode'], $value['value'], $pregnancyState);
                    if (!empty($mark)) {
                        if (isset($bloodSugar[$mark])) {
                            $messages = $bloodSugar[$mark];
                            if (isset($messages[$value['indicatorCode']])) {
                                if (!isset($bloodList[$value['indicatorCode']]) || $value['value'] != $bloodList[$value['indicatorCode']]) {
                                    array_push($message, $messages[$value['indicatorCode']]);
                                }
                            }
                        }
                    }

                    $isMark = $this->bloodMark($mark);
                    if (isset($bloodList[$value['indicatorCode']]) && $value['value'] != $bloodList[$value['indicatorCode']]) {
                        $weiXin->updateCommon('t_log_blood_sugar',
                            [
                                'consumer_id' => $consumerId,
                                'delivery_id' => $birthId,
                                'record_date' => $recordDate,
                                'record_type' => $value['indicatorCode'],
                            ],
                            [
                                'record_result' => $mark,
                                'is_mark' => $isMark,
                                'record_value' => $value['value'],
                                'is_sign' => $isMark == 0 ? 0 : 1
                            ]
                        );
                    }
                    if (!isset($bloodList[$value['indicatorCode']])) {
                        $weiXin->insertCommon('t_log_blood_sugar',
                            [
                                'consumer_id' => $consumerId,
                                'delivery_id' => $birthId,
                                'record_date' => $recordDate,
                                'record_type' => $value['indicatorCode'],
                                'record_result' => $mark,
                                'is_mark' => $isMark,
                                'record_value' => $value['value'],
                                'is_sign' => $isMark == 0 ? 0 : 1
                            ]
                        );
                    }
                }
            }

            // 进行血糖记录统计操作
            // 查询血糖记录的第一次时间

            $w = [
                ['start_date', '<=', $recordDate],
                ['end_date', '>=', $recordDate],
                ['consumer_id', '=', $consumerId],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0]
            ];
            $statistic = $weiXin->queryCommon('t_blood_sugar_statistic', $w, 'start_date startDate, end_date endDate, low_num lowNum, warning_num warningNum, high_num highNum, record_num recordNum');

            if (empty($statistic)) {
                $firstDate = $bloodSugarModel->firstBloodSugarInfo($consumerId, $birthId);
                list($start, $end) = $this->addDay($firstDate['recordDate']);
                $statistic = [
                    'startDate' => $start,
                    'endDate' => $end,
                    'lowNum' => 0,
                    'warningNum' => 0,
                    'highNum' => 0,
                    'recordNum' => 0,
                    'consumerId' => $consumerId,
                    'deliveryId' => $birthId,
                ];

                $weiXin->insertCommon('t_blood_sugar_statistic', CommonUtil::camelCaseToLine($statistic));
            }

            $bloodLog = $bloodSugars = $bloodSugarModel->selectCommon('t_log_blood_sugar',
                [
                    ['record_date', '>=', $statistic['startDate']],
                    ['record_date', '<=', $statistic['endDate']],
                    ['is_delete', '=', 0],
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                ], 'consumer_id consumerId, is_mark isMark');
            if (!empty($bloodLog)) {
                $number = [];
                $recordNum = count($bloodLog);
                foreach ($bloodLog as $i => $v) {
                    if (isset($number[$v['isMark']])) {
                        $number[$v['isMark']] = $number[$v['isMark']] + 1;
                    } else {
                        $number[$v['isMark']] = 1;
                    }
                }

                $data = [
                    'low_num' => isset($number[1]) ? $number[1] : 0,
                    'warning_num' => isset($number[2]) ? $number[2] : 0,
                    'high_num' => isset($number[3]) ? $number[3] : 0,
                    'record_num' => $recordNum
                ];

                if (!in_array($consumerId, $controlConsumerRes)) {
                    $this->checkResultAndSend($consumer, $statistic['lowNum'], $data['low_num'], 'low');
                    $this->checkResultAndSend($consumer, $statistic['warningNum'], $data['warning_num'], 'warning');
                }

                $weiXin->updateCommon('t_blood_sugar_statistic', ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'start_date' => $statistic['startDate'], 'end_date' => $statistic['endDate'], 'is_delete' => 0], $data);
            } else {
                $data = ['low_num' => 0, 'warning_num' => 0, 'high_num' => 0, 'record_num' => 0];
                $weiXin->updateCommon('t_blood_sugar_statistic', ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'start_date' => $statistic['startDate'], 'end_date' => $statistic['endDate'], 'is_delete' => 0], $data);
            }
        }

        return $message;
    }

    // 新版cgm里 加上mark字段和描述字段
    public function addMarkAndProperties($value, $indicatorCode, $pregnancyState)
    {
        if (empty($value) || empty($indicatorCode)) return null;
        $result = [];
        $bloodSugar = $this->bloodContext(new BloodSugarModel(), $pregnancyState);
        $mark = $this->bloodWarning($indicatorCode, $value, $pregnancyState);
        $result['mark'] = $mark;
        if (!empty($mark) && isset($bloodSugar[$mark]) && isset($bloodSugar[$mark][$indicatorCode])) {
            $result['property'] = $bloodSugar[$mark][$indicatorCode];
        }
        return $result;
    }

    private function bloodMark($mark)
    {
        switch ($mark) {
            case 'low' :
                return 1;
            case 'warning' :
                return 2;
            case 'high' :
                return 3;
            default :
                return 0;
        }
    }

    /**
     * 方法描述 计算血糖周期
     *
     * @param $firstDay
     * @return array
     * @author   zhd
     * @date 2021-10-14 14:28:30
     * @name time
     */
    private function addDay($firstDay)
    {
        $start = $firstDay;
        $end = date('Y-m-d', strtotime('+6 day', strtotime($start)));
        $day = date('Y-m-d', time());
        while (!($day >= $start && $day <= $end)) {
            $start = date('Y-m-d', strtotime('+1 day', strtotime($end)));
            $end = date('Y-m-d', strtotime('+6 day', strtotime($start)));
        }

        return [$start, $end];
    }

    private function checkResultAndSend($consumer, $origin, $value, $type)
    {

        $flag = FALSE;
        switch ($type) {
            case 'low' :
                // 第二次以后每次出现低血糖均发送
                if ($origin < $value && $value >= 2) {
                    $flag = 'low';
                }
                break;

            case 'warning' :
                // 血糖记录后的每两次发送一次
                if ($origin < $value && (($value % 2 == 0) || ($value % 2 == 1 && $value > $origin + 2))) {
                    $flag = 'warning';
                }
                break;
        }

        if ($flag !== FALSE) {
            $template = $flag == 'low' ? Constant::BLOOD_SUGAR_LOW : Constant::BLOOD_SUGAR_WARNING;
            if ($template != '') {
                $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumer['id'], 'hospital.name hospitalName');
                $array = [
                    'first' => $consumer['real_name'],
                    'keyword1' => '血糖超标提醒-' . ($hospital ? $hospital['hospitalName'] : '围产营养'),
                    'keyword2' => '血糖超出预警标准，建议尽快复诊',//$consumer['real_name'],
                    'keyword3' => date('Y年m月d日'),
                    'keyword4' => '待预约',
                ];
                BaseUtil::sendInterventionInfo($array, $consumer['openid'], 1, $template, $consumer['id']);
            }
        }

    }

    public function reportDetail($reportId)
    {

        $reportInfo = $this->weiXin->queryCommon('t_blood_report', ['id' => $reportId, 'is_delete' => 0], '*');
        $reportInfo = CommonUtil::camelCase($reportInfo);
        $distributionList = $reportInfo['distributionList'];
        unset($reportInfo['distributionList']);

        $blood = new BloodSugarModel();
        $detail = $blood->selectCommon('t_blood_report_detail', ['report_id' => $reportId, 'is_delete' => 0], '*');
        $reportInfo['bmi'] = $reportInfo['currentBmi'];

        $result = [
            'userInfo' => $reportInfo,
            'currentDistributionList' => json_decode($distributionList, TRUE),
            'reportList' => []
        ];
        foreach ($detail as $item => $value) {
            $local = CommonUtil::camelCase($value);
            $local['reportDescribe'] = json_decode($local['reportDescribe'], TRUE);
            $local['commonReason'] = json_decode($local['commonReason'], TRUE);
            $local['strategy'] = json_decode($local['strategy'], TRUE);
            $local['intakeSituation'] = json_decode($local['intakeSituation'], TRUE);
            $local['warningMeals'] = json_decode($local['warningMeals'], TRUE);
            $result['reportList'][$local['warningType']] = $local;
        }

        return $result;
    }

    public function checkBloodAndMeal($consumerId, $date, $kcal, BloodSugarModel $bloodSugarModel, $birthId = '')
    {

        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $logBlood = $bloodSugarModel->selectCommon('t_log_blood_sugar', [
            ['consumer_id', '=', $consumerId],
            ['delivery_id', '=', $birthId],
            ['record_date', '=', $date],
            ['is_delete', '=', 0],
            ['is_mark', 'in', [1, 2, 3]],
            ['record_type', '<>', 1011]
        ], 'record_result recordResult, record_type recordType');
        if (!empty($logBlood)) {

            $isCheckYesterday = [];
            $logBloodList = [];
            foreach ($logBlood as $item => $value) {
                // 偏低暂时按低血糖算
                $logBloodList[$value['recordResult'] == 'warning' ? 'low' : $value['recordResult']][$value['recordType']] = [];
                if ($value['recordType'] == 1001 || $value['recordType'] == 1002) {
                    $isCheckYesterday[$value['recordResult'] == 'warning' ? 'low' : $value['recordResult']][$value['recordType']] = $value['recordType'];
                }
            }

            if (isset($logBloodList['low'][1004])) unset($logBloodList['low'][1004]);
            if (isset($logBloodList['low'][1007])) unset($logBloodList['low'][1007]);
            if (isset($logBloodList['low'][1010])) unset($logBloodList['low'][1010]);
            if (isset($logBloodList['low']) && empty($logBloodList['low'])) unset($logBloodList['low']);

            if (!empty($logBloodList)) {
                $meal = $bloodSugarModel->getMealType($consumerId, $date, $birthId);
                $reportList = [];
                $flag = TRUE;

                $indicator = $bloodSugarModel->selectCommon('t_user_indicator', ['report_code' => 'meals_record_plus', 'is_special' => 0, 'is_delete' => 0, 'op_status' => 0], 'indicator_code indicatorCode');

                if (!empty($meal)) {
                    $mealList = [];
                    foreach ($meal as $item => $value) {
                        $mealList[$value['recordType']] = $value['recordType'];
                    }

                    /*
                    foreach ($logBloodList as $item => $value) {
                        foreach ($value as $ii => $vv) {
                            if (isset(Constant::BLOOD_MEAL_MAPPER[$ii])) {
                                foreach (Constant::BLOOD_MEAL_MAPPER[$ii] as $i => $v) {
                                    $localFlag = true;
                                    if (!isset($mealList[$v])) {
                                        $flag = false;
                                        $localFlag = false;
                                    }

                                    if ($localFlag) {
                                        $reportList[$item][$ii] = [];
                                        foreach (Constant::BLOOD_MEAL_MAPPER[$ii] as $iii => $vvv) {
                                            array_push($reportList[$item][$ii], $vvv);
                                        }
                                    }
                                }
                            }
                        }
                    }
                    */
                    if (!empty($indicator)) {
                        $localFlag = $this->trialIncomplete($mealList, $indicator);
                        if ($localFlag) {
                            foreach ($logBloodList as $i => $v) {
                                foreach ($v as $ii => $vv) {
                                    if (isset(Constant::BLOOD_MEAL_MAPPER[$ii])) {
                                        $logBloodList[$i][$ii] = Constant::BLOOD_MEAL_MAPPER[$ii];
                                    }
                                }
                            }

                            $reportList = $logBloodList;
                        } else {
                            $flag = FALSE;
                        }
                    }
                } else {
                    $flag = FALSE;
                }

                if ($flag) {
                    if (!empty($isCheckYesterday)) {
                        $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($date)));
                        $mealYesterday = $bloodSugarModel->getMealType($consumerId, $yesterday, $birthId);
                        if (!empty($mealYesterday)) {
                            $mealListYes = [];
                            foreach ($mealYesterday as $item => $value) {
                                $mealListYes[$value['recordType']] = $value['recordType'];
                            }
                            $localFlag = $this->trialIncomplete($mealListYes, $indicator);
                            if ($localFlag) {
                                foreach ($isCheckYesterday as $i => $v) {
                                    foreach ($v as $ii => $vv) {
                                        $reportList[$i][$ii] = [];
                                    }
                                }
                            } else {
                                $reportList = [];
                            }
                        } else {
                            $reportList = [];
                        }
                    }
                } else {
                    $reportList = [];
                }

                $context = $this->composeContext($reportList, $consumerId, $date, $kcal);

                return $context;
            }
        }

        return NULL;
    }

    public function createBloodReport($userInfo, $context, $distributionList, $date, $auto)
    {
        $week = getGestationalWeek($userInfo['lastMenstrual'], $date);
        $birthId = findConsumerLastDeliveryId($userInfo['consumerId']);
        $nowWeight = $this->weiXin->queryCommonOrder('t_consumer_weight',
            ['consumer_id' => $userInfo['consumerId'], 'delivery_id' => $birthId, 'is_delete' => 0], 'weight', 'record_date desc');
        $report = [
            'consumer_id' => $userInfo['consumerId'],
            'delivery_id' => $birthId,
            'record_date' => $date,
            'last_menstrual' => $userInfo['lastMenstrual'],
            'during_pregnancy' => getGestationalWeek($userInfo['lastMenstrual'], $date) == 'mid' ? 'middle' : $week,
            'pregnancy_state' => $userInfo['pregnancyState'],
            'registration_number' => $userInfo['registrationNumber'],
            'real_name' => $userInfo['realName'],
            'age' => birthday($userInfo['birthDate']),
            'current_gestational_week' => gestationalWeek($userInfo['lastMenstrual']),
            'height' => $userInfo['height'],
            'pregnancy_weight' => $userInfo['pregnancyWeight'],
            'current_bmi' => round(CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancyWeight']), 2),
            'current_weight' => $nowWeight['weight'],
            'increase_weight' => $nowWeight['weight'] - $userInfo['pregnancyWeight'],
            'births' => $userInfo['births'],
            'distribution_list' => $distributionList,
            'is_save' => $auto == 1 ? 1 : 0,
            'is_send' => $auto == 1 ? 1 : 0,
        ];

        $reportId = $this->weiXin->insertCommon('t_blood_report', $report);
        (new ReportCollectService())->syncReport($userInfo['consumerId'], $reportId, 'blood', ['isSend' => $report['is_send'], 'isSave' => $report['is_save']]);
        if ($auto == 1) {
            $this->sendBloodReportMessage($userInfo['realName'], $reportId, $userInfo['consumerId'], $userInfo['openid']);
        }

        foreach ($context['reportList'] as $item => $value) {
            $detail = [
                'report_id' => $reportId,
                'consumer_id' => $userInfo['consumerId'],
                'delivery_id' => $birthId,
                'warning_type' => $item,
                'report_describe' => json_encode($value['reportDescribe'], JSON_UNESCAPED_UNICODE),
                'common_reason' => json_encode($value['commonReason'], JSON_UNESCAPED_UNICODE),
                'strategy' => json_encode($value['strategy'], JSON_UNESCAPED_UNICODE),
                'intake_situation' => json_encode($value['intakeSituation'], JSON_UNESCAPED_UNICODE),
                'warning_meals' => json_encode($value['warningMeals'], JSON_UNESCAPED_UNICODE),
            ];
            $this->weiXin->insertCommon('t_blood_report_detail', $detail);
        }
    }

    private function composeContext($reportList, $consumerId, $date, $kcal)
    {

        if (!empty($reportList)) {
            $context = [];
            foreach ($reportList as $item => $value) {
                $this->reportDescribe($item, $value, $context);
                $this->commonReason($item, $value, $context);
                $this->strategy($item, $value, $context);
                $this->intakeSituation($item, $value, $consumerId, $date, $kcal, $context);
            }

            return $context;
        }

        return NULL;
    }

    private function reportDescribe($item, $value, &$context)
    {
        if (!empty($value)) {
            $reportDescribe = config('bloodsugar.report_describe');
            ksort($value);
            $context['reportList'][$item]['reportDescribe'] = [];
            array_push($context['reportList'][$item]['reportDescribe'], $reportDescribe['common_begin']);
            foreach ($value as $i => $v) {
                array_push($context['reportList'][$item]['reportDescribe'], $reportDescribe[$item][$i]);
            }
            array_push($context['reportList'][$item]['reportDescribe'], $reportDescribe['common_end_' . $item]);

            $context['reportList'][$item]['reportDescribe'] = array_unique($context['reportList'][$item]['reportDescribe']);
        }
    }

    private function commonReason($item, $value, &$context)
    {

        if (!empty($value)) {
            $commonReason = config('bloodsugar.reason');
            ksort($value);
            $context['reportList'][$item]['commonReason'] = [];
            array_push($context['reportList'][$item]['commonReason'], $commonReason['common_start']);
            foreach ($value as $i => $v) {
                array_push($context['reportList'][$item]['commonReason'], $commonReason[$item][$i]);
            }

            $context['reportList'][$item]['commonReason'] = array_unique($context['reportList'][$item]['commonReason']);
        }
    }

    private function strategy($item, $value, &$context)
    {
        if (!empty($value)) {
            $strategy = config('bloodsugar.strategy');
            ksort($value);
            $context['reportList'][$item]['strategy'] = [];
            $preStrategy = $strategy[$item];

            $special = $strategy[$item . '_special'];
            $local = [];

            foreach ($value as $i => $v) {
                if (isset($special['situation'][$i])) {
                    array_push($local, $special['situation'][$i]);
                }
            }

            if (!empty($local)) {
                $start = $special['common'];
                $local = array_unique($local);
                $specialOption = join("\r\n", $local);
                $so = $start . "\r\n" . $specialOption;
                if ($item == 'low') $preStrategy[2] = $so;
                if ($item == 'high') {
                    $preStrategy[4] = $so;
                    if (isset($value[1001]) || isset($value[1002])) {
                        $preStrategy[1] = $special['dawn'];
                    }
                }

                ksort($preStrategy);
            }

            $context['reportList'][$item]['strategy'] = array_unique($preStrategy);
        }
    }

    private function intakeSituation($item, $value, $consumerId, $date, $kcal, &$context)
    {
        if (!empty($value)) {

            $context['reportList'][$item]['warningMeals'] = [];
            $summer = [];

            $isYesterday = FALSE;
            foreach ($value as $i => $v) {
                $summer = array_merge($summer, $v);
                if ($i == 1001 || $i == 1002) {
                    $isYesterday = TRUE;
                }
            }
            $summer = array_unique($summer);
            foreach ($summer as $i => $v) {
                array_push($context['reportList'][$item]['warningMeals'], $this->swap($v));
            }

            $today = $this->intake($consumerId, $date, $kcal);
            $context['reportList'][$item]['intakeSituation']['today'] = $today;
            if ($isYesterday) {
                $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($date)));
                $yesIntake = $this->intake($consumerId, $yesterday, $kcal);
                $context['reportList'][$item]['intakeSituation']['yesterday'] = $yesIntake;
            }

            return $context;
        }
    }

    private function swap($code)
    {
        switch ($code) {
            case 3001 :
                return 'breakfast';
            case 3002 :
                return 'early_plus';
            case 3003 :
                return 'lunch';
            case 3004 :
                return 'middle_plus';
            case 3005 :
                return 'dinner';
            case 3006 :
                return 'evening_plus';
        }
    }

    private function intake($consumerId, $date, $kcal, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $proportion = config('bloodsugar.recommend_proportion');
        $template = [
            "breakfast" => [],
            "early_plus" => [],
            "lunch" => [],
            "middle_plus" => [],
            "dinner" => [],
            "evening_plus" => [],
        ];
        $data = $this->weiXin->queryCommon('t_user_kcal_summary',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'record_date' => $date, 'is_delete' => 0],
            'breakfast_kcal breakfast, breakfast_plus_kcal early_plus, lunch_kcal lunch, 
            lunch_plus_kcal middle_plus, dinner_kcal dinner, dinner_plus_kcal evening_plus');

        foreach ($template as $item => $value) {
            if (!empty($data) && $data[$item] != NULL) {
                $template[$item]['intakeKcal'] = round($data[$item]);
            } else {
                $template[$item]['intakeKcal'] = 0;
            }
            $start = round($kcal * $proportion[$item]['value'][0]);
            $end = round($kcal * $proportion[$item]['value'][1]);
            $template[$item]['recommendKcal'] = $start . '-' . $end;
            $template[$item]['flag'] = (new AccurateMethodService())->intakeFlag($template[$item]['intakeKcal'], $start, $end);
        }

        return $template;
    }

    public function operationLatestTime($consumerId, $recordCode)
    {

        $bloodSugarModel = new BloodSugarModel();
        $weiXin = new Weixin();
        if (isset(Constant::VARIOUS_MONITOR_LIST[$recordCode])) {
            $flied = Constant::VARIOUS_MONITOR_LIST[$recordCode];
            $max = $bloodSugarModel->getMaxRecodeTime($consumerId, $recordCode);
            if (!empty($max)) {
                $count = $weiXin->countCommon('t_consumer_record_latest', ['consumer_id' => $consumerId, 'is_delete' => 0]);
                if ($count != 0) {
                    $weiXin->updateCommon('t_consumer_record_latest', ['consumer_id' => $consumerId, 'is_delete' => 0], [$flied => $max['recordDate']]);
                } else {
                    $weiXin->insertCommon('t_consumer_record_latest', ['consumer_id' => $consumerId, $flied => $max['recordDate']]);
                }
            }
        }
    }

    private function bloodContext(BloodSugarModel $bloodSugarModel, $type)
    {
        $bloodContext = Cache::store('redis')->get(sprintf(Constant::REDIS_BLOOD_CONTEXT, $type));
        if ($bloodContext != FALSE) {
            return json_decode($bloodContext, TRUE);
        }

        $data = $bloodSugarModel->selectCommon('t_blood_properties', ['is_delete' => 0, 'person_type' => $type], 'context_type contextType, indicator_type indicatorType, context');
        if (!empty($data)) {
            $local = [];
            foreach ($data as $item => $value) {
                $local[$value['contextType']][$value['indicatorType']] = $value['context'];
            }

            Cache::store('redis')->set(sprintf(Constant::REDIS_BLOOD_CONTEXT, $type), json_encode($local, JSON_UNESCAPED_UNICODE), 86395);

            return $local;
        }

        return [];
    }

    private function trialIncomplete($mealList, $indicator)
    {
        $localFlag = TRUE;
        foreach ($indicator as $item => $value) {
            if (!isset($mealList[$value['indicatorCode']])) {
                $localFlag = FALSE;
            }
        }

        return $localFlag;
    }

    public function sendBloodReportMessage($realName, $reportId, $consumerId, $openid)
    {
        $array = [
            'keyword1' => $realName,
            'keyword2' => date('Y-m-d H:i', time()),
        ];
        $send = BaseUtil::sendInterventionInfo($array, $openid, 1, 'blood_report_template', $consumerId, $reportId);
        if (!empty($send) && $send['messageId'] != '') {
            $signService = new SignService();
            $signService->operationSign($consumerId, $reportId, 8, 0, $send['messageId']);
        }
    }

    //根据日期获取对应孕期状态的推荐热卡值
    public function getAllKcalByDate($consumerId, $date, $birthId = '')
    {
        $pregnancyData = $this->getPregnancyDataByDate($consumerId, $date);
        $weixin = new Weixin();
        $userInfo = $weixin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');
        if ($pregnancyData['isPregnancy']) {
            return $this->getKcalByDate($consumerId, $userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $date, $pregnancyData['deliveryId']);
        }
        // 非孕期
        $res = $weixin->queryCommonOrder('t_lose_weight_report', ['consumer_id' => $consumerId, 'delivery_id' => $pregnancyData['deliveryId'], 'is_delete' => 0, 'is_send' => 1], 'id, total_heat totalHeat, activity_level activityLevel', 'id desc');
        if (!empty($res['totalHeat'])) {
            return (new StudioService())->calculateLoseWeightKcal($userInfo, 'lose_weight_physical_activity_1');
        }
        return $res['totalHeat'];
    }

    /**
     * 根据胎次信息找出当前时间所在孕期信息
     */
    public function getPregnancyDataByDate($consumerId, $date)
    {
        $delivers = (new Weixin())->queryCommonsOrder('t_delivery_result', ['consumer_id' => $consumerId, 'is_delete' => 0], 'pregnancy_date pregnancyDate, delivery_time deliveryTime, is_born isBorn, id, pregnancy_weight pregnancyWeight', 'is_born, delivery_time desc, pregnancy_date desc, id desc');
        $preDate = '';
        $nextDate = '';
        $deliveryId = 0;
        //根据分娩记录 查看当前时间是不是孕期
        if (!empty($delivers)) {
            $curTime = strtotime($date);
            foreach ($delivers as $delivery) {
                // 只要未出生 以后都是孕期
//                if ($delivery['isBorn'] === 0 && !empty($delivery['pregnancyDate']) && $curTime > strtotime('+280 day', strtotime($delivery['pregnancyDate']))) {
//                    // 比未出生的预产期 还大 是非孕期
//                    $preDate = date('Y-m-d', strtotime('+280 day', strtotime($delivery['pregnancyDate'])));
//                    $nextDate = '';
//                    break;
//                }
                if (!empty($delivery['deliveryTime']) && $curTime >= strtotime($delivery['deliveryTime'])) {
                    $preDate = date('Y-m-d', strtotime($delivery['deliveryTime']));
                    break;
                }
                if (!empty($delivery['pregnancyDate']) && $curTime >= strtotime($delivery['pregnancyDate'])) {
                    // 孕期
                    return ['isPregnancy' => true, 'preDate' => $delivery['pregnancyDate'], 'nextDate' => empty($delivery['deliveryTime']) ? '' : date('Y-m-d', strtotime($delivery['deliveryTime'])), 'deliveryId' => $delivery['id'], 'pregnancyWeight' => $delivery['pregnancyWeight']];
                }
                $deliveryId = $delivery['id'];
                $nextDate = empty($delivery['pregnancyDate']) ? '' : $delivery['pregnancyDate'];
                $preDate = '';
            }
        }
        return ['isPregnancy' => false, 'preDate' => $preDate, 'nextDate' => $nextDate, 'deliveryId' => $deliveryId];
    }
}