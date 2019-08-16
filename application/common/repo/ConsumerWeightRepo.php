<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerWeightRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-15 17:04
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;


use app\common\model\ConsumerWeightModel;

class ConsumerWeightRepo
{

    /**
     * 所得孕妇孕周所有的数据
     *
     * @author   Dylan
     * @datetime 2019-08-15 17:10
     *
     * @param $consumerId
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getConsumerWeights($consumerId)
    {
        $consumerWeights = ConsumerWeightModel::where('consumer_id', $consumerId)
            ->field(['record_date', 'weight'])
            ->where('is_delete', 0)
            ->order('record_date', 'ASC')
            ->select()
            ->toArray();

        return $consumerWeights;
    }

}