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

    public function queryContinuousDate($consumerId)
    {

        return Db::name('t_user_kcal_summary')
            ->where(
                [
                    'consumer_id' => $consumerId
                ]
            )
            ->whereRaw('((breakfast_kcal IS NOT NULL AND lunch_kcal IS NOT NULL) OR (breakfast_kcal IS NOT NULL AND dinner_kcal IS NOT NULL) OR (lunch_kcal IS NOT NULL AND dinner_kcal IS NOT NULL))')
            ->order('record_date DESC')
            ->field('record_date recordDate')
            ->limit(3)
            ->select();
    }

}