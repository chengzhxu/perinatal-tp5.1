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

use app\common\model\ConsumerWeightModel;
use app\common\model\DoctorOperateWeightLogModel;
use app\common\repo\ConsumerWeightRepo as base;
use app\common\service\WeightService;
use app\doctor\model\ConsumerPregnancyWeightModel;

class ConsumerWeightRepo extends base
{

    /**
     * 方法描述
     *
     * @param $consumerId
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-12 20:31
     *
     */
    public static function get7DayWeight($consumerId)
    {
        $birthId = findConsumerLastDeliveryId($consumerId);
        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete', '=', 0)
            ->where('delivery_id', '=', $birthId)
            ->order('record_date', 'DESC')
            ->limit(7)
            ->select()
            ->toArray();

        //return array_column($weights, 'weight');
        return $weights;
    }

    /**
     *  获得月份的体重
     *
     * @param $consumerId
     * @param null $yearMonth
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-13 14:34
     *
     */
    public static function getMonthWeight($consumerId, $yearMonth = NULL, $birthId = 0)
    {
        if (empty($yearMonth)) { // 默认当月
            $startDate = date('Y-m-01');
        } else {
            $startDate = date('Y-m-01', strtotime($yearMonth));
        }

        $endDate = date('Y-m-01', strtotime($startDate . ' +1 month'));
        if ( !$birthId) $birthId = findConsumerLastDeliveryId($consumerId);

        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->field(['record_date' => 'date', 'weight'])
            ->where('is_delete', '=', 0)
            ->where('record_date', '>=', $startDate)
            ->where('record_date', '<', $endDate)
            ->where('delivery_id', '=', $birthId)
            ->whereNotNull('weight')
            ->order('record_date', 'ASC')
            ->select()
            ->toArray();

        return $weights;

    }

    public static function selectConsumerPregnancyWeight($consumerId)
    {
        $birthId = findConsumerLastDeliveryId($consumerId);

        return ConsumerPregnancyWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete = 0')
            ->where('delivery_id', '=', $birthId)
            ->where('weight_change IS NOT NULL')
            ->where('gestation_age >= 13')
            ->order('gestation_age DESC')
            ->field(['gestation_age' => 'gestationAge', 'weight_change' => 'weightChange'])
            ->select()
            ->toArray();
    }


    /**
     * 更新孕妈指定体重记录
     * @param array $params
     *
     * @return array
     * @author kevin
     * @date 2022-03-24
     *
     */
    public function updateWeightByDate(array $params)
    {
        try {
            if (empty($params['date'])) return ['code' => 5100, 'msg' => '记录日期不能为空'];
            if (empty($params['consumerId'])) return ['code' => 5101, 'msg' => '用户ID不能为空'];
            if (empty($params['doctorId'])) return ['code' => 5102, 'msg' => '医生ID不能为空'];
            if (empty($params['weight'])) return ['code' => 5102, 'msg' => '体重不能为空'];

            $consumer = WxConsumerInfoRepo::getConsumerBy($params['consumerId']);
            if ( !$consumer) return ['code' => 5103, 'msg' => '用户获取失败'];

            $birthId        = findConsumerLastDeliveryId($params['consumerId']);
            $consumerWeight = ConsumerWeightModel::where('record_date', $params['date'])
                ->where('consumer_id', $params['consumerId'])
                ->where('delivery_id', $birthId)
                ->where('is_delete', 0)
                ->find();

            if ( !$consumerWeight) return ['code' => 5103, 'msg' => '记录获取失败'];

            // 更新体重
            $oldWeight              = $consumerWeight->weight;
            $consumerWeight->weight = $params['weight'];
            $consumerWeight->save();

            (new WeightService)->day($consumer, $consumerWeight->record_date, $params['weight']);

            //记录log
            $log = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'doctor_id'   => $params['doctorId'],
                'record_id'   => $consumerWeight->id,
                'weight'      => $params['weight'],
                'old_weight'  => $oldWeight,
                'create_time' => date('Y-m-d H:i:s')
            ];
            (new DoctorOperateWeightLogModel())->save($log);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }
}