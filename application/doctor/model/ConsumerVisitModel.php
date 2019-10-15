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


use think\Db;
use think\Model;

/**
 * Class ConsumerVisitModel
 *
 * @datetime    2019/8/9 18:56
 * @description :
 * @package     app\doctor\model
 * @property   int    $id
 * @property   int    $consumer_id
 * @property   string $appointment_date
 * @property   string $remark
 * @property   string $operate_remark
 * @property   int    $is_delete
 * @property   int    $op_status
 * @property  int     $outpatient_id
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
     * @param $consumerId   : 患者id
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
                "outpatient_id" => $outpatientId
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
    public function getVisitHistory($consumerId, $flag, $pageSize = '', $page = '', $orderColumn, $outpatientId)
    {
        $where = $flag == 1 ? "date_format(appointment_date, '%Y-%m-%d') >= :date1"
            : "date_format(appointment_date, '%Y-%m-%d') < :date1";
        $date = date('Y-m-d', time());
        $data = Db::table("t_consumer_visit")
            ->field("id, remark, date_format(appointment_date , '%Y-%m-%d') appointmentDate,create_by docId")
            ->where("consumer_id", $consumerId)
            ->where("outpatient_id", $outpatientId)
            ->whereRaw($where, ['date1' => $date])
            ->whereRaw('op_status = 0 and  is_delete = 0')
            ->order('appointment_date', $orderColumn)
            // ->buildSql();
            ->paginate($pageSize, false, ['page' => $page]);

        //echo $data; die;
        return $data;
    }

    public function getVisit($map)
    {
        return Db::table('t_consumer_visit')
            ->where($map)
            ->limit(1)
            ->find();
    }
}