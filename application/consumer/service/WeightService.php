<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WeightService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 20:49
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\service;


use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerWeightRepo;
use app\consumer\repo\ConsumerPregnancyWeightRepo;

class WeightService
{

    /**
     * 计算孕周, 当孕妇自己修改体重的时候
     *
     * @author   Dylan
     * @datetime 2019-08-15 11:29
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $date
     * @param $weight
     * @return bool
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     */
    public function changePregnancyWeight(WxConsumerInfoModel $consumer, $date, $weight)
    {
        if ($date < $consumer->last_menstrual) return false;
        if ($date > dueDate($consumer->last_menstrual)) return false;

        $consumerId = $consumer->id;

        // 1.根据日期，计算是那一次孕周
        $startDate = date_create($consumer->last_menstrual);
        $endDate = date_create($date);
        $days = date_diff($endDate, $startDate)->days;
        // 末次生理期=孕1周的第一天

        // 计算孕周
        if ($days % 7 === 0) {
            $gestationAge = $days/7 + 1;
        } else {
            $gestationAge = intval(floor($days/7)) + 1;
        }

        $prevDays = ($gestationAge - 1) * 7;
        $nextDays = $gestationAge * 7;

        $startWeekDate = date("Y-m-d", strtotime("+".$prevDays." days", strtotime($consumer->last_menstrual)));
        $endWeekDate = date("Y-m-d", strtotime("+".$nextDays." days", strtotime($consumer->last_menstrual)));


        $where = [];
        $where[] = ['record_date', '>=', $startWeekDate];
        $where[] = ['record_date', '<', $endWeekDate];

        $orderBy = ['record_date' => 'DESC'];

        // 获得当前日期所在孕周所有的记录
        $consumerWeight = ConsumerWeightRepo::getConsumerWeight($consumerId, $where, $orderBy);

        if (empty($consumerWeight)) return false;

        $weight = $consumerWeight['weight'];

        // 更新当前孕周的体重
        $where = [];
        $where[] = ['consumer_id', '=', $consumerId];
        $where[] = ['gestation_age', '=', $gestationAge];
        $flag = ConsumerPregnancyWeightRepo::updateData(['pregnancy_weight' => $weight], $where);

        // 更新体重变化
        return $flag && ConsumerPregnancyWeightRepo::updateWeightChange($consumer, $gestationAge, $weight);
    }

}