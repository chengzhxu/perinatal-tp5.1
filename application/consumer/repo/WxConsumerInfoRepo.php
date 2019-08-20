<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxConsumerInfoRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 19:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\common\model\WxConsumerInfoModel;

class WxConsumerInfoRepo
{

    /**
     *  获取孕妇信息
     *
     * @author   Dylan
     * @datetime 2019-08-12 19:31
     *
     * @param int $consumerId
     * @return array|string|WxConsumerInfoModel
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getConsumerBy($consumerId)
    {
        $consumer = WxConsumerInfoModel::where('id', '=', $consumerId)
            ->where('is_delete', '=', 0)
            ->find();

        return $consumer;
    }

    /**
     * 方法描述
     *
     * @author   Dylan
     * @datetime 2019-08-20 22:19
     *
     * @param $where
     * @param  array  $orderBy
     * @param  int  $limit
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getConsumers($where, $orderBy = [], $limit = 0)
    {
        if (isset($where[0])) {
            $where[] = ['is_delete', '=', 0];
        } else {
            $where['is_delete'] = 0;
        }

        $query = WxConsumerInfoModel::where($where);

        if ($orderBy) {
            $query->order($orderBy);
        }

        if ($limit) {
            $query->limit($limit);
        }

        return $query->select();


    }
}