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
            'pushBatch.is_delete'   => 0,
            'userInfo.is_delete'    => 0,
            'pushBatch.user_type'   => 1,
            'pushBatch.push_time'   => $pushTime
        ];

        return Db::name('t_wx_pushnoticebatch')
            ->alias('pushBatch')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = pushBatch.target_id')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->join('t_sys_dict_item item', 'item.item_key = pushBatch.temp_id')
            ->where($date)
            ->field('userInfo.openid, 
                           pushBatch.temp_id tempId, 
                           item.item_value templateMsg,
                           item.item_value_1 templateId,
                           consumerInfo.real_name realName')
            ->select();


    }

}