<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerEvaluationResultRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-19 16:08
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;


use app\common\model\ConsumerEvaluationResultModel;

class ConsumerEvaluationResultRepo
{


    /**
     * 获取最新的一条测评结果
     *
     * @author   Dylan
     * @datetime 2019-08-19 16:12
     *
     * @param $consumerId
     * @return array|\PDOStatement|string|\think\Model|ConsumerEvaluationResultModel
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function get($consumerId)
    {
        return ConsumerEvaluationResultModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('delivery_id', findConsumerLastDeliveryId($consumerId))
            ->order(['id' => 'DESC'])
            ->find();
    }

    /**
     * 新增结果
     *
     * @author   Dylan
     * @datetime 2019-08-19 16:12
     *
     * @param $consumerId
     * @param $txt
     * @param  array  $keyword
     * @return bool
     */
    public static function add($consumerId, $txt, $keyword = [])
    {
        $model = new ConsumerEvaluationResultModel;
        $model->consumer_id = $consumerId;
        $model->delivery_id = findConsumerLastDeliveryId($consumerId);
        $model->evaluation_txt = $txt;
        count($keyword) > 0 && $model->evaluation_keyword = $keyword;

        return $model->save();
    }
}