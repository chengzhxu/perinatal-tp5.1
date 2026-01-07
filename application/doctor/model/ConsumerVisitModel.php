<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 16:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;

use app\utils\Constant;
use think\Db;
use think\Model;

/**
 * Class ConsumerVisitModel
 *
 * @datetime    2019/8/9 18:56
 * @description :
 * @package     app\doctor\model
 * @property   int $id
 * @property   int $consumer_id
 * @property   string $appointment_date
 * @property   string $remark
 * @property   string $operate_remark
 * @property   int $is_delete
 * @property   int $op_status
 * @property  int $outpatient_id
 */
class ConsumerVisitModel extends Model
{

    //绑定表
    protected $table = 't_consumer_visit';
    //绑定主键
    protected $pk = 'id';


    /**
     * 方法描述
     *
     * @param $consumerId : 患者id
     * @param $date         预约日期
     * @param $outpatientId 门诊id
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/29 17:39
     *
     */
    public function getVisitCalendar($consumerId, $date, $outpatientId)
    {
        //        $where["create_by"] = $consumerId;
        //        $where["outpatient_id"] = $outpatientId;
        $data = Db::name("t_consumer_visit")
            ->field(
                "YEAR(appointment_date) year, month(appointment_date) month, day(appointment_date) day, count(1) count"
            )
            ->whereRaw("is_delete = 0 and op_status = 0")
            ->whereRaw("date_format(appointment_date, '%Y-%m') = :date1", ['date1' => $date])
            ->where([
                "rel_outpatient_id" => $outpatientId,
                "op_status"         => 0,
                "is_delete"         => 0
            ])
            ->group("appointment_date")
            ->order('appointment_date desc')
            ->select();

        return $data;
    }

    /**
     * 方法描述 : 随访列表
     *
     * @param $consumerId
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/29 19:32
     *
     */
    public function getVisitHistory($consumerId, $flag, $pageSize = '', $page = '', $orderColumn, $outpatientId, $map = [])
    {
        $where = $flag == 1 ? "date_format(appointment_date, '%Y-%m-%d') >= :date1 and is_sign = 0"
            : "date_format(appointment_date, '%Y-%m-%d') < :date1 or is_sign = 1";
        $date  = date('Y-m-d', time());
        $data  = Db::table("t_consumer_visit")
            ->field("id, remark, date_format(appointment_date , '%Y-%m-%d') appointmentDate,create_by docId, case when is_sign is null then 0 else case is_sign when 0 then 1 when 1 then 2 end end as isSign, visit_type visitType, rel_outpatient_id createBy")
            ->where("consumer_id", $consumerId)
            ->where("rel_outpatient_id", $outpatientId)
            ->where($map)
            ->whereRaw($where, ['date1' => $date])
            ->whereRaw('op_status = 0 and  is_delete = 0')
            ->order('appointment_date', $orderColumn)
            // ->buildSql();
            ->paginate($pageSize, FALSE, ['page' => $page]);

        //echo $data; die;
        return $data;
    }

    public function getConsumerVisitList($consumerId, $pageSize = '', $page = '', $orderColumn, $outpatientId, $map = [])
    {
        $field = "id, remark, date_format(appointment_date, '%Y-%m-%d') appointmentDate,create_by docId, 
                case when is_sign is null then 0 else case is_sign when 0 then 1 when 1 then 2 end end as isSign, 
                visit_type visitType, date_format(create_time, '%Y-%m-%d %H:%i') createTime";

        return Db::table("t_consumer_visit")
            ->field($field)
            ->where("consumer_id", $consumerId)
            ->where("rel_outpatient_id", $outpatientId)
            ->where($map)
            ->whereRaw('op_status = 0 and  is_delete = 0')
            ->order('appointment_date', $orderColumn)
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function getVisit($map)
    {
        return Db::table('t_consumer_visit')
            ->where($map)
            ->limit(1)
            ->find();
    }

    /**
     * 方法描述 ：随访管理 按天统计信息
     *
     * @param $outpatientId : 门诊id
     * @param $date : 月份信息
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/10/20 10:39
     *
     */
    public function getVisitCalendarByOutpatientId($outpatientId, $date)
    {
        $where["rel_outpatient_id"] = $outpatientId;
        $data                       = Db::name("t_consumer_visit")
            ->alias('visit')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = visit.consumer_id')
            ->field(
                "YEAR(visit.appointment_date) year, month(visit.appointment_date) month, day(visit.appointment_date) day, count(1) count"
            )
            ->whereRaw("date_format(visit.appointment_date, '%Y-%m') = :date1", ['date1' => $date])
            ->where([
                "visit.op_status"        => 0,
                "visit.is_delete"        => 0,
                "consumerInfo.is_delete" => 0
            ])
            ->where($where)
            ->group("visit.appointment_date")
            ->order('visit.appointment_date desc')
            ->select();

        return $data;
    }

    /**
     * 方法描述 : 随访管理 按天查询随访信息
     *
     * @param $outpatientId : 门诊id
     * @param $date : 日期
     * @param $page : 页数
     * @param $pageSize : 每页多少条信息
     * @return \think\Paginator
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/10/20 10:46
     */
    public function getConsumerVisitByDate($outpatientId, $date, $where, $page, $pageSize)
    {
        $data = Db::table("t_consumer_visit")
            ->alias('t')
            ->join('t_wx_consumer_info wxConsumer', 't.consumer_id = wxConsumer.id', 'inner')
            ->join('t_sys_dict_item item', 'item.item_key = wxConsumer.group_label AND item.is_delete = 0 AND item.op_status = 0', 'left')
            ->join('t_sys_dict_new dict', 'dict.id = item.dict_id AND dict.op_status = 0 AND dict.is_delete = 0 AND dict.code = "user_group" ', 'left')
            ->field(
                "t.remark, date_format(t.appointment_date , '%Y-%m-%d') appointmentDate,
                 REPLACE(wxConsumer.mobile,SUBSTR(wxConsumer.mobile,4,4),'****') mobile,
                 date_format(t.create_time , '%Y-%m-%d %H:%i') createTime,
                (year(now()) - year(wxConsumer.birth_date) + 1) age,
                wxConsumer.real_name consumerName,wxConsumer.id consumerId, t.delivery_id deliveryId, 
                wxConsumer.last_menstrual as gestationalWeek,
                item.item_value groupLabel,
                date_format(wxConsumer.reg_time, '%Y-%m-%d') regTime,
                wxConsumer.birth_date birthDate,
                wxConsumer.registration_number registrationNumber,
                case when t.is_sign is null then 0 else case t.is_sign when 0 then 1 when 1 then 2 end end as isSign,
                visit_type visitType,
                wxConsumer.pregnancy_state pregnancyState
                "
            )
            ->where(
                [
                    't.rel_outpatient_id'  => $outpatientId,
                    't.appointment_date'   => $date,
                    'wxConsumer.is_delete' => 0,
                ]
            )
            ->whereRaw($where)
            ->whereRaw('t.op_status = 0 and  t.is_delete = 0')
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $data;
    }

    public function getConsumerVisitByDateInterval($outpatientId, $map, $where, $page, $pageSize)
    {
        $data = Db::table("t_consumer_visit")
            ->alias('t')
            ->join('t_wx_consumer_info wxConsumer', 't.consumer_id = wxConsumer.id', 'inner')
            ->join('t_wx_doctor_info doctor', 'doctor.id = t.create_by', 'left')
            ->join('t_sys_dict_item item', 'item.item_key = wxConsumer.group_label AND item.is_delete = 0 AND item.op_status = 0', 'left')
            ->join('t_sys_dict_new dict', 'dict.id = item.dict_id AND dict.op_status = 0 AND dict.is_delete = 0 AND dict.code = "user_group"', 'left')
            ->field(
                "t.remark, date_format(t.appointment_date , '%Y-%m-%d') appointmentDate,
                 REPLACE(wxConsumer.mobile,SUBSTR(wxConsumer.mobile,4,4),'****') mobile,
                (year(now()) - year(wxConsumer.birth_date) + 1) age,
                wxConsumer.real_name consumerName,wxConsumer.id consumerId, t.delivery_id deliveryId, 
                wxConsumer.last_menstrual as gestationalWeek,
                item.item_value groupLabel,
                date_format(wxConsumer.reg_time, '%Y-%m-%d') regTime,
                wxConsumer.birth_date birthDate,
                wxConsumer.registration_number registrationNumber,
                case when t.is_sign is null then 0 else case t.is_sign when 0 then 1 when 1 then 2 end end as isSign,
                t.remark visitContent,
                t.id id,
                date_format(t.create_time , '%Y-%m-%d %H:%i') createTime,
                doctor.real_name doctorRealName,
                t.visit_type visitType,
                wxConsumer.pregnancy_state pregnancyState
                "
            )
            ->where(
                [
                    't.rel_outpatient_id'  => $outpatientId,
                    'wxConsumer.is_delete' => 0,
                ]
            )
            ->whereRaw($where)
            ->where($map)
            ->whereRaw('t.op_status = 0 and  t.is_delete = 0')
            ->order('t.appointment_date desc, t.consumer_id desc')
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $data;
    }

    public function countHistoryTotal($where)
    {

        return Db::table("t_consumer_visit")
            ->where($where)
            ->whereRaw("date_format(appointment_date, '%Y-%m-%d') < :date or is_sign = 1", ['date' => date('Y-m-d', time())])
            ->count();
    }

    public function countAllVisitTotal($where)
    {

        return Db::table("t_consumer_visit")
            ->where($where)
            ->count();
    }
}
