<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/10/13 11:55
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;

use think\Db;

class AccurateMethodModel
{

    public function getAccurateReportList($consumerId, $prefix, $where, $page, $pageSize, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_food_accurate')
            ->alias('accurate')
            ->join('t_wx_consumer_info consumerInfo', 'accurate.consumer_id = consumerInfo.id and accurate.is_delete = 0')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = accurate.saver and accurate.is_delete = 0', 'left')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0', 'left')
            ->join('t_sign_center sign', "sign.target_id = accurate.id and sign.sign_type = 6 and sign.is_delete = 0", 'left')
            ->field("consumerInfo.real_name realName, outpatient.outpatient_name outpatientName, doctorInfo.real_name doctorRealName, concat('{$prefix}', CASE WHEN accurate.`report_start_date` = accurate.`report_end_date` THEN DATE_FORMAT(accurate.report_start_date, '%Y/%m/%d') ELSE CONCAT(DATE_FORMAT(accurate.report_start_date, '%Y/%m/%d'), '~', DATE_FORMAT(accurate.report_end_date, '%Y/%m/%d')) END ) recordName, DATE_FORMAT(accurate.create_time, '%Y/%m/%d') createTime, accurate.id reportId,
            accurate.is_send isSend, accurate.is_save isSave, accurate.is_print isPrint, edition_record editionRecord, sign.is_sign isSign, sign.id signId")
            ->where(
                [
                    'consumerInfo.id'      => $consumerId,
                    'accurate.delivery_id' => $birthId
                ]
            )
            ->where($where)
            ->order('accurate.id desc')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function queryContinuousDate($consumerId, $date, $birthId = '')
    {
        if( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_kcal_summary')
            ->where(
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId
                ]
            )
            ->whereRaw('((breakfast_kcal IS NOT NULL AND lunch_kcal IS NOT NULL) OR (breakfast_kcal IS NOT NULL AND dinner_kcal IS NOT NULL) OR (lunch_kcal IS NOT NULL AND dinner_kcal IS NOT NULL))')
            ->whereRaw("DATE_FORMAT(record_date, '%Y-%m') = '$date'")
            ->order('record_date DESC')
            ->field('record_date recordDate')
            ->select();
    }

    public function queryRecordDate($consumerId, $birthId = '')
    {
        if( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::query("
        
        SELECT DISTINCT 
  a.`record_date` recordDate 
FROM
  (SELECT DISTINCT 
    `record_date` 
  FROM
    t_user_kcal_summary 
  WHERE (
      total_kcal IS NOT NULL 
      AND total_kcal != 0
    ) 
    AND consumer_id = $consumerId 
    AND delivery_id = $birthId 
    AND is_delete = 0 
  UNION
  ALL 
  SELECT DISTINCT 
    `record_date` 
  FROM
    t_user_record_result 
  WHERE `record_type` = 3007 
    AND consumer_id = $consumerId 
    AND delivery_id = $birthId 
    AND is_delete = 0 
    AND op_status = 0) a 
    
 ORDER BY a.record_date DESC
 LIMIT 60;
        
        ");
    }

    public function queryRecordDateMonth($consumerId, $recordDate, $birthId = '')
    {
        if( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        return Db::query("
        
        SELECT DISTINCT 
  a.`record_date` recordDate 
FROM
  (SELECT DISTINCT 
    `record_date` 
  FROM
    t_user_kcal_summary 
  WHERE (
      total_kcal IS NOT NULL 
      AND total_kcal != 0
    ) 
    AND DATE_FORMAT(record_date, '%Y-%m') = '$recordDate' 
    AND consumer_id = $consumerId 
    AND delivery_id = $birthId 
    AND is_delete = 0 
  UNION
  ALL 
  SELECT DISTINCT 
    `record_date` 
  FROM
    t_user_record_result 
  WHERE `record_type` = 3007 
    AND consumer_id = $consumerId 
    AND delivery_id = $birthId 
    AND DATE_FORMAT(record_date, '%Y-%m') = '$recordDate' 
    AND is_delete = 0 
    AND op_status = 0) a 
    
 ORDER BY a.record_date DESC
 LIMIT 60;
        
        ");
    }

    public function getAccurateList($hospitalId, $outpatientId, $where, $row, $page, $pageSize)
    {
        $sql = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_log_accurate accurate', 'consumerInfo.`id` = accurate.`consumer_id`')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.`user_type` = 2')
            ->whereRaw("attention.attention_source = (SELECT id FROM t_hospital_outpatient WHERE hospital_id = $hospitalId AND outpatient_id = $outpatientId AND is_delete = 0 AND op_status = 0 )")
            ->where(
                [
                    'attention.source_type'  => 3,
                    'consumerInfo.is_delete' => 0,
                    'attention.is_delete'    => 0,
                ]
            )
            ->where($where)
            ->field('
                    DISTINCT
                    consumerInfo.`real_name`  realName,
            consumerInfo.`birth_date` birthDate,
            consumerInfo.`last_menstrual` lastMenstrual,
            MAX(accurate.`operate_time`) operateTime,
            consumerInfo.`id` consumerId,
            consumerInfo.height,
            consumerInfo.pregnancy_weight pregnancyWeight
            ')
            ->order("operateTime desc")
            ->group("consumerInfo.`real_name`, consumerInfo.`birth_date`, consumerInfo.`last_menstrual`, consumerInfo.`id`, consumerInfo.height, consumerInfo.pregnancy_weight")
            ->buildSql();

        return Db::table($sql)
            ->alias('res')
            ->where($row)
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function countAccurateList($hospitalId, $outpatientId, $where, $row)
    {
        $sql = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_log_accurate accurate', 'consumerInfo.`id` = accurate.`consumer_id`')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.`user_type` = 2')
            ->whereRaw("attention.attention_source = (SELECT id FROM t_hospital_outpatient WHERE hospital_id = $hospitalId AND outpatient_id = $outpatientId AND is_delete = 0 AND op_status = 0 )")
            ->where(
                [
                    'attention.source_type'  => 3,
                    'consumerInfo.is_delete' => 0,
                    'attention.is_delete'    => 0,
                ]
            )
            ->where($where)
            ->field('consumerInfo.`id`, MAX(accurate.`operate_time`) operateTime')
            ->group('consumerInfo.`id`')
            ->buildSql();

        return Db::table($sql)
            ->alias('res')
            ->where($row)
            ->field('
                    count(res.`id`) count
            ')
            ->select();
    }

    public function getLastLifeSport($consumerId, $birthId)
    {

        return Db::table('t_standard_record_info')
            ->whereRaw("operation_token = (SELECT operation_token FROM t_standard_record 
            WHERE consumer_id = $consumerId AND delivery_id = $birthId AND is_delete = 0 ORDER BY id desc LIMIT 1)")
            ->where(
                [
                    'is_delete' => 0
                ]
            )
            ->field('operation_token operationToken, record_type recordType, question_code `code`, answer')
            ->select();
    }
}