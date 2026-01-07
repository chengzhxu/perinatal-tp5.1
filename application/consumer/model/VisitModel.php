<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/12 14:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;


use think\Db;

class VisitModel
{


    public function getScanHospitalList($consumerId)
    {

        return Db::table('t_attention')
            ->alias('attention')
            ->join('t_hospital_outpatient hospitalOutpatient', 'attention.attention_source = hospitalOutpatient.id')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id')
            ->where(
                [
                    'attention.source_type' => 3,
                    'attention.attention_user' => $consumerId,
                    'attention.user_type' => 2,
                    'attention.is_delete' => 0,
                    'hospital.is_delete' => 0,
                    'hospital.op_status' => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'hospitalOutpatient.is_delete' => 0,
                    'outpatient.op_status' => 0,
                    'outpatient.is_delete' => 0
                ]
            )
            ->field('distinct hospitalOutpatient.id createBy, hospital.id hospitalId, hospital.name hospitalName, outpatient.id outpatientId, outpatient.outpatient_name outpatientName')
            ->select();
    }

    public function countVisitNum($relOutpatient, $date)
    {

        return Db::table('t_consumer_visit')
            ->where(
                [
                    'rel_outpatient_id' => $relOutpatient,
                    'op_status' => 0,
                    'is_delete' => 0,
                    'appointment_date' => $date,
                ]
            )
            ->group('rel_outpatient_id, visit_type')
            ->field('visit_type visitType, count(1) num')
            ->select();
    }
}