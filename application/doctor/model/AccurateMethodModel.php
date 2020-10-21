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

    public function getAccurateReportList($consumerId, $prefix, $where,$page, $pageSize)
    {

        return Db::name('t_food_accurate')
            ->alias('accurate')
            ->join('t_wx_consumer_info consumerInfo', 'accurate.consumer_id = consumerInfo.id and accurate.is_delete = 0')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = accurate.saver and accurate.is_delete = 0', 'left')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0', 'left')
            ->field("consumerInfo.real_name realName, outpatient.outpatient_name outpatientName, doctorInfo.real_name doctorRealName, concat('{$prefix}', CASE WHEN accurate.`report_start_date` = accurate.`report_end_date` THEN DATE_FORMAT(accurate.report_start_date, '%Y/%m/%d') ELSE CONCAT(DATE_FORMAT(accurate.report_start_date, '%Y/%m/%d'), '~', DATE_FORMAT(accurate.report_end_date, '%Y/%m/%d')) END ) recordName, DATE_FORMAT(accurate.create_time, '%Y/%m/%d') createTime, accurate.id reportId,
            accurate.is_send isSend, accurate.is_save isSave, accurate.is_print isPrint")
            ->where(
                [
                    'consumerInfo.id' => $consumerId
                ]
            )
            ->where($where)
            ->order('accurate.id desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function queryContinuousDate($consumerId, $date)
    {

        return Db::name('t_user_kcal_summary')
            ->where(
                [
                    'consumer_id' => $consumerId
                ]
            )
            ->whereRaw('((breakfast_kcal IS NOT NULL AND lunch_kcal IS NOT NULL) OR (breakfast_kcal IS NOT NULL AND dinner_kcal IS NOT NULL) OR (lunch_kcal IS NOT NULL AND dinner_kcal IS NOT NULL))')
            ->whereRaw("DATE_FORMAT(record_date, '%Y-%m') = '$date'")
            ->order('record_date DESC')
            ->field('record_date recordDate')
            ->select();
    }

    public function queryRecordDate($consumerId)
    {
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
    AND is_delete = 0 
  UNION
  ALL 
  SELECT DISTINCT 
    `record_date` 
  FROM
    t_user_record_result 
  WHERE `record_type` = 3007 
    AND consumer_id = $consumerId 
    AND is_delete = 0 
    AND op_status = 0) a 
    
 ORDER BY a.record_date DESC
 LIMIT 60;
        
        ");
    }

    public function queryRecordDateMonth($consumerId, $recordDate)
    {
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
    AND is_delete = 0 
  UNION
  ALL 
  SELECT DISTINCT 
    `record_date` 
  FROM
    t_user_record_result 
  WHERE `record_type` = 3007 
    AND consumer_id = $consumerId 
    AND DATE_FORMAT(record_date, '%Y-%m') = '$recordDate' 
    AND is_delete = 0 
    AND op_status = 0) a 
    
 ORDER BY a.record_date DESC
 LIMIT 60;
        
        ");
    }
}