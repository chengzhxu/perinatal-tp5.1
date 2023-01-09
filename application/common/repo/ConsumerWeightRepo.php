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
     * @param $consumerId
     * @param array $where
     * @param array $orderBy
     * @return \think\db\Query
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-15 17:10
     *
     */
    public static function getConsumerWeight($consumerId, $where = [], $orderBy = [], $birthId = '')
    {
        if( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if (isset($where[0])) {
            $where[] = ['is_delete', '=', 0];
            $where[] = ['delivery_id', '=', $birthId];
        } else {
            $where['is_delete'] = 0;
            $where['delivery_id'] = $birthId;
        }

        $query = ConsumerWeightModel::where('consumer_id', $consumerId)
            ->field(['record_date', 'weight'])
            ->where($where);

        if ( !empty($orderBy)) {
            $query->order($orderBy);
        }

        return $query->find();
    }

    /**
     * 所得孕妇孕周所有的数据
     *
     * @param $consumerId
     * @param array $where
     * @param array $orderBy
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-15 17:10
     *
     */
    public static function getConsumerWeights($consumerId, $where = [], $orderBy = [], $birthId = '')
    {
        $where[] = ['is_delete', '=', 0];

        if( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $query = ConsumerWeightModel::where('consumer_id', $consumerId)
            ->where('delivery_id', '=', $birthId)
            ->field(['record_date', 'weight'])
            ->where($where);

        if ( !empty($orderBy)) {
            $query->order($orderBy);
        }

        return $query->select()->toArray();
    }

}