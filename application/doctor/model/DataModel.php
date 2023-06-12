<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/27 16:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;

use app\admin\model\HospitalModel;
use app\utils\Constant;
use think\Db;
use think\Model;

class DataModel extends Model
{

    /**
     * 查询导出映射关系
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectExportMapper($where)
    {

        return Db::name('t_data_export_mapper')
            ->where($where)
            ->order('sort asc')
            ->field('indicator_code indicatorCode,column_name columnName, column_mapper columnMapper')
            ->select();
    }


    /**
     * 查询用户信息for用户信息导出
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectUserInfoForExport($where)
    {

        return Db::name('t_attention')
            ->alias('attention')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.`id` = attention.`attention_user` AND attention.user_type = 2')
            ->join('t_sys_dict_item item', 'item.`item_key` = consumerInfo.`group_label`')
            ->where($where)
            ->field("DISTINCT
  consumerInfo.`id`,
  consumerInfo.registration_number registrationNumber,
  consumerInfo.`real_name` realName, 
  DATE_FORMAT(consumerInfo.`reg_time`, '%Y-%m-%d') regTime,
  item.`item_value` groupLabel,
  consumerInfo.`birth_date` birthDate,
  consumerInfo.last_menstrual lastMenstrual,
  consumerInfo.profession,
  consumerInfo.educational_level educationalLevel,
  case consumerInfo.born_weight when 0 then '未知' when 1 then '2.5kg以下' when 2 then '2.5kg到4kg' when 3 then '4kg以上' end as bornWeight,
  consumerInfo.height,
  consumerInfo.pregnancy_weight pregnancyWeight
 ")
            ->select();
    }

    /**
     * 查询批量用户的血糖记录信息
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectBloodSugarList($userList)
    {

        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'indicator.indicator_code = result.record_type')
            ->where(
                [
                    ['indicator.is_delete', '=', 0],
                    ['indicator.op_status', '=', 0],
                    ['result.is_delete', '=', 0],
                    ['result.op_status', '=', 0],
                    ['result.consumer_id', 'in', $userList],
                    ['indicator.report_code', '=', 'blood_sugar_record'],
                ]
            )
            ->order('result.record_date desc')
            ->field('result.consumer_id consumerId, result.record_date recordDate, case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as recordValue, result.record_type recordType, result.record_value valueUnit')
            ->select();
    }

    /**
     * 查询生化指标信息
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectBiochemicalList($reportCode, $userList)
    {

        return Db::name('t_biochemical_indicator')
            ->alias('indicator')
            ->join('t_biochemical_results results', 'results.indicator_code = indicator.indicator_code')
            ->where(
                [
                    ['indicator.is_delete', '=', 0],
                    ['indicator.op_status', '=', 0],
                    ['results.is_delete', '=', 0],
                    ['results.op_status', '=', 0],
                    ['indicator.report_code', '=', $reportCode],
                    ['results.consumer_id', 'in', $userList],
                ]
            )
            ->where('results.user_result_value != "0.00" && results.user_result_value != "0"')
            ->order('results.report_date desc')
            ->field('results.consumer_id consumerId, results.report_date recordDate, results.user_result_value recordValue, results.indicator_code recordType, results.value_unit valueUnit')
            ->select();
    }

    /**
     * 查询用户第一次记录体重的数值
     */
    public function selectFirstWeight($userList)
    {

        return Db::name('t_consumer_weight')
            ->where(
                [
                    ['is_delete', '=', 0],
                    ['consumer_id', 'in', $userList]
                ]
            )
            ->field('consumer_id consumerId, weight')
            ->group('consumer_id')
            ->order('id ASC')
            ->select();
    }

    public function riskBaseData($where, $hospitalOutpatientId)
    {

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                    'result.is_delete'           => 0,
                ]
            )
            ->where($where)
            ->field('
            consumerInfo.id consumerId, 
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.height,
            result.group_label groupLabel,
            result.update_time screeningTime,
            consumerInfo.attending_group attendingGroup
            ')
            ->order('result.id desc');
    }

    public function riskInfoDetail($where, $hospitalOutpatientId)
    {

        $sub         = Db::table('t_risk_screening_illness')
            ->where(['is_delete' => 0])
            ->field('distinct consumer_id');
        $illnessList = [];
        if (isset($where['illnessList'])) {
            $sub->whereIn('illness', isset($where['illnessList']) ? $where['illnessList'] : []);
            $illnessList = $where['illnessList'];
        }
        $subQuery = $sub->buildSql();
        unset($where['illnessList']);

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', isset($illnessList) && !empty($illnessList) ? 'inner' : 'left')
            ->join('t_risk_screening_illness illness', 'illness.consumer_id = consumerInfo.id')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                    'result.is_delete'           => 0,
                    'illness.is_delete'          => 0,
                ]
            )
            ->where($where)
            ->field('
            consumerInfo.id consumerId, 
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.height,
            result.group_label groupLabel,
            result.update_time screeningTime,
            consumerInfo.attending_group attendingGroup,
            GROUP_CONCAT(illness.illness) illnessList
            ')
            ->order('result.id desc')
            ->group('consumerInfo.id');
    }

    public function countRiskInfoDetail($where, $hospitalOutpatientId)
    {

        $sub         = Db::table('t_risk_screening_illness')
            ->where(['is_delete' => 0])
            ->field('distinct consumer_id');
        $illnessList = [];
        if (isset($where['illnessList'])) {
            $sub->whereIn('illness', isset($where['illnessList']) ? $where['illnessList'] : []);
            $illnessList = $where['illnessList'];
        }
        $subQuery = $sub->buildSql();
        unset($where['illnessList']);

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', isset($illnessList) && !empty($illnessList) ? 'inner' : 'left')
            ->join('t_risk_screening_illness illness', 'illness.consumer_id = consumerInfo.id')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                    'result.is_delete'           => 0,
                    'illness.is_delete'          => 0,
                ]
            )
            ->where($where)
            ->field('count(distinct consumerInfo.id) num')
            ->select();
    }

    public function ffqAndGdm($where, $hospitalOutpatientId)
    {

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.user_type = 2')
            ->join('t_ffq_questionnaire_result result', 'result.consumer_id = consumerInfo.id and result.is_save = 1 and result.is_delete = 0', 'left')
            ->join('t_log_intervention intervention', 'intervention.consumer_id = consumerInfo.id and intervention.is_delete = 0', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                ]
            )
            ->field("
            consumerInfo.id consumerId, 
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.height,
            CASE WHEN MAX(result.create_time) > MAX(intervention.`create_time`) THEN MAX(result.create_time) ELSE MAX(intervention.`create_time`) END AS screeningTime,
            CASE WHEN result.id IS NOT NULL THEN result.id ELSE intervention.id END AS res,
            CASE WHEN result.id IS NOT NULL THEN 'FFQ报告' ELSE 'GDM报告' END AS resType
            ")
            ->group('consumerInfo.id')
            ->order('screeningTime desc')
            ->having($where);
    }

    public function countFfqAndGdm($where, $hospitalOutpatientId)
    {

        $sub = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.user_type = 2')
            ->join('t_ffq_questionnaire_result result', 'result.consumer_id = consumerInfo.id and result.is_save = 1 and result.is_delete = 0', 'left')
            ->join('t_log_intervention intervention', 'intervention.consumer_id = consumerInfo.id and intervention.is_delete = 0', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                ]
            )
            ->field("
            consumerInfo.id consumerId, 
            CASE WHEN result.id IS NOT NULL THEN result.id ELSE intervention.id END AS res,
            CASE WHEN MAX(result.create_time) > MAX(intervention.`create_time`) THEN MAX(result.create_time) ELSE MAX(intervention.`create_time`) END AS screeningTime
            ")
            ->group('consumerInfo.id')
            ->having($where)
            ->buildSql();

        return Db::table($sub)
            ->alias('res')
            ->field('count(distinct res.consumerId) countNum')
            ->find();
    }

    public function weightRecordData($where, $having, $hospitalOutpatientId)
    {
        $sub         = Db::table('t_risk_screening_illness')
            ->where(['is_delete' => 0])
            ->field('distinct consumer_id');
        $illnessList = [];
        if (isset($where['illnessList'])) {
            $sub->whereIn('illness', isset($where['illnessList']) ? $where['illnessList'] : []);
            $illnessList = $where['illnessList'];
        }
        $subQuery = $sub->buildSql();
        unset($where['illnessList']);

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', isset($illnessList) && !empty($illnessList) ? 'inner' : 'left')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id and result.is_delete = 0 ' . $having, $having != '' ? 'inner' : 'left')
            ->join('t_risk_screening_illness illness', 'illness.consumer_id = consumerInfo.id and illness.is_delete = 0', 'left')
            ->where(
                [
                    'attention.attention_source'  => $hospitalOutpatientId,
                    'attention.source_type'       => 3,
                    'attention.is_delete'         => 0,
                    'consumerInfo.perfect_status' => 1,
                ]
            )
            ->field('
            consumerInfo.id consumerId, 
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.height,
            result.group_label groupLabel,
            result.update_time screeningTime,
            consumerInfo.perfect_time perfectTime,
            consumerInfo.attending_group attendingGroup,
            GROUP_CONCAT(illness.illness) illnessList
            ')
            ->group('consumerInfo.id')
            ->order('result.id desc');
    }

    public function countWeightNumber($ids)
    {
        return Db::table('t_consumer_pregnancy_weight')
            ->where(['is_delete' => 0])
            ->where('((weight_change != 0) || (weight_change = 0 AND gestation_age = 0))')
            ->whereNotNull('weight_change')
            ->whereIn('consumer_id', $ids)
            ->group('consumer_id')
            ->field('consumer_id, count(consumer_id) num')
            ->select();
    }

    public function countWeightRecordData($where, $having, $hospitalOutpatientId)
    {
        $obj = $this->weightRecordData($where, $having, $hospitalOutpatientId);
        $sub = $obj->buildSql();

        return Db::table($sub)
            ->alias('res')
            ->field('count(distinct res.consumerId) countNum')
            ->find();
    }

    public function doctorOperationRecord($where, $hospitalOutpatientId)
    {
        return Db::table('t_doctor_operation_record')
            ->alias('result')
            ->join('t_wx_doctor_info doctorInfo', 'result.doctor_id = doctorInfo.id')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->where(
                [
                    'result.is_delete'         => 0,
                    'result.rel_outpatient_id' => $hospitalOutpatientId
                ]
            )
            ->where($where)
            ->order('result.instruct_date desc, result.id desc')
            ->field('
            doctorInfo.real_name doctorRealName,
            result.instruct_date instructDate,
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            result.consumer_state consumerState,
            result.remark,
            consumerInfo.id consumerId,
            case result.type when 1 then "开具报告" when 2 then "随访指导" else "筛查及审核管理" end as instructType
            ');
    }

    public function varietyIllness($where, $hospitalOutpatientId)
    {

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join('(select consumer_id, min(create_time) screeningDate from t_answer where is_delete = 0 ' . $where . ' group by consumer_id) answer', 'answer.consumer_id = consumerInfo.id')
            ->where(
                [
                    'consumerInfo.is_evaluation'  => 1,
                    'consumerInfo.is_delete'      => 0,
                    'consumerInfo.perfect_status' => 1,
                    'attention.attention_source'  => $hospitalOutpatientId,
                    'attention.source_type'       => 3,
                    'attention.is_delete'         => 0,
                ]
            )
            ->field('
            consumerInfo.id consumerId,
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.group_label groupLabel,
            consumerInfo.height,
            consumerInfo.pregnancy_weight pregnancyWeight, 
            answer.screeningDate screeningTime,
            consumerInfo.is_audit isAudit,
            case consumerInfo.is_audit when 1 then "已审核" when 2 then "已驳回" else "未审核" end as audit
            ')
            ->order('answer.screeningDate desc');
    }

    public function countVarietyIllness($where, $hospitalOutpatientId)
    {

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join('(select consumer_id, min(create_time) screeningDate from t_answer where is_delete = 0 ' . $where . ' group by consumer_id) answer', 'answer.consumer_id = consumerInfo.id')
            ->where(
                [
                    'consumerInfo.is_evaluation'  => 1,
                    'consumerInfo.is_delete'      => 0,
                    'consumerInfo.perfect_status' => 1,
                    'attention.attention_source'  => $hospitalOutpatientId,
                    'attention.source_type'       => 3,
                    'attention.is_delete'         => 0,
                ]
            )
            ->field('
            consumerInfo.group_label groupLabel,
            count(1) total
            ')
            ->group('consumerInfo.group_label');
    }

    public function delivery($where, $having, $hospitalOutpatientId)
    {
        return Db::table('t_delivery_result')
            ->alias('result')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->where(
                [
                    'consumerInfo.is_delete'      => 0,
                    'consumerInfo.perfect_status' => 1,
                    'attention.attention_source'  => $hospitalOutpatientId,
                    'attention.source_type'       => 3,
                    'attention.is_delete'         => 0,
                    'result.is_delete'            => 0,
                ]
            )
            ->where($where)
            ->where($having)
            ->order('result.delivery_time desc')
            ->field('
            result.id deliveryId,
            result.consumer_id consumerId,
            case result.delivery_method when 0 then "阴道分娩" when 1 then "剖宫产" end as deliveryMethod,
            result.delivery_result deliveryResult,
            result.fasting_plasma_glucose fastingPlasmaGlucose,
            result.one_hour_blood_glucose oneHourBloodGlucose,
            result.two_hour_blood_glucose twoHourBloodGlucose,
            result.delivery_time deliveryTime,
            consumerInfo.birth_date birthDate,
            result.is_born isBorn,
            result.pregnancy_date lastMenstrual,
            consumerInfo.last_menstrual cLastMenstrual,
            result.registration_number registrationNumber,
            consumerInfo.registration_number cRegistrationNumber,
            result.pregnancy_weight pregnancyWeight,
            consumerInfo.pregnancy_weight cPregnancyWeight,
            consumerInfo.height,
            consumerInfo.real_name realName,
            result.delivery_total deliveryTotal,
            result.births births,
            result.macrosomia_num macrosomiaNum,
            result.premature_or_infant prematureOrInfant,
            (select count(1) from t_delivery_result where consumer_id = consumerInfo.id and is_delete = 0 and pregnancy_date < result.pregnancy_date) deliveryNum
            ');
    }

    public function deliveryStatistic($where, $having, $hospitalOutpatientId)
    {
        return Db::table('t_delivery_result')
            ->alias('result')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->where(
                [
                    'consumerInfo.is_delete'      => 0,
                    'consumerInfo.perfect_status' => 1,
                    'attention.attention_source'  => $hospitalOutpatientId,
                    'attention.source_type'       => 3,
                    'attention.is_delete'         => 0,
                    'result.is_delete'            => 0,
                ]
            )
            ->where($where)
            ->where($having)
            ->field('
            sum(result.delivery_total) deliveryTotal,
            sum(macrosomia_num) macrosomiaNum,
            sum(premature_or_infant) prematureOrInfant,
            sum(delivery_method) deliveryMethod,
            count(1) total
            ');
    }

    public function weightExceptionBase($where, $hospitalOutpatientId)
    {
        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id', 'left')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join('t_consumer_warning warning', 'consumerInfo.id = warning.consumer_id and warning.is_delete = 0 and warning.op_status = 0', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                    'result.is_delete'           => 0,
                ]
            )
            ->where($where);
    }

    public function weightExceptionRisk($where, $having, $hospitalOutpatientId)
    {

        $sub         = Db::table('t_risk_screening_illness')
            ->where(['is_delete' => 0])
            ->field('distinct consumer_id');
        $illnessList = [];
        if (isset($where['illnessList'])) {
            $sub->whereIn('illness', isset($where['illnessList']) ? $where['illnessList'] : []);
            $illnessList = $where['illnessList'];
        }
        $subQuery = $sub->buildSql();
        unset($where['illnessList']);

        $subNowWeight = Db::table('t_consumer_weight')
            ->where(['is_delete' => 0])
            ->group('consumer_id')
            ->field('consumer_id, max(record_date) record_date')
            ->buildSql();

        $nowWeight = Db::table('t_consumer_weight')
            ->alias('weight')
            ->join($subNowWeight . ' sub', 'weight.consumer_id = sub.consumer_id and weight.record_date = sub.record_date')
            ->where(['weight.is_delete' => 0])
            ->field('weight.consumer_id, weight.weight')
            ->buildSql();

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join($nowWeight . ' nowWeight', 'nowWeight.consumer_id = consumerInfo.id')
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0')
            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0 AND TIMESTAMPDIFF(WEEK, consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d")) = warningPush.gestational_week', 'left')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', isset($illnessList) && !empty($illnessList) ? 'inner' : 'left')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id and result.is_delete = 0 and result.is_delete = 0 ' . $having, ((isset($illnessList) && !empty($illnessList)) or $having != '') ? 'inner' : 'left')
            ->join('t_risk_screening_illness illness', 'illness.consumer_id = consumerInfo.id and illness.is_delete = 0', 'left')
            ->join('t_risk_screening_answer one', 'one.consumer_id = consumerInfo.id and one.is_delete = 0 and one.question_code = 4101', 'left')
            ->join('t_risk_screening_answer two', 'two.consumer_id = consumerInfo.id and two.is_delete = 0 and two.question_code = 4102', 'left')
            ->join('t_risk_screening_answer three', 'three.consumer_id = consumerInfo.id and three.is_delete = 0 and three.question_code = 4103', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                ]
            )
            ->where($where)
            ->where('warning.weight_warning = 1 and (warningPush.is_push = 0 OR warningPush.is_push IS NULL)')
            ->field('
            consumerInfo.id consumerId, 
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.height,
            result.group_label groupLabel,
            result.update_time screeningTime,
            consumerInfo.attending_group attendingGroup,
            GROUP_CONCAT(illness.illness) illnessList,
            IF(warning.weight_warning = 0 OR warning.weight_warning IS NULL, IF((warningPush.is_push = 0 OR warningPush.is_push IS NULL), "增重合理", "增重已处理"), IF((warningPush.is_push = 0 OR warningPush.is_push IS NULL), "增重异常", "增重已处理")) weightWarning,
            case when warning.remark is null then "增重合理" else warning.remark end as remark,
            case when one.id is not null then "单胎" when two.id is not null then "双胎" when three.id is not null then "三胎及以上" else "单胎" end as births,
            nowWeight.weight nowWeight
            ')
            ->order('result.id desc')
            ->group('consumerInfo.id');
    }

    public function countWeightExceptionRisk($where, $having, $hospitalOutpatientId)
    {
        $sql = $this->weightExceptionRisk($where, $having, $hospitalOutpatientId)->buildSql();

        return Db::table($sql)
            ->alias('res')
            ->field('count(distinct res.consumerId) countNum')
            ->select();
    }

    public function weightExceptionStatistics($where, $having, $hospitalOutpatientId)
    {
        $sub         = Db::table('t_risk_screening_illness')
            ->where(['is_delete' => 0])
            ->field('distinct consumer_id');
        $illnessList = [];
        if (isset($where['illnessList'])) {
            $sub->whereIn('illness', isset($where['illnessList']) ? $where['illnessList'] : []);
            $illnessList = $where['illnessList'];
        }
        $subQuery = $sub->buildSql();
        unset($where['illnessList']);

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id and result.is_delete = 0 ' . $having, 'left')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', isset($illnessList) && !empty($illnessList) ? 'inner' : 'left')
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                ]
            )
            ->where($where);
    }

    public function statistics($where, $hospitalOutpatientId)
    {

        $sub         = Db::table('t_risk_screening_illness')
            ->where(['is_delete' => 0])
            ->field('distinct consumer_id');
        $illnessList = [];
        if (isset($where['illnessList'])) {
            $sub->whereIn('illness', isset($where['illnessList']) ? $where['illnessList'] : []);
            $illnessList = $where['illnessList'];
        }
        $subQuery = $sub->buildSql();
        unset($where['illnessList']);

        $total  = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                    'result.is_delete'           => 0,
                ]
            )
            ->where($where)
            ->field('result.group_label groupLabel, count(distinct consumerInfo.id) num')
            ->group('result.group_label')
            ->select();
        $result = [
            'total'                   => 0,
            Constant::HIGH_RISK_GROUP => 0,
            Constant::LOW_RISK_GROUP  => 0,
        ];

        if ( !empty($total)) {
            foreach ($total as $item => $value) {
                if ($value['groupLabel'] == Constant::HIGH_RISK_GROUP) {
                    $result[Constant::HIGH_RISK_GROUP] = $value['num'];
                }
                if ($value['groupLabel'] == Constant::LOW_RISK_GROUP) {
                    $result[Constant::LOW_RISK_GROUP] = $value['num'];
                }
            }
            $result['total'] = $result[Constant::LOW_RISK_GROUP] + $result[Constant::HIGH_RISK_GROUP];
        }

        $illness       = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->join($subQuery . ' riskIllness', 'riskIllness.consumer_id = consumerInfo.id', isset($illnessList) && !empty($illnessList) ? 'inner' : 'left')
            ->join('t_risk_screening_result result', 'result.consumer_id = consumerInfo.id and result.is_delete = 0', 'left')
            ->join('t_risk_screening_illness illness', 'result.consumer_id = illness.consumer_id and illness.is_delete = 0', 'left')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type'      => 3,
                    'attention.is_delete'        => 0,
                ]
            )
            ->where($where)
            ->field('illness.illness, count(illness.id) num')
            ->group('illness.illness')
            ->select();
        $riskScreening = (new HospitalModel())->queryDataDict('risk_screening_illness', []);
        $merge         = [];
        foreach ($riskScreening as $item => $value) {
            $merge[$value['item_key']] = 0;
        }

        if ( !empty($illness)) {
            foreach ($illness as $item => $value) {
                $merge[$value['illness']] = $value['num'];
            }
        }

        return array_merge($result, $merge);
    }


    //审核消息
    public function messageCenter($where = [], $hospitalOutpatientId = 0)
    {
        return Db::table('t_message_center')
            ->alias('result')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->where(
                [
                    'consumerInfo.is_delete'      => 0,
                    'consumerInfo.perfect_status' => 1,
                    'attention.attention_source'  => $hospitalOutpatientId,
                    'attention.source_type'       => 3,
                    'attention.is_delete'         => 0,
                    'result.is_delete'            => 0,
                ]
            )
            ->where($where)
            ->order('result.create_time desc')
            ->field('
                    result.id messageId,
                    result.consumer_id consumerId,
                    result.message_content messageContent,
                    result.update_time sendTime,
                    consumerInfo.group_label groupLabel,
                    consumerInfo.real_name realName,
                    consumerInfo.last_menstrual lastMenstrual,
                    consumerInfo.pregnancy_state pregnancyState,
                    consumerInfo.birth_date birthDate
            ');
    }
}