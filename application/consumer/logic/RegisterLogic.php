<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    RegisterLogic.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 19:08
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\logic;


use app\consumer\model\TConsumerPregnancyWeightModel;

class RegisterLogic
{

    /**
     * 初始化孕期体重表
     *
     * @author   Dylan
     * @datetime 2019-07-31 20:33
     *
     * @param $consumerId
     * @param $weights
     * @return bool
     */
    public function initConsumerPregnancyWeight($consumerId, array $weights)
    {
        if (empty($consumerId)) {
            return false;
        }

        if (empty($weights)) {
            return false;
        }

        $list = [];
        foreach($weights as &$weight) {
            $list[] = [
                'consumer_id' => $consumerId,
                'pregnancy_weight' => 0,
                'gestation_age' => $weight['week'],
                'weight_low_limit' => $weight['lowestweight'],
                'weight_upper_limit' => $weight['highestweight'],
            ];
        }

        unset($weights);

        $model = new TConsumerPregnancyWeightModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;
    }
}