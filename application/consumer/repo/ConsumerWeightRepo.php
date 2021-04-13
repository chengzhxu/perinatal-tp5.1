<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerWeightRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 20:29
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\common\model\ConsumerWeightModel;
use app\common\repo\ConsumerWeightRepo as base;
use app\doctor\model\ConsumerPregnancyWeightModel;

class ConsumerWeightRepo extends base
{

    /**
     * 方法描述
     *
     * @author   Dylan
     * @datetime 2019-08-12 20:31
     *
     * @param $consumerId
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function get7DayWeight($consumerId)
    {
        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete', '=', 0)
            ->order('record_date', 'DESC')
            ->limit(7)
            ->select()
            ->toArray();


        //return array_column($weights, 'weight');
        return $weights;
    }

    /**
     *  获得月份的体重
     *
     * @author   Dylan
     * @datetime 2019-08-13 14:34
     *
     * @param $consumerId
     * @param  null  $yearMonth
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getMonthWeight($consumerId, $yearMonth = null)
    {
        if (empty($yearMonth)) { // 默认当月
            $startDate = date('Y-m-01');
        } else {
            $startDate = date('Y-m-01', strtotime($yearMonth));
        }

        $endDate = date('Y-m-01', strtotime($startDate . ' +1 month'));

        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->field(['record_date' => 'date', 'weight'])
            ->where('is_delete', '=', 0)
            ->where('record_date', '>=', $startDate)
            ->where('record_date', '<', $endDate)
            ->whereNotNull('weight')
            ->order('record_date', 'ASC')
            ->select()
            ->toArray();

        return $weights;

    }

    public static function selectConsumerPregnancyWeight($consumerId)
    {
        return ConsumerPregnancyWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete = 0')
            ->where('weight_change IS NOT NULL')
            ->where('gestation_age >= 13')
            ->order('gestation_age DESC')
            ->field(['gestation_age' => 'gestationAge', 'weight_change' => 'weightChange'])
            ->select()
            ->toArray();
    }
}