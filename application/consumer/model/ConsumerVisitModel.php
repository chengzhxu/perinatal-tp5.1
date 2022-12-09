<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/7 18:04
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;


use think\Db;

class ConsumerVisitModel
{

    /**
     * 方法描述 随访列表
     *
     * @author   zhd
     * @date 2021-01-07 18:05:30
     * @param $flag
     * @param string $pageSize
     * @param string $page
     * @param $orderColumn
     * @param $outpatientId
     * @param array $map
     * @name time
     * @param $consumerId
     * @param $flag
     * @param string $pageSize
     * @param string $page
     * @param $orderColumn
     * @return \think\Paginator
     */
    public function getVisitList($consumerId, $flag, $pageSize = '', $page = '', $order, $birthId = '')
    {
        if( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $where = $flag == 1 ? "date_format(appointment_date, '%Y-%m-%d') >= :date1 and is_sign = 0"
            : "date_format(appointment_date, '%Y-%m-%d') < :date1 or is_sign = 1";

        $date = date('Y-m-d', time());

        $data = Db::table("t_consumer_visit")
            ->field("id, remark, date_format(appointment_date , '%Y-%m-%d') appointmentDate,create_by docId, case when is_sign is null then 0 else case is_sign when 0 then 1 when 1 then 2 end end as isSign, visit_type visitType, rel_outpatient_id createBy")
            ->where("consumer_id", $consumerId)
            ->where("delivery_id", $birthId)
            ->whereRaw($where, ['date1' => $date])
            ->whereRaw('op_status = 0 and  is_delete = 0')
            ->order('appointment_date', $order)
            ->paginate($pageSize, false, ['page' => $page]);

        return $data;
    }

}