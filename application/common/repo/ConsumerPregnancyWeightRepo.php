<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerPregnancyWeightRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 17:17
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;

use app\common\model\ConsumerPregnancyWeightModel;
use think\Db;

class ConsumerPregnancyWeightRepo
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
    public static function getConsumerPregnancyWeight($consumerId, $where = [], $orderBy = [])
    {
        $birthId = findConsumerLastDeliveryId($consumerId);
        $where[] = ['is_delete', '=', 0];
        $where[] = ['delivery_id', '=', $birthId];

        $query = ConsumerPregnancyWeightModel::where('consumer_id', $consumerId)
            ->where($where);

        if ( !empty($orderBy)) {
            $query->order($orderBy);
        }

        return $query->find();
    }

    /**
     * 更新孕妇体重数据
     *
     * @param $data
     * @param $where
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-08-16 16:23
     *
     */
    public static function updateData($data, $where)
    {
        if (isset($where[0])) {
            $where[] = ['is_delete', '=', 0];
        } else {
            $where['is_delete'] = 0;
        }

        return ConsumerPregnancyWeightModel::where($where)->update($data);
    }

    /**
     * 方法描述 : 体重曲线信息查询
     *
     * @param $consumerId : 妈妈id
     * @return array|false|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/1 17:23
     *
     */
    public static function weightCurve($consumerId, $birthId)
    {
        $res = Db::name("t_consumer_pregnancy_weight")
            ->field("
            gestation_age gestationAge,
            weight_low_limit AS lowLimit,
            weight_change AS weightChange,
            weight_upper_limit AS upperLimit,
            weight_midline_limit AS midlineLimit,
            pregnancy_weight pregnancyWeight"
            )
            ->whereRaw("is_delete = 0")
            ->where("consumer_id", $consumerId)
            ->where("delivery_id", $birthId)
            ->order("create_time", 'desc')
            ->order("gestation_age", 'asc')
            ->limit(42)
            ->select();

        return $res;
    }

    /**
     * 方法描述 : 最后体重曲线数据 计算返回列表信息
     *
     * @param $consumerId : 妈妈id
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/3 11:21
     */
    public static function lastCurveWeight($consumerId, $birthId)
    {
        $res = Db::name("t_wx_consumer_info")
            ->field("	round(w.weight_change, 2) weightChange,w.gestation_age gestationAge,w.id wid, w.weight_low_limit AS lowLimit, w.weight_upper_limit AS upperLimit, weight_midline_limit AS midlineLimit")
            ->alias("t")
            ->join("t_consumer_pregnancy_weight w", "t.id = w.consumer_id ")
            ->where("w.weight_change IS NOT NULL AND w.is_delete = 0 ")
            ->where("w.consumer_id", $consumerId)
            ->where("w.delivery_id", $birthId)
            ->order("w.gestation_age", "desc")
            ->limit(1)
            ->find();

        //去除小数末尾的0
        if ($res) {
            $res['lowLimit']     = floatval($res['lowLimit']);
            $res['upperLimit']   = floatval($res['upperLimit']);
            $res['midlineLimit'] = floatval($res['midlineLimit']);
        }

        return $res;
    }

    /**
     * 删除体重曲线
     *
     * @param $consumerId
     * @return int
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2020/4/7 14:54
     *
     */
    public static function delCurveWeight($consumerId)
    {
        $birthId = findConsumerLastDeliveryId($consumerId);
        $where   = [
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId
        ];

        return Db::name('t_consumer_pregnancy_weight')->where($where)->delete();
    }

}