<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxPushnoticebatchRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-20 22:41
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;


use app\common\model\WxConsumerInfoModel;
use app\common\model\WxPushnoticebatchModel;
use app\common\model\WxUserInfoModel;

class WxPushnoticebatchRepo
{

    /**
     * 添加孕妈记体重的推送数据
     *
     * @author   Dylan
     * @datetime 2019-08-20 22:47
     *
     * @param $consumerId
     * @param $pushTime
     * @param $weightLastTime
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function addConsumerWeightTemplate($consumerId, $pushTime, $weightLastTime)
    {
        $model = WxPushnoticebatchModel::where('target_id', $consumerId)
            ->where('user_type', WxUserInfoModel::USER_TYPE_CONSUMER)
            ->where('push_time', $pushTime)
            ->where('temp_id', 'weight_template')
            ->where('op_status', 0)
            ->where('is_delete', 0)
            ->find();

        if (!is_null($model))  {
            return false;
        }

        $model = new WxPushnoticebatchModel;
        $model->target_id = $consumerId;
        $model->user_type = WxUserInfoModel::USER_TYPE_CONSUMER;
        $model->temp_id = 'weight_template';
        $model->push_time = $pushTime;
        $model->weight_last_time = $weightLastTime;

        return $model->save();
    }

    /**
     * 获得今天所有推送的数据
     *
     * @author   Dylan
     * @datetime 2019-08-22 11:00
     *
     * @param $where
     * @param  array  $orderBy
     * @param  int  $limit
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getTodayWeightPushNoticeBatch($where, $orderBy = [], $limit = 0)
    {
        $where[] = ['push_time', '>=', date('Y-m-d')];
        $where[] = ['op_status', '=', 0];

        return self::getWeightPushNoticeBatchList($where, $orderBy, $limit);
    }

    /**
     * 获得所有推送的数据
     *
     * @author   Dylan
     * @datetime 2019-08-22 19:52
     *
     * @param $where
     * @param  array  $orderBy
     * @param  int  $limit
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getWeightPushNoticeBatchList($where, $orderBy = [], $limit = 0)
    {
        if (isset($where[0])) {
            $where[]  = ['temp_id', '=','weight_template'];
            $where[] = ['is_delete', '=', 0];
        } else {
            $where['temp_id']  = 'weight_template';
            $where['is_delete'] = 0;
        }

        $query = WxPushnoticebatchModel::where($where);

        if ($orderBy) {
            $query->order($orderBy);
        }

        if ($limit) {
            $query->limit($limit);
        }

        return $query->select();
    }

}