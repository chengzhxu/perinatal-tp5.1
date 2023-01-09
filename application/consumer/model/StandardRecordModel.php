<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/11/19 14:06
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;

use think\Db;

class StandardRecordModel
{

    public function getIllness($consumerId, $groupLabel, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_consumer_illness')
            ->alias('illness')
            ->join("t_sys_dict_item item", "illness.`illness_label` = item.`item_key` AND item.is_delete = 0 AND item.item_value1 = '$groupLabel'")
            ->where(
                [
                    'illness.consumer_id' => $consumerId,
                    'illness.delivery_id' => $birthId,
                    'illness.op_status'   => 0,
                    'illness.is_delete'   => 0,
                ]
            )
            ->field(' DISTINCT illness.illness_label illnessLabel')
            ->select();
    }

}