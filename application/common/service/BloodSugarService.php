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
use app\consumer\controller\v1\BloodSugarController;
use app\consumer\model\BloodSugarModel;
use app\utils\Constant;

class BloodSugarService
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
        $gestationalWeek = gestationalWeek($lastMenstrual, strtotime($value['recordDate']));
        $weekArray = explode(Constant::WEEK_DAY,$gestationalWeek);
        $week = $weekArray[0];

        $baseKcal = $week < 13 ? 1500 : 1800;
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
}