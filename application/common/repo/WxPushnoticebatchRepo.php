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
     * @param $date
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function addConsumerWeightTemplate($consumerId, $date)
    {
        $model = WxPushnoticebatchModel::where('target_id', $consumerId)
            ->where('user_type', WxUserInfoModel::USER_TYPE_CONSUMER)
            ->where('push_time', $date)
            ->where('temp_id', 'weight_template')
            ->where('is_delete', 0)
            ->find();

        if (!is_null($model))  {
            return false;
        }

        $model = new WxPushnoticebatchModel;
        $model->target_id = $consumerId;
        $model->user_type = WxUserInfoModel::USER_TYPE_CONSUMER;
        $model->temp_id = 'weight_template';
        $model->push_time = $date;

        return $model->save();
    }
}