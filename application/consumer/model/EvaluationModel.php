<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/24 17:08
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\model;
;

use think\Db;
use think\Model;

/**
 * Class EvaluationModel
 *
 * @datetime    2019/7/24 17:08
 * @description : 消费者测评Model
 * @package     app\v1\model
 */
class EvaluationModel extends Model
{

    protected $name = 't_consumer_evaluation';

    public function queryRejectedReason($userInfo, $type)
    {
        $birthId = findConsumerLastDeliveryId($userInfo['id']);
        $reject  = Db::name('t_log_evaluation_reject')
            ->alias('reject')
            ->join('t_sys_dict_item item', 'reject.reason_type = item.item_key')
            ->where(
                [
                    'reject.consumer_id' => $userInfo['id'],
                    'reject.delivery_id' => $birthId,
                    'reject.op_status'   => 0,
                    'reject.is_delete'   => 0,
                    'item.is_delete'     => 0,
                    'item.op_status'     => 0,
                    'reject.type'        => $type
                ]
            )
            ->limit(1)
            ->order('reject.id desc')
            ->field("case when reject.reason is null then item.item_value else reject.reason end as rejectReason")
            ->find();

        return $reject;
    }

    public function getVisitList($consumerId, $isOne = FALSE, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $db = Db::table('t_consumer_visit visit')
            ->join('t_hospital_outpatient hospitalOutpatient', 'visit.rel_outpatient_id = hospitalOutpatient.id')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id')
            ->where(
                [
                    ['visit.consumer_id', '=', $consumerId],
                    ['visit.delivery_id', '=', $birthId],
                    ['visit.is_delete', '=', 0],
                    ['visit.op_status', '=', 0],
                    ['visit.appointment_date', '>=', date('Y-m-d')],
                    ['hospitalOutpatient.op_status', '=', 0],
                    ['hospitalOutpatient.is_delete', '=', 0],
                    ['hospital.is_delete', '=', 0],
                    ['hospital.op_status', '=', 0]
                ]
            )
            ->order('visit.appointment_date ASC')
            ->field('hospital.id hospitalId,
  hospital.name hospitalName,
  visit.appointment_date appointmentDate,
  visit.remark ');

        if ($isOne) return $db->find();

        return $db->select();
    }
}