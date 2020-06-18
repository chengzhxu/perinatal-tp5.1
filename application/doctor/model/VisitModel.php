<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/3 14:32
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class VisitModel
{

    public function countNum($outpatientId, $dateTime, $format, $where)
    {
        return Db::name('t_consumer_visit')->where(
            [
                "rel_outpatient_id" => $outpatientId,
            ]
        )
            ->whereRaw("date_format(appointment_date, '$format') = :date1", ['date1' => $dateTime])
            ->whereRaw("op_status = 0 and is_delete = 0")
            ->where($where)
            ->count();
    }

    public function queryNum($outpatientId, $dateTime, $format, $where)
    {
        return Db::name('t_consumer_visit')->where(
            [
                "rel_outpatient_id" => $outpatientId,
            ]
        )
            ->whereRaw("date_format(appointment_date, '$format') = :date1", ['date1' => $dateTime])
            ->whereRaw("op_status = 0 and is_delete = 0")
            ->where($where)
            ->field('is_sign')
            ->find();
    }
}