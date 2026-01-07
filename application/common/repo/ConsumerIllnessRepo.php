<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerIllnessRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-17 16:56
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;

use app\common\model\ConsumerIllnessModel;

class ConsumerIllnessRepo
{

    /**
     * 获得孕妇端的疾病标签
     *
     * @param $consumerId
     * @return array
     * @author   Dylan
     * @datetime 2019-08-17 18:42
     *
     */
    public static function getIllnessLabel($consumerId, $birthId = '')
    {
        if(!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return ConsumerIllnessModel::where('consumer_id', $consumerId)
            ->where('op_status', 0)
            ->where('is_delete', 0)
            ->where('delivery_id', $birthId)
            ->column('illness_label');
    }


    /**
     * 先清除用户的所有疾病标签
     *
     * @param $consumerId
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-08-17 17:05
     *
     */
    public static function deleteIllness($consumerId)
    {
        $birthId = findConsumerLastDeliveryId($consumerId);
        return ConsumerIllnessModel::where('consumer_id', $consumerId)
            ->where('delivery_id', $birthId)
            ->where('is_delete', 0)
            ->update(['op_status' => 1]);
    }

    /**
     * 添加新的疾病标签
     *
     * @param $consumerId
     * @param $illnesses
     * @return bool|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-17 17:05
     *
     */
    public static function addIllness($consumerId, $illnesses)
    {
        $model = new ConsumerIllnessModel;

        try {
            return $model->saveAll($illnesses);
        } catch (\Exception $e) {
            return FALSE;
        }
    }


}