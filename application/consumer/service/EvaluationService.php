<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:20
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\service;


use app\consumer\model\AnswerModel;
use app\consumer\model\ConsumerPregnancyWeightModel;

class EvaluationService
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
    public function initConsumerPregnancyWeight($consumerId, $weights)
    {
        if (empty($consumerId)) {
            return false;
        }

        if (empty($weights)) {
            return false;
        }

        $list = [];
        foreach ($weights as &$weight) {
            $list[] = [
                'consumer_id'        => $consumerId,
                'pregnancy_weight'   => 0,
                'gestation_age'      => $weight['week'],
                'weight_low_limit'   => $weight['lowestweight'],
                'weight_upper_limit' => $weight['highestweight'],
            ];
        }

        unset($weights);

        $model = new ConsumerPregnancyWeightModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;
    }


    /**
     * 插入答案
     *
     * @author   Dylan
     * @datetime 2019-08-03 18:05
     * @param  int  $consumerId
     * @param  array  $data
     * @return bool
     */
    public function answer($consumerId, $data)
    {
        if (empty($consumerId)) return false;

        if (empty($data)) return false;

        $list = [];
        foreach ($data as $item) {
            $list[] = [
                'consumer_id'   => $consumerId,
                'question_code' => $item['code'],
                'answer'        => $item['value'],
            ];
        }

        $model = new AnswerModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;

    }
}