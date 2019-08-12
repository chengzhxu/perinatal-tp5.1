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


use app\consumer\model\ConsumerWeightModel;

class ConsumerWeightRepo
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


        return array_column($weights, 'weight');
    }
}