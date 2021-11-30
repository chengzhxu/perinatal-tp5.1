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


use app\common\abstracts\AbstractWarning;
use app\common\model\Weixin;
use app\consumer\controller\v1\BloodSugarController;
use app\consumer\model\BloodSugarModel;
use app\utils\BaseUtil;
use app\utils\CommonUtil;
use app\utils\Constant;

class BloodSugarService extends AbstractWarning
{

    public function getMonthStatus($date, $consumerId, $lastMenstrual)
    {
        $bloodSugarModel = new BloodSugarModel();
        $res = $bloodSugarModel->getMonthStatus($date, ['consumer_id' => $consumerId, 'is_delete' => 0]);
        $result = [];

        if (!empty($res)) {

            foreach ($res as $item => $value) {

                $result[$value['recordDate']] = $this->getKcalStatus($value, $lastMenstrual);
            }
        }

        // 获取当月第一天
        $beginDate=date('Y-m-01', strtotime($date));
        if ($date == date('Y-m', time())) {
            $endDate = date('Y-m-d', time());
        } else {
            $endDate =  date('Y-m-d', strtotime("$beginDate +1 month -1 day"));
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

    public function getKcalByDate($consumerId, $date)
    {

        $bloodSugarModel = new BloodSugarModel();
        $before = $bloodSugarModel->getKcalByDateBefore($consumerId, $date);
        if (empty($before)) {
            $after = $bloodSugarModel->getKcalByDateAfter($consumerId, $date);

            if ($after['totalHeat'] == null) {
                $weiXin = new Weixin();
                $userInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');
                return (new BloodSugarController())->calculateKcal($userInfo, $after['physical_activity_level'], $date);
            }
            return $after['totalHeat'];
        } else {

            if ($before['totalHeat'] == null) {
                $weiXin = new Weixin();
                $userInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');
                return (new BloodSugarController())->calculateKcal($userInfo, $before['physical_activity_level'], $date);
            }
            return $before['totalHeat'];
        }
    }

    public function getKcalStatus($value, $lastMenstrual, $flag = 0)
    {
        // 判断是否不完善
        if ($flag == 0) {
            if (($value['breakfastKcal'] == null && $value['lunchKcal'] == null) || ($value['breakfastKcal'] == null && $value['dinnerKcal'] == null)
                || ($value['lunchKcal'] == null && $value['dinnerKcal'] == null)) {

                return 4;
            }
        }

        // 根据日期判断孕周
        $week = week($lastMenstrual, strtotime($value['recordDate']), 1);

        $baseKcal = $week < 14 ? 1500 : 1800;
        // 判断是否是警示
        if ($value['totalKcal'] < $baseKcal) {
            return 3;
        }

        // 判断是否是提醒
        if (($baseKcal <= $value['totalKcal'] && $value['totalKcal'] < $value['targetKcal'] - 90) || ($value['totalKcal'] > $value['targetKcal'] + 90)) {
            return 2;
        }

        // 否则为正常
        return 1;
    }

    public function operationBloodSugar($recordDate, $recordCode, $indicatorList, $consumer)
    {

        $message = [];
        $weiXin = new Weixin();
        $consumerId = $consumer['id'];
        if ($recordCode == 'blood_sugar_record') {

            $bloodSugarModel = new BloodSugarModel();
            $blood = $bloodSugars = $bloodSugarModel->selectCommon('t_log_blood_sugar',
                [
                    ['record_date', '=', $recordDate],
                    ['is_delete', '=', 0],
                    ['consumer_id', '=', $consumerId],
                ], 'consumer_id consumerId, is_mark isMark, record_value recordValue, record_type recordType');
            $bloodList = [];
            if (!empty($blood)) {
                foreach ($blood as $i => $v) {
                    $bloodList[$v['recordType']] = $v['recordValue'];
                }
            }

            $bloodSugar = config('bloodsugar.message');
            foreach ($indicatorList as $item => $value) {
                if ($value['value'] == '') {
                    $weiXin->updateCommon('t_log_blood_sugar', ['consumer_id' => $consumerId, 'is_delete' => 0, 'record_date' => $recordDate, 'record_type' => $value['indicatorCode']], ['is_delete' => 1]);
                } else {
                    $mark = $this->bloodWarning($value['indicatorCode'], $value['value']);
                    if ($mark != null) {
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
                ['is_delete', '=', 0]
            ];
            $statistic = $weiXin->queryCommon('t_blood_sugar_statistic', $w, 'start_date startDate, end_date endDate, low_num lowNum, warning_num warningNum, high_num highNum, record_num recordNum');

            if (empty($statistic)) {
                $firstDate = $bloodSugarModel->firstBloodSugarInfo($consumerId);
                list($start, $end) = $this->addDay($firstDate['recordDate']);
                $statistic = [
                    'startDate' => $start,
                    'endDate' => $end,
                    'lowNum' => 0,
                    'warningNum' => 0,
                    'highNum' => 0,
                    'recordNum' => 0,
                    'consumerId' => $consumerId,
                ];

                $weiXin->insertCommon('t_blood_sugar_statistic', CommonUtil::camelCaseToLine($statistic));
            }

            $bloodLog = $bloodSugars = $bloodSugarModel->selectCommon('t_log_blood_sugar',
                [
                    ['record_date', '>=', $statistic['startDate']],
                    ['record_date', '<=', $statistic['endDate']],
                    ['is_delete', '=', 0],
                    ['consumer_id', '=', $consumerId],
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

                $this->checkResultAndSend($consumer, $statistic['lowNum'], $data['low_num'], 'low');
                $this->checkResultAndSend($consumer, $statistic['warningNum'], $data['warning_num'], 'warning');

                $weiXin->updateCommon('t_blood_sugar_statistic', ['consumer_id' => $consumerId, 'start_date' => $statistic['startDate'], 'end_date' => $statistic['endDate'], 'is_delete' => 0], $data);
            } else {
                $data = ['low_num' => 0, 'warning_num' => 0, 'high_num' => 0, 'record_num' => 0];
                $weiXin->updateCommon('t_blood_sugar_statistic', ['consumer_id' => $consumerId, 'start_date' => $statistic['startDate'], 'end_date' => $statistic['endDate'], 'is_delete' => 0], $data);
            }
        }

        return $message;
    }

    private function bloodMark($mark)
    {
        switch ($mark) {
            case 'low' : return 1;
            case 'warning' : return 2;
            case 'high' : return 3;
            default : return 0;
        }
    }

    /**
     * 方法描述 计算血糖周期
     *
     * @author   zhd
     * @date 2021-10-14 14:28:30
     * @name time
     * @param $firstDay
     * @return array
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

        $flag = false;
        switch ($type) {
            case 'low' :
                // 第二次以后每次出现低血糖均发送
                if ($origin < $value && $value > 2) {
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

        if ($flag !== false) {
            $template = $flag == 'low' ? Constant::BLOOD_SUGAR_LOW : Constant::BLOOD_SUGAR_WARNING;
            if ($template != '') {
                $array = [
                    'first' => $consumer['real_name'],
                    'keyword1' => $consumer['real_name'],
                    'keyword2' => date('Y-m-d H:i', time()),
                ];
                BaseUtil::sendInterventionInfo($array, $consumer['openid'], 1, $template, $consumer['id']);
            }
        }

    }

    public function checkBloodAndMeal($consumerId, $date, $distributionList, BloodSugarModel $bloodSugarModel)
    {

        $logBlood = $bloodSugarModel->selectCommon('t_log_blood_sugar', [
            ['consumer_id', '=', $consumerId],
            ['record_date', '=', $date],
            ['is_delete', '=', 0],
            ['is_mark', 'in', [1, 3]]
        ], 'record_result recordResult, record_type recordType');
        if (!empty($logBlood)) {
            $meal = $bloodSugarModel->getMealType($consumerId, $date);
            if (!empty($meal)) {
                $mealList = [];
                foreach ($meal as $item => $value) {
                    $mealList[$value['recordType']] = $value['recordType'];
                }

                $reportList = [];
                foreach ($logBlood as $item => $value) {
                    if (isset(Constant::BLOOD_MEAL_MAPPER[$value['recordType']])) {
                        $flag = true;
                        foreach (Constant::BLOOD_MEAL_MAPPER[$value['recordType']] as $i => $v) {
                            if (!isset($mealList[$v])) {
                                $flag = false;
                            }
                        }

                        if ($flag) {
                            $reportList[$value['recordResult']][$value['recordType']] = [];
                            foreach (Constant::BLOOD_MEAL_MAPPER[$value['recordType']] as $i => $v) {
                                array_push($reportList[$value['recordResult']][$value['recordType']], $v);
                            }
                        }
                    }
                }

                $this->composeContext($reportList);
            }
        }



    }

    private function composeContext($reportList)
    {

        if (!empty($reportList)) {
            $context = [];
            foreach ($reportList as $item => $value) {

            }
        }
    }

    private function reportDescribe($item, $value, &$context)
    {
        if (!empty($value)) {
            $reportDescribe = config('bloodsugar.report_describe');
            ksort($value);
            $context[$item]['reportDescribe'] = [];
            foreach ($value as $i => $v) {
                array_push($context[$item]['reportDescribe'], $reportDescribe[$item][$i]);
            }
        }
    }

    private function commonReason($item, $value, &$context)
    {

    }
}