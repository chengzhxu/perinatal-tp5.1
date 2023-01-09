<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/13 11:01
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;

class DoctorOperationService
{

    /**
     * 方法描述
     *
     * @author   zhd
     * @date ${DATE} ${TIME}
     * @param * @param $consumer
     * @name time
     * @param $consumer
     * @param $doctorId
     * @param $instructType
     * @param $remake
     * @param $relOutpatientId
     * @param $type
     */
    public static function doctorOperation($consumer, $doctorId, $instructType, $remake, $relOutpatientId, $type, $targetId = null)
    {

        $weiXin = new Weixin();
        $birthId = findConsumerLastDeliveryId($consumer['consumerId']);

        $insert = [
            'consumer_id' => $consumer['consumerId'],
            'delivery_id' => $birthId,
            'pregnancy_state' => $consumer['pregnancyState'],
            'doctor_id' => $doctorId,
            'instruct_type' => $instructType,
            'instruct_date' => date('Y-m-d', time()),
            'remark' => $remake,
            'consumer_state' => consumerState($consumer['pregnancyState'], $consumer['lastMenstrual']),
            'rel_outpatient_id' => $relOutpatientId,
            'type' => $type
        ];
        if ($targetId != null) {
            $insert['target_id'] = $targetId;
        }

        $weiXin->insertCommon('t_doctor_operation_record', $insert);
    }

    public static function deleteDoctorOperation($consumerId, $targetId, $instructType)
    {

        $weiXin = new Weixin();
        $birthId = findConsumerLastDeliveryId($consumerId);
        $weiXin->updateCommon('t_doctor_operation_record',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'instruct_type' => $instructType, 'target_id' => $targetId, 'is_delete' => 0],
            ['is_delete' => 1]);
    }
}