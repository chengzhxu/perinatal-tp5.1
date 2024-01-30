<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/31 13:42
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;

use app\utils\Constant;
use think\Db;

class MyModel
{

    public function getSignStatus($consumerId)
    {
        return Db::table('t_sign_center')
            ->where(
                [
                    'consumer_id' => $consumerId,
                    'is_sign' => 0,
                    'is_delete' => 0
                ]
            )
            ->field('sign_type signType, is_sign isSign')
            ->group('consumer_id, sign_type')
            ->select();
    }

    public function reportState($consumerId, $birthId)
    {

        $pregnancy = Constant::PREGNANCY_STATE;
        $consumerSql = " consumer_id = {$consumerId} AND delivery_id = {$birthId} ";

        return Db::query("
        select 
        (SELECT COUNT(1) FROM t_log_intervention intervention WHERE {$consumerSql} AND intervention.pregnancy_state = '{$pregnancy[1]}' AND intervention.is_send = 1 AND intervention.is_delete = 0 and intervention.extra_type = 0) gdm,
  (SELECT COUNT(1) FROM t_log_intervention intervention WHERE {$consumerSql} AND intervention.pregnancy_state = '{$pregnancy[0]}' AND intervention.is_send = 1 AND intervention.is_delete = 0) pregnancyEvaluation,
  ifnull((SELECT is_send FROM t_risk_screening_result WHERE {$consumerSql} AND is_delete = 0 ), 0) risk,
  (SELECT COUNT(1) FROM t_ffq_questionnaire_result ffq WHERE {$consumerSql} AND ffq.pregnancy_state = '{$pregnancy[1]}' AND ffq.is_send = 1 AND ffq.is_delete = 0) ffq,
  (SELECT COUNT(1) FROM t_ffq_questionnaire_result ffq WHERE {$consumerSql} AND ffq.pregnancy_state = '{$pregnancy[0]}' AND ffq.is_send = 1 AND ffq.is_delete = 0) pregnancyFfq,
  (SELECT COUNT(1) FROM t_food_accurate accurate WHERE {$consumerSql} AND accurate.is_delete = 0 AND accurate.is_send = 1 AND accurate.channel_type = 0) accurate,
  (SELECT COUNT(1) FROM t_food_accurate accurate WHERE {$consumerSql} AND accurate.is_delete = 0 AND accurate.is_send = 1 AND accurate.channel_type = 1) gdmAccurate,
  (SELECT COUNT(1) FROM t_weight_report weight WHERE {$consumerSql} AND weight.is_delete = 0 AND weight.is_send = 1) weight,
  (SELECT COUNT(1) FROM t_blood_report blood WHERE {$consumerSql} AND blood.is_delete = 0 AND blood.is_send = 1) bloodReport,
  (SELECT COUNT(1) FROM t_log_intervention intervention WHERE {$consumerSql} AND intervention.pregnancy_state = '{$pregnancy[1]}' AND intervention.is_send = 1 AND intervention.is_delete = 0 and intervention.extra_type = 1) dietaryGuidanceReport,
  (SELECT COUNT(1) FROM t_lose_weight_report loseWeight WHERE {$consumerSql} AND blood.is_delete = 0 AND blood.is_send = 1) loseWeight,
        ");

    }
}