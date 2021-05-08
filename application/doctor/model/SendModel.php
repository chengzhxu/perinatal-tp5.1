<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/11 16:56
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;

use think\Db;

/**
 * Class SendModel
 * 描述：发送为微信消息
 *
 * @package app\doctor\model
 */
class SendModel
{

    public function selectSendConsumerList($pushTime)
    {
        $date = [
            'pushBatch.is_delete'        => 0,
            'userInfo.is_delete'         => 0,
            'pushBatch.user_type'        => 1,
            'pushBatch.push_time'        => $pushTime,
            'pushBatch.op_status'        => 0,
            'userInfo.subscribe_status'  => 1,
        ];

        return Db::name('t_wx_pushnoticebatch')
            ->alias('pushBatch')
            ->join(
                't_wx_consumer_info consumerInfo',
                'consumerInfo.id = pushBatch.target_id and pushBatch.op_status= 0 and pushBatch.is_delete = 0'
            )
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->join(
                't_sys_dict_item item',
                'item.item_key = pushBatch.temp_id and item.is_delete = 0 and item.op_status = 0'
            )
            ->join(
                't_consumer_visit visit',
                'visit.id = pushBatch.visit_id and visit.is_delete = 0 and visit.op_status = 0',
                'left'
            )
            ->join(
                't_auto_push autoPush',
                'autoPush.id = pushBatch.visit_id and autoPush.is_delete = 0 and autoPush.is_open = 0',
                'left'
            )
            ->join(
                't_wx_doctor_info doctorInfo',
                'doctorInfo.id = visit.create_by and doctorInfo.is_delete = 0',
                'left'
            )
            ->where($date)
            ->order('visit.appointment_date desc')
            ->field(
                'consumerInfo.id consumerId,
                           userInfo.openid, 
                           pushBatch.temp_id tempId, 
                           item.item_value templateMsg,
                           item.item_value1 templateId,
                           doctorInfo.real_name doctorRealName,
                           visit.appointment_date appointmentDate,
                           consumerInfo.real_name consumerRealName,
                           pushBatch.weight_last_time weightLastTime,
                           visit.remark remark,
                           autoPush.push_text pushText,
                           autoPush.week_num weekNum,
                           autoPush.day_num dayNum'
            )
            ->select();
    }

    public function getCustomMessageList($relOutpatientId)
    {
        return Db::table('t_push_custom_message')
            ->alias('message')
            ->join('t_sys_dict_item item', 'item.item_key = message.push_event')
            ->join('t_sys_dict_new dict', 'dict.id = item.dict_id')
            ->where(
                [
                    'message.is_delete' => 0,
                    'item.is_delete' => 0,
                    'item.op_status' => 0,
                    'dict.is_delete' => 0,
                    'dict.op_status' => 0,
                    'dict.code' => 'custom_message',
                    'message.rel_outpatient_id' => $relOutpatientId
                ]
            )
            ->field('message.id messageId, message.push_message pushMessage, item.item_key pushEvent')
            ->select();
    }
}