<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/14 13:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\admin\model;

use app\utils\Constant;
use think\Db;

class DataShowModel
{

    public function getDataShow($map, $page, $pageSize, $order = '')
    {
        return Db::name('v_weichan_yingyang')
            ->where($map)
            ->order($order)
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function getDatePoor($where, $page, $pageSize, $order)
    {
        return Db::name('t_log_data_record')
            ->where($where)
            ->order($order)
            ->field('
            record_date recordDate, 
            province, 
            hospital_id hospitalId,
            hospital_name hospitalName, 
            hospital_type hospitalType,
            outpatient_name outpatientName,
            report_total reportTotal,
            increase_report_num increaseReportNum,
            verify_doctor_num verifyDoctorNum,
            reg_consumer_num regConsumerNum,
            increase_consumer_num increaseConsumerNum,
            IF(first_verify_time = "0000-00-00 00:00:00", "", first_verify_time) firstVerifyTime,
            visit_num visitNum,
            increase_visit_num increaseVisitNum,
            intervention_num_pregnant interventionNumPregnant,
            intervention_num_progestation interventionNumProgestation,
            ffq_num_pregnant ffqNumPregnant,
            ffq_num_progestation ffqNumProgestation,
            gdm_num_pregnant gdmNumPregnant,
            gdm_num_progestation gdmNumProgestation,
            accurate_num accurateNum,
            weight_num weightNum,
            risk_num riskNum,
            hospital_outpatient_id hospitalOutpatientId
            ')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function getDatePoorBetween($where, $map, $page, $pageSize, $order, $recordStartDate, $recordEndDate)
    {
        return Db::name('t_log_data_record')
            ->where($where)
            ->where($map)
            ->order($order)
            ->field("
            concat('{$recordStartDate}', '~', '{$recordEndDate}') recordDate, 
            province, 
            hospital_id hospitalId,
            hospital_name hospitalName, 
            hospital_type hospitalType,
            outpatient_name outpatientName,
            max(report_total) - min(report_total) reportTotal,
            max(report_total) - min(report_total) increaseReportNum,
            max(verify_doctor_num) - min(verify_doctor_num) verifyDoctorNum,
            max(reg_consumer_num) regConsumerNum,
            max(reg_consumer_num) - min(reg_consumer_num) increaseConsumerNum,
            IF(first_verify_time = '0000-00-00 00:00:00', '', first_verify_time) firstVerifyTime,
            max(visit_num) visitNum,
            max(visit_num) - min(visit_num) increaseVisitNum,
            max(intervention_num_pregnant) - min(intervention_num_pregnant) interventionNumPregnant,
            max(intervention_num_progestation) - min(intervention_num_progestation) interventionNumProgestation,
            max(ffq_num_pregnant) - min(ffq_num_pregnant) ffqNumPregnant,
            max(ffq_num_progestation) - min(ffq_num_progestation)  ffqNumProgestation,
            max(gdm_num_pregnant) - min(gdm_num_pregnant) gdmNumPregnant,
            max(gdm_num_progestation) - min(gdm_num_progestation) gdmNumProgestation,
            max(accurate_num) - min(accurate_num) accurateNum,
            max(weight_num) - min(weight_num) weightNum,
            max(risk_num) - min(risk_num) riskNum,
            hospital_outpatient_id hospitalOutpatientId
            ")
            ->group('hospital_outpatient_id')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function getHospitalInfo($hospitalId = 0)
    {
        $where = [
            'hospitalOutpatient.is_delete' => 0,
            'hospitalOutpatient.op_status' => 0,
            'hospital.op_status'           => 0,
            'hospital.is_delete'           => 0,
            'outpatient.op_status'         => 0,
            'outpatient.is_delete'         => 0,
        ];
        if ($hospitalId) $where['hospital.id'] = $hospitalId;

        return Db::table('t_hospital_outpatient')
            ->alias('hospitalOutpatient')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id')
            ->where($where)
            ->field('hospitalOutpatient.id hospital_outpatient_id, case hospital.hospital_type when 0 then "未知" when 1 then "总基地" when 2 then "省级基地" when 3 then "首批项目单位" end as hospital_type, hospital.name hospital_name, hospital.province province, outpatient.outpatient_name,hospital.id hospital_id')
            ->select();
    }

    public function doctorGroupNum()
    {
        return Db::table('t_wx_doctor_info')
            ->alias('doctorInfo')
            ->join('t_hospital_outpatient hospitalOutpatient',
                'doctorInfo.hospital_id = hospitalOutpatient.hospital_id and doctorInfo.department_id = hospitalOutpatient.outpatient_id')
            ->join('t_doctor_verify_record record', 'record.doctor_id = doctorInfo.id')
            ->group('doctorInfo.department_id, doctorInfo.hospital_id')
            ->where(
                [
                    'hospitalOutpatient.is_delete' => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'doctorInfo.verify_status'     => DocInfoModel::DOCTOR_STATUS_SUC,
                    'record.is_delete'             => 0,
                ]
            )
            ->field('hospitalOutpatient.id hospitalOutpatientId, min(record.verify_time) verifyTime, count(DISTINCT doctorInfo.id) num')
            ->select();
    }

    public function regConsumerNum($cutTime = '')
    {
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['attention.is_delete', '=', 0],
            ['consumerInfo.perfect_status', '=', 1]
        ];
        if ($cutTime) $where[] = ['consumerInfo.reg_time', '<', $cutTime];

        return Db::table('t_attention')
            ->alias('attention')
            ->join('t_wx_consumer_info consumerInfo', 'attention.attention_user = consumerInfo.id')
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct consumerInfo.id) num')
            ->select();
    }

    public function visitNum($cutTime = '')
    {
        $where = [
            ['visit.op_status', '=', 0],
            ['visit.is_delete', '=', 0],
            ['consumerInfo.perfect_status', '=', 1],
        ];
        if ($cutTime) $where[] = ['visit.create_time', '<', $cutTime];

        return Db::table('t_consumer_visit')
            ->alias('visit')
            ->join('t_wx_consumer_info consumerInfo', 'visit.consumer_id = consumerInfo.id')
            ->where($where)
            ->group('visit.rel_outpatient_id')
            ->field('visit.rel_outpatient_id hospitalOutpatientId, count(consumerInfo.id) num')
            ->select();
    }

    public function ffqNum($pregnancyState, $cutTime = '')
    {
        $where = [
            ['result.is_save', '=', 1],
            ['result.pregnancy_state', '=', $pregnancyState],
            ['result.is_delete', '=', 0],
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['attention.is_delete', '=', 0],
        ];
        if ($cutTime) $where[] = ['result.create_time', '<', $cutTime];

        return Db::table('t_ffq_questionnaire_result')
            ->alias('result')
            ->join('t_attention attention', 'result.consumer_id = attention.attention_user')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct result.consumer_id, result.id) num')
            ->select();
    }

    public function gdmNum($pregnancyState, $cutTime = '')
    {
        $where = [
            ['intervention.pregnancy_state', '=', $pregnancyState],
            ['intervention.is_delete', '=', 0],
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['attention.is_delete', '=', 0],
        ];
        if ($cutTime) $where[] = ['intervention.create_time', '<', $cutTime];

        return Db::table('t_log_intervention')
            ->alias('intervention')
            ->join('t_attention attention', 'intervention.consumer_id = attention.attention_user')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = intervention.consumer_id')
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct intervention.consumer_id, intervention.id) num')
            ->select();
    }

    public function evaluation($pregnancyState)
    {

        $where = [];
        switch ($pregnancyState) {
            case Constant::PREGNANCY_STATE[0] :
                $where['pregnancy_evaluation'] = 1;
                break;
            case Constant::PREGNANCY_STATE[1] :
                $where['is_evaluation'] = 1;
                break;
        }

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->where(
                [
                    'attention.source_type' => 3,
                    'attention.user_type'   => 2,
                    'attention.is_delete'   => 0,
                ]
            )
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct consumerInfo.id) num')
            ->select();
    }

    public function accurate($cutTime = '')
    {
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['attention.is_delete', '=', 0],
            ['accurate.is_save', '=', 1],
            ['accurate.is_delete', '=', 0],
        ];
        if ($cutTime) $where[] = ['accurate.create_time', '<', $cutTime];

        return Db::table('t_food_accurate')
            ->alias('accurate')
            ->join('t_wx_consumer_info consumerInfo', 'accurate.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct consumerInfo.id, accurate.id) num')
            ->select();
    }

    public function weight($cutTime = '')
    {
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['attention.is_delete', '=', 0],
            ['report.is_save', '=', 1],
            ['report.is_delete', '=', 0],
        ];
        if ($cutTime) $where[] = ['report.create_time', '<', $cutTime];

        return Db::table('t_weight_report')
            ->alias('report')
            ->join('t_wx_consumer_info consumerInfo', 'report.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct consumerInfo.id, report.id) num')
            ->select();
    }

    public function risk($cutTime = '')
    {
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['attention.is_delete', '=', 0],
            ['risk.is_delete', '=', 0],
            ['risk.is_send', '=', 1],
        ];
        if ($cutTime) $where[] = ['risk.create_time', '<', $cutTime];

        return Db::table('t_risk_screening_result')
            ->alias('risk')
            ->join('t_wx_consumer_info consumerInfo', 'risk.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->where($where)
            ->group('attention.attention_source')
            ->field('attention.attention_source hospitalOutpatientId, count(distinct consumerInfo.id) num')
            ->select();
    }

    public function exportPoor($where, $order)
    {
        return Db::table('t_log_data_record')
            ->where($where)
            ->field('
                hospital_id hospitalId,
                record_date recordDate, 
                province, 
                hospital_name hospitalName, 
                hospital_type hospitalType,
                outpatient_name outpatientName,
                verify_doctor_num verifyDoctorNum,
                reg_consumer_num regConsumerNum,
                increase_consumer_num increaseConsumerNum,
                IF(first_verify_time = "0000-00-00 00:00:00", "", first_verify_time) firstVerifyTime,
                increase_visit_num increaseVisitNum,
                visit_num visitNum,
                increase_report_num increaseReportNum,
                report_total reportTotal,
                ffq_num_progestation ffqNumProgestation,
                intervention_num_progestation interventionNumProgestation,
                ffq_num_pregnant ffqNumPregnant,
                intervention_num_pregnant interventionNumPregnant,
                accurate_num accurateNum,
                risk_num riskNum,
                weight_num weightNum,
                hospital_outpatient_id hospitalOutpatientId
            ')
            ->order($order)
            ->select();
    }

    public function exportPoorBetween($map, $where, $order, $recordStartDate, $recordEndDate)
    {
        return Db::table('t_log_data_record')
            ->where($where)
            ->where($map)
            ->field("
                hospital_id hospitalId,
                concat('{$recordStartDate}', '~', '{$recordEndDate}') recordDate, 
                province, 
                hospital_name hospitalName, 
                hospital_type hospitalType,
                outpatient_name outpatientName,
                max(verify_doctor_num) - min(verify_doctor_num) verifyDoctorNum,
                max(reg_consumer_num) regConsumerNum,
                max(reg_consumer_num) - min(reg_consumer_num) increaseConsumerNum,
                IF(first_verify_time = '0000-00-00 00:00:00', '', first_verify_time) firstVerifyTime,
                max(visit_num) - min(visit_num) increaseVisitNum,
                max(visit_num) visitNum,
                max(report_total) - min(report_total) increaseReportNum,
                max(report_total) reportTotal,
                max(ffq_num_progestation) - min(ffq_num_progestation) ffqNumProgestation,
                max(intervention_num_progestation) - min(intervention_num_progestation) interventionNumProgestation,
                max(ffq_num_pregnant) - min(ffq_num_pregnant) ffqNumPregnant,
                max(intervention_num_pregnant) - min(intervention_num_pregnant) interventionNumPregnant,
                max(accurate_num) - min(accurate_num) accurateNum,
                max(risk_num) - min(risk_num) riskNum,
                max(weight_num) - min(weight_num) weightNum,
                hospital_outpatient_id hospitalOutpatientId
            ")
            ->group('hospital_outpatient_id')
            ->order($order)
            ->select();
    }
}