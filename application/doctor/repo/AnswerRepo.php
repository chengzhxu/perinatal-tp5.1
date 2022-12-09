<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AnswerRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:55
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\repo;

use app\common\model\AnswerModel;
use app\common\model\PregnancyScreeningResultModel;
use app\common\model\RiskScreeningAnswerModel;

class AnswerRepo
{

    /**
     * 获取消费者的答案
     *
     * @param $consumerId
     * @param array $field
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-14 15:11
     *
     */
    public static function getConsumerAnswers($consumerId, $field = [], $flag = 0, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if ($flag == 1) {
            $query = RiskScreeningAnswerModel::where('consumer_id', $consumerId);
        } else if ($flag == 2) {
            $query = PregnancyScreeningResultModel::where('consumer_id', $consumerId);
        } else {
            $query = AnswerModel::where('consumer_id', $consumerId);
        }

        if ($field) {
            $query->field($field);
        }

        $query->where('is_delete', 0);
        $query->where('delivery_id', $birthId);

        $answers = $query->select();

        if ($field) {
            $answers = $answers->toArray();
        }

        return $answers;
    }
}