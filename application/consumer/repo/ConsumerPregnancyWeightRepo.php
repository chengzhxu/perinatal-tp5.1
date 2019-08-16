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


use app\common\model\ConsumerPregnancyWeightModel;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo as base;

class ConsumerPregnancyWeightRepo extends base
{

    /**
     * 更新1个孕周的体重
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
    public static function updateWeekWeight(WxConsumerInfoModel $consumer, $gestationAge, $weight)
    {
        $consumerId = $consumer->id;
        $data = [
            'pregnancy_weight' => $weight
        ];

        $where = [
            'consumer_id' => $consumerId,
            'gestation_age' => $gestationAge,
        ];

        return ConsumerPregnancyWeightModel::where($where)->update($data);
    }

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
    public static function updateConsumerWeightChange(WxConsumerInfoModel $consumer, $gestationAge, $weight)
    {
        $consumerId = $consumer->id;

        if ($gestationAge === 1) {
            // 第一个孕周
            $weightChange = $weight - $consumer->pregnancy_weight;
            $where = [
                'consumer_id' => $consumer->id,
                'gestation_age' => $gestationAge,
            ];

            return ConsumerPregnancyWeightModel::where($where)->update(['weight_change' => $weightChange]);
        }

        if ($gestationAge === 40) {
            // 最后一个孕周
            $prevPregnancyWeight = ConsumerPregnancyWeightModel::where('consumer_id', $consumerId)
                ->where('is_delete', 0)
                ->where('gestation_age', $gestationAge - 1)
                ->value('pregnancy_weight');

            $weightChange = $weight - $prevPregnancyWeight;

            $where = [
                'consumer_id' => $consumer->id,
                'gestation_age' => $gestationAge,
            ];

            return ConsumerPregnancyWeightModel::where($where)->update(['weight_change' => $weightChange]);
        }


        // 上个孕周
        $prevPregnancyWeight = ConsumerPregnancyWeightModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('gestation_age', $gestationAge - 1)
            ->value('pregnancy_weight');

        $where = [
            'consumer_id' => $consumer->id,
            'gestation_age' => $gestationAge,
        ];
        $weightChange = $weight - $prevPregnancyWeight;
        $flagPrev = ConsumerPregnancyWeightModel::where($where)->update(['weight_change' => $weightChange]);

        // 下个孕周
        $nextPregnancyWeight = ConsumerPregnancyWeightModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('gestation_age', $gestationAge + 1)
            ->value('pregnancy_weight');

        $where = [
            'consumer_id' => $consumer->id,
            'gestation_age' => $gestationAge + 1,
        ];
        $weightChange = $nextPregnancyWeight - $weight;

        $flagNext = ConsumerPregnancyWeightModel::where($where)->update(['weight_change' => $weightChange]);

        if (empty($flagPrev) && empty($flagNext)) {
            return 0;
        }

        return 1;
    }

}