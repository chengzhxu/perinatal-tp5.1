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
use app\utils\DateUtil;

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
     */
    public function resetWeight(WxConsumerInfoModel $consumer)
    {
        $consumerId = $consumer->id;

        // 1.先重新计算每次孕周的体重
        // 1.1获得每天记录的体重
        $consumerWeights = ConsumerWeightRepo::getConsumerWeights($consumerId);

        $lastMenstrual = $consumer->last_menstrual;
        $startDate = date_create($lastMenstrual);


        $weekWeights = [];
        foreach ($consumerWeights as $consumerWeight) {
//            DateUtil::strDateDiff()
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

        foreach ($weekWeights as $weekWeight) {
//            ConsumerPregnancyWeightRepo::
        }




        // 正常情况下，普通用户
//        $weights = ConsumerPregnancyWeightRepo::weightCurve($consumerId);

//
//        foreach ($weights as $weight) {
//
//        }

    }

    /**
     * 计算孕周, 只有孕妇自己修改孕妇的体重
     *
     * @author   Dylan
     * @datetime 2019-08-15 11:29
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $date
     * @param $weight
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     */
    public function changePregnancyWeight(WxConsumerInfoModel $consumer, $date, $weight)
    {
        // 1.根据日期，计算是那一次孕周
        $startDate = date_create($consumer->last_menstrual);
        $endDate = date_create($date);
        $days = date_diff($endDate, $startDate)->days;
        // 末次生理期=孕1周的第一天

        // 计算孕周
        if ($days % 7 === 0) {
            $gestationAge = $days/7 + 1;
        } else {
            $gestationAge = floor($days/7) + 1;
        }

        // 更新孕当前孕周的体重
        ConsumerPregnancyWeightRepo::updateWeekWeight($consumer, $gestationAge, $weight);

        // 更新体重变化
        ConsumerPregnancyWeightRepo::updateWeightChange($consumer, $gestationAge, $weight);
    }

}