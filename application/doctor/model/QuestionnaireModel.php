<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/27 14:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class QuestionnaireModel
{

    public function getNutritionalScreeningList($relOutpatientId, $where, $str, $page, $pageSize)
    {

        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.user_type = 2')
            ->join('t_ffq_questionnaire_result result', 'result.`consumer_id` = consumerInfo.id')
            ->where(
                [
                    'attention.attention_source' => $relOutpatientId,
                    'attention.source_type' => 3,
                    'result.is_delete' => 0,
                    'attention.is_delete' => 0,
                ]
            )
            ->where($where)
            ->whereRaw($str)
            ->group('consumerInfo.id,consumerInfo.birth_date,consumerInfo.last_menstrual')
            ->field('consumerInfo.id consumerId,consumerInfo.birth_date birthDate,consumerInfo.last_menstrual lastMenstrual,consumerInfo.real_name realName, COUNT(DISTINCT result.id) screening,date_format(MAX(result.create_time), "%Y-%m-%d") screeningTime, consumerInfo.height, consumerInfo.pregnancy_weight pregnancyWeight, consumerInfo.registration_number registrationNumber')
            ->order('screeningTime desc, result.id desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function getFfqAndAccurateList($where, $page, $pageSize, $startTimeStr, $endTimeStr, $str)
    {

        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_attention attention', '`attention`.`attention_user` = consumerInfo.id and attention.user_type = 2')
            ->join('t_ffq_questionnaire_result result', 'result.`consumer_id` = `consumerInfo`.`id` AND result.is_delete = 0', 'left')
            ->join('`t_log_accurate` `accurate`', 'consumerInfo.`id` = accurate.`consumer_id` AND accurate.is_delete = 0', 'left')
            ->field('consumerInfo.id consumerId,
  consumerInfo.birth_date birthDate,
  consumerInfo.last_menstrual lastMenstrual,
  consumerInfo.pregnancy_state pregnancyState,
  consumerInfo.real_name realName,
  COUNT(DISTINCT result.id) screening,
  DATE_FORMAT(MAX(IFNULL(result.create_time, accurate.`operate_time`)),"%Y-%m-%d") screeningTime,
  consumerInfo.height,
  consumerInfo.pregnancy_weight pregnancyWeight,
  consumerInfo.registration_number registrationNumber,
  CASE WHEN result.id IS NOT NULL THEN result.id ELSE accurate.id END AS res ')
            ->where($where)
            ->whereRaw($startTimeStr)
            ->whereRaw($endTimeStr)
            ->whereRaw($str)
            ->group('consumerInfo.id')
            ->having('res IS NOT NULL ')
            ->order('screeningTime DESC')
            ->limit(($page - 1) * $pageSize, $pageSize)
            ->select();
    }

    public function countFfqAndAccurateList($where,$startTimeStr, $endTimeStr, $str)
    {

        $sql = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_attention attention', '`attention`.`attention_user` = consumerInfo.id and attention.user_type = 2')
            ->join('t_ffq_questionnaire_result result', 'result.`consumer_id` = `consumerInfo`.`id` AND result.is_delete = 0', 'left')
            ->join('`t_log_accurate` `accurate`', 'consumerInfo.`id` = accurate.`consumer_id` AND accurate.is_delete = 0', 'left')
            ->field('consumerInfo.id consumerId,
  CASE WHEN result.id IS NOT NULL THEN result.id ELSE accurate.id END AS res ')
            ->where($where)
            ->whereRaw($startTimeStr)
            ->whereRaw($endTimeStr)
            ->whereRaw($str)
            ->group('consumerInfo.id')
            ->having('res IS NOT NULL ')
            ->buildSql();

        return Db::table($sql)
            ->alias('res')
            ->field('count(distinct res.consumerId) countNum')
            ->find();
    }

    public function getReportNutrition($operationToken)
    {

        return Db::table('t_ffq_questionnaire_result result')
            ->join('t_ffq_nutrition_record record', 'record.report_id = result.id')
            ->where(
                [
                    'result.is_delete' => 0,
                    'record.is_delete' => 0,
                    'result.operation_token' => $operationToken
                ]
            )
            ->field('record.nutrition_name nutritionName, record.nutrition_type nutritionType, record.brand, record.time_long timeLong, record.dose')
            ->select();
    }
}