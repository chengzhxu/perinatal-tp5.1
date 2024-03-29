<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/12/4 13:46
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use app\utils\Constant;
use think\Db;

class WeightModel
{

    public function getWeightList($attentionSource, $raw, $where, $weightWhere, $bmiWhere, $page, $pageSize)
    {
        $sub = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source and hospitalOutpatient.is_delete = 0')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id and hospital.is_delete = 0 and hospital.op_status = 0')
            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id and delivery.is_delete = 0', 'left')
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0 and  `warning`.delivery_id = delivery.id ', 'left')
            ->where([
                'attention.is_delete' => 0,
                'consumerInfo.perfect_status' => 1,
                'consumerInfo.register_status' => 1,
                'consumerInfo.births' => 1,
                'consumerInfo.is_delete' => 0,
                'attention.attention_source' => $attentionSource,
                'attention.user_type' => 2,
                'attention.source_type' => 3,
                'consumerInfo.pregnancy_state' => Constant::PREGNANCY_STATE[1]
            ])
            ->whereRaw($raw)
            ->whereRaw($bmiWhere)
            ->order('delivery.is_born ASC,delivery.delivery_time DESC,delivery.pregnancy_date DESC,delivery.id DESC ')
            ->field(
                'DISTINCT consumerInfo.id consumerId,
                            delivery.id deliveryId,
                            consumerInfo.registration_number registrationNumber,
	                        consumerInfo.birth_date birthDate,
	                        consumerInfo.real_name realName,
	                        consumerInfo.last_menstrual lastMenstrual,
	                        consumerInfo.group_label groupLabel,
	                        consumerInfo.pregnancy_weight pregnancyWeight,
	                        consumerInfo.height,
	                        consumerInfo.births,
	                        consumerInfo.reg_time,
	                        warning.operation_type operationType,
		                    warning.weight_warning oWeightWarning,
	                        DATE_FORMAT( consumerInfo.reg_time, "%Y-%m-%d" ) regTime '
            )
            ->buildSql();
        $sub2 = Db::table($sub)
            ->alias('tt')
            ->field(' tt.*, IF( tt.operationType = 1, 1, IF( tt.oWeightWarning = 0 OR tt.oWeightWarning IS NULL, 0, 2 )) weightWarning, IF( tt.operationType = 1, "增重异常已处理", IF( tt.oWeightWarning = 0 OR tt.oWeightWarning IS NULL, "合理", "增重异常未处理" )) weightWarningString ')
            ->group("tt.consumerId")
            ->having($where)
            ->buildSql();
        return Db::table($sub2)
            ->alias('tt')
            ->field("tt.*")
            ->order('tt.weightWarning DESC, tt.reg_time DESC ')
            ->paginate($pageSize, false, ['page' => $page]);
    }

//    public function getWeightList($attentionSource, $where, $raw, $weightWhere, $bmiWhere, $page, $pageSize)
//    {
//        $sub = Db::name('t_wx_consumer_info')
//            ->alias('consumerInfo')
//            ->join(
//                't_attention attention',
//                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
//            )
//            ->join(
//                't_wx_user_info userInfo',
//                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
//            )
//            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source and hospitalOutpatient.is_delete = 0')
//            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id and hospital.is_delete = 0 and hospital.op_status = 0')
//            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id and delivery.is_delete = 0', 'left')
//            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0
//                    and  `warning`.delivery_id = delivery.id ', 'left')
//            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0
//                AND  warningPush.delivery_id = delivery.id
//                AND TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d")) = warningPush.gestational_week', 'left')
//            ->join('t_consumer_pregnancy_weight weight', 'weight.consumer_id = consumerInfo.id AND weight.delivery_id = delivery.id AND weight.is_delete = 0 AND weight.weight_change IS NOT NULL AND weight.gestation_age != 0', 'left')
//            ->where([
//                'attention.is_delete' => 0,
//                'consumerInfo.perfect_status' => 1,
//                'consumerInfo.register_status' => 1,
//                'consumerInfo.is_delete' => 0,
//                'attention.attention_source' => $attentionSource,
//                'attention.user_type' => 2,
//                'attention.source_type' => 3
//            ])
//            ->whereRaw($where)
//            ->whereRaw($raw)
//            ->whereRaw($bmiWhere)
//            ->where(['consumerInfo.pregnancy_state' => Constant::PREGNANCY_STATE[1]])
//            ->order('delivery.is_born ASC,delivery.delivery_time DESC,delivery.pregnancy_date DESC,delivery.id DESC,weight.id DESC ')
//            ->field(
//                'DISTINCT consumerInfo.id consumerId,
//                            delivery.id deliveryId,
//                            consumerInfo.registration_number registrationNumber,
//	                        consumerInfo.birth_date birthDate,
//	                        consumerInfo.real_name realName,
//	                         consumerInfo.last_menstrual lastMenstrual,
//	                         consumerInfo.group_label groupLabel,
//	                         consumerInfo.pregnancy_weight pregnancyWeight,
//	                         consumerInfo.height,
//	                         consumerInfo.births,
//	                         consumerInfo.reg_time,
//	                         weight.weight_change weightChange,
//		                     weight.weight_low_limit weightLowLimit,
//		                     weight.weight_upper_limit weightUpperLimit,
//	                         IF(warning.weight_warning = 0 or warning.weight_warning is null, if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 0, 1), if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 2, 1)) weightWarning,
//                             IF(warning.weight_warning = 0 or warning.weight_warning is null, if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), "合理", "增重异常已处理"), if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), "增重异常未处理", "增重异常已处理")) weightWarningString'
//            )
//            ->buildSql();
//        $sub2 = Db::table($sub)
//            ->alias('tt')
//            ->field(' tt.*, DATE_FORMAT( tt.reg_time, "%Y-%m-%d" ) regTime')
//            ->group('tt.consumerId')
//            ->having($weightWhere)
//            ->buildSql();
//        return Db::table($sub2)
//            ->alias('a')
//            ->field(' a.*')
//            ->order('a.weightWarning DESC, a.reg_time DESC ')
//            ->paginate($pageSize, false, ['page' => $page]);
//    }

    public function countWeightList($attentionSource, $where, $raw, $weightWhere, $bmiWhere)
    {
        $sql = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source and hospitalOutpatient.is_delete = 0')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id and hospital.is_delete = 0 and hospital.op_status = 0')
            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id and delivery.is_delete = 0', 'left')
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0 
                    and  `warning`.delivery_id = delivery.id ', 'left')
            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0 
                AND  warningPush.delivery_id = delivery.id 
                AND TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d")) = warningPush.gestational_week', 'left')
            ->join('t_consumer_pregnancy_weight weight', 'weight.consumer_id = consumerInfo.id AND weight.delivery_id = delivery.id AND weight.is_delete = 0 AND weight.weight_change IS NOT NULL AND weight.gestation_age != 0', 'left')
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.attention_source' => $attentionSource,
                    'attention.user_type' => 2,
                    'attention.source_type' => 3
                ]
            )
            ->whereRaw($where)
            ->whereRaw($raw)
            ->whereRaw($bmiWhere)
            ->where(['consumerInfo.pregnancy_state' => Constant::PREGNANCY_STATE[1]])
            ->field(
                'DISTINCT consumerInfo.id consumerId,
                weight.weight_change weightChange,
		        weight.weight_low_limit weightLowLimit,
		        weight.weight_upper_limit weightUpperLimit'
            )
            ->buildSql();

        return Db::table($sql)
            ->alias('tt')
            ->field(' tt.*')
            ->group('tt.consumerId')
            ->having($weightWhere)
            ->count();
    }

    public function getWeightStateStr($idList)
    {
        $res = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id AND delivery.is_delete = 0 AND delivery.is_born = 0', 'left')
            ->join('t_consumer_weight weight', "weight.consumer_id = consumerInfo.id AND weight.is_delete = 0 AND IF(delivery.is_born=0,weight.delivery_id=delivery.id,weight.delivery_id=0)", 'left')
            ->join('t_consumer_pregnancy_weight pweight', 'pweight.consumer_id = consumerInfo.id AND pweight.is_delete = 0 AND pweight.op_status = 0 AND pweight.delivery_id = delivery.id AND pweight.gestation_age = TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,now())+1', 'left')
            ->whereIn('consumerInfo.id', $idList)
            ->field("consumerInfo.id consumerId, IF(weight.id IS NULL,'未记录',IF(delivery.id IS NOT NULL AND pweight.weight_change IS NULL,'本孕周未记录','')) statusStr")
            ->group('consumerInfo.id')
            ->select();
        $result = [];
        foreach ($res as $r) {
            $result[$r['consumerId']] = $r['statusStr'];
        }
        return $result;
    }

    public function getPregnancyWeight($idList)
    {

        $res = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_consumer_pregnancy_weight weight', 'consumerInfo.id = weight.consumer_id')
            ->where(
                [
                    'weight.op_status' => 0,
                    'weight.is_delete' => 0,
                ]
            )
            ->whereIn('consumerInfo.id', $idList)
            ->whereRaw("IF(TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,now()) >= 40, weight.gestation_age = 41, weight.gestation_age = TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,now()) + 1 )")
            ->field('consumerInfo.id consumerId, delivery_id deliveryId, weight.weight_change weightChange, 
                    weight.weight_low_limit weightLowLimit, weight.weight_upper_limit weightUpperLimit, TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,now()) curAge')
            ->select();

        foreach ($res as &$row) {
            $row['weightLowLimit'] = floatval($row['weightLowLimit']);
            $row['weightUpperLimit'] = floatval($row['weightUpperLimit']);
        }

        return $res;
    }

    public function getConsumerWeight($idList)
    {

        $res = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_consumer_weight weight', 'consumerInfo.id = weight.consumer_id')
            ->where(
                [
                    'weight.is_delete' => 0,
                ]
            )
            ->whereIn('consumerInfo.id', $idList)
            ->field('consumerInfo.id consumerId, delivery_id deliveryId, weight.weight weight')
            ->select();

        return $res;
    }

    public function getWeightReportList($where, $page, $pageSize)
    {
        return Db::table('t_weight_report')
            ->alias('report')
            ->join('t_wx_consumer_info consumerInfo', 'report.`consumer_id` = consumerInfo.`id`')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.`id` = report.`saver`')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.`department_id`')
            ->join('t_sign_center sign', "sign.target_id = report.id and sign.sign_type = 7 and sign.is_delete = 0 and sign.consumer_id = report.consumer_id", 'left')
            ->where(
                [
                    'report.is_delete' => 0,
                    'outpatient.is_delete' => 0,
                    'outpatient.op_status' => 0
                ]
            )
            ->where($where)
            ->field('
            report.id reportId,
  consumerInfo.id consumerId,
  consumerInfo.real_name realName,
  outpatient.outpatient_name outpatientName,
  doctorInfo.real_name doctorRealName,
  report.create_time createTime,
  report.is_save isSave,
  report.is_print isPrint,
  report.is_send isSend,
  sign.is_sign isSign,
  sign.id signId')
            ->order('report.create_time desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function weightData($attentionSource)
    {
        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.`attention_user` = consumerInfo.`id` and attention.`user_type` = 2')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id and userInfo.user_type = 1 and userInfo.is_delete = 0')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source and hospitalOutpatient.is_delete = 0')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id and hospital.is_delete = 0 and hospital.op_status = 0')
            ->join('t_log_center_permission permission', 'permission.consumer_id = consumerInfo.id and permission.`center_value` = "weight" and permission.is_delete = 0', 'left')
            ->join('t_consumer_weight weight', 'weight.consumer_id = consumerInfo.id ')
            ->join('t_consumer_warning warning', 'warning.`consumer_id` = consumerInfo.`id` AND warning.`is_delete` = 0 AND warning.`op_status` = 0')
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.attention_source' => $attentionSource,
                    'attention.user_type' => 2,
                    'weight.is_delete' => 0,
                    'attention.source_type' => 3
                ]
            )
            ->whereRaw("(hospital.is_use_center = 0 or permission.id is not null)")
            ->field('count(DISTINCT consumerInfo.id) countNum')
            ->find();

        /*var_dump($sql);exit;
        return Db::table($sql)
            ->alias('table')
            ->group('table.remark')
            ->field('table.remark, COUNT(table.remark) countNum')
            ->select();*/
    }

    public function weightException($attentionSource)
    {
        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.`attention_user` = consumerInfo.`id` and attention.`user_type` = 2')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id and userInfo.user_type = 1 and userInfo.is_delete = 0')
            ->join('t_log_center_permission permission', 'permission.consumer_id = consumerInfo.id and permission.`center_value` = "weight"')
            ->join('t_consumer_weight weight', 'weight.consumer_id = consumerInfo.id ')
            ->join('t_consumer_warning warning', 'warning.`consumer_id` = consumerInfo.`id` AND warning.`is_delete` = 0 AND warning.`op_status` = 0 AND warning.weight_warning = 1')
            ->join('(SELECT consumer_id, is_push FROM t_log_warning_push push JOIN (SELECT MAX(id) maxId FROM t_log_warning_push WHERE is_delete = 0 GROUP BY consumer_id) m  ON  m.maxId = push.id) push', 'push.consumer_id = consumerInfo.id AND (push.is_push = 0 OR push.is_push IS NULL)', 'left')
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.attention_source' => $attentionSource,
                    'attention.user_type' => 2,
                    'weight.is_delete' => 0,
                    'permission.is_delete' => 0,
                    'attention.source_type' => 3
                ]
            )
            ->field('count(DISTINCT consumerInfo.id) countNum')
            ->find();
    }

    public function selectLastWeightRecode($ids)
    {
        $sql = Db::table('t_consumer_weight')
            ->whereIn('consumer_id', $ids)
            ->where(['is_delete' => 0])
            ->field("MAX(record_date) record_date, consumer_id")
            ->group('consumer_id')
            ->buildSql();

        $data = Db::table("t_consumer_weight")
            ->alias('weight')
            ->join($sql . ' mk', 'weight.record_date = mk.record_date AND weight.consumer_id = mk.consumer_id')
            ->field('weight.id, weight.weight, weight.consumer_id consumerId')
            ->select();

        $result = [];
        if (!empty($data)) {
            foreach ($data as $item => $value) {
                $result[$value['consumerId']] = $value['weight'];
            }
        }

        return $result;
    }


    public function getLoseWeightReportList($where, $page, $pageSize)
    {
        return Db::table('t_lose_weight_report')
            ->alias('report')
            ->join('t_wx_consumer_info consumerInfo', 'report.`consumer_id` = consumerInfo.`id`')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.`id` = report.`doctor_id`')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.`department_id`')
            ->join('t_sign_center sign', "sign.target_id = report.id and sign.sign_type = 9 and sign.is_delete = 0 and sign.consumer_id = report.consumer_id", 'left')
            ->where(
                [
                    'report.is_delete' => 0,
                    'outpatient.is_delete' => 0,
                    'outpatient.op_status' => 0
                ]
            )
            ->where($where)
            ->field('
            report.id reportId,
  consumerInfo.id consumerId,
  consumerInfo.real_name realName,
  outpatient.outpatient_name outpatientName,
  doctorInfo.real_name doctorRealName,
  report.create_time createTime,
  report.is_save isSave,
  report.is_print isPrint,
  report.is_send isSend,
  sign.is_sign isSign,
  sign.id signId')
            ->order('report.create_time desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }
}
