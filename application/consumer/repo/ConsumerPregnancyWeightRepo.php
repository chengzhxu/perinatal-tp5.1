<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerPregnancyWeightRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-13 14:50
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo as base;

class ConsumerPregnancyWeightRepo extends base
{
    /**
     * 方法描述
     *
     * @author   Dylan
     * @datetime 2019-08-15 11:25
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $gestationAge
     * @param $weight
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     */
    public static function updateWeightChange(WxConsumerInfoModel $consumer, $gestationAge, $weight)
    {
        $consumerId = $consumer->id;

        if ($gestationAge == 1) {
            $weightChange = $weight - $consumer->pregnancy_weight;
        } else {
            $where = [];
            $where[] = ['gestation_age', '<', $gestationAge];
            $where[] = ['pregnancy_weight', '>','0.00'];
            $orderBy = ['gestation_age' => 'DESC'];
            $prevConsumerPregnancyWeight = ConsumerPregnancyWeightRepo::getConsumerPregnancyWeight($consumerId, $where, $orderBy);

            if (empty($prevConsumerPregnancyWeight)) {
                $weightChange = $weight - $consumer->pregnancy_weight;
            } else {
                $weightChange = $weight - $prevConsumerPregnancyWeight['pregnancy_weight'];
            }
        }

        $flagPrev = ConsumerPregnancyWeightRepo::updateData(['weight_change' => $weightChange], ['consumer_id' => $consumerId, 'gestation_age' => $gestationAge]);

        if ($gestationAge == 40) return $flagPrev;

        // 下个孕周
        $where = [];
        $where[] = ['gestation_age', '>', $gestationAge];
        $where[] = ['pregnancy_weight', '>','0.00'];
        $orderBy = ['gestation_age' => 'ASC'];
        $nextConsumerPregnancyWeight = ConsumerPregnancyWeightRepo::getConsumerPregnancyWeight($consumerId, $where, $orderBy);

        if (!empty($nextConsumerPregnancyWeight)) {
            $weightChange = $nextConsumerPregnancyWeight['pregnancy_weight'] - $weight;
            return ConsumerPregnancyWeightRepo::updateData(['weight_change' => $weightChange], ['consumer_id' => $consumerId, 'gestation_age' => $gestationAge + 1]);
        }

        return $flagPrev;
    }

}