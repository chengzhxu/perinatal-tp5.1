<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/2 16:57
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;

use think\Db;

class RiskScreeningModel
{

    public function riskScreeningList($row, $where, $relOutpatientId, $page, $pageSize)
    {

        return Db::table('t_risk_screening_result')
            ->alias('result')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id')
            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id and delivery.id = result.delivery_id ')
            ->where(
                [
                    'result.is_delete'           => 0,
                    'result.is_audio'            => 0,
                    'attention.source_type'      => 3,
                    'attention.user_type'        => 2,
                    'attention.is_delete'        => 0,
                    'delivery.is_delete'         => 0,
                    'delivery.is_born'           => 0,
                    'attention.attention_source' => $relOutpatientId,
                ]
            )
            ->where($row)
            ->where($where)
            ->field('
            distinct
            consumerInfo.registration_number registrationNumber,
            consumerInfo.id consumerId,
            consumerInfo.real_name realName,
            consumerInfo.height,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.birth_date birthDate,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_state pregnancyState,
            result.update_time screeningTime,
            result.group_label groupLabel')
            ->order('result.update_time desc')
            ->group('consumerInfo.id')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function countRiskScreeningList($row, $where, $relOutpatientId)
    {

        return Db::table('t_risk_screening_result')
            ->alias('result')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = result.consumer_id')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id')
            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id and delivery.id = result.delivery_id')
            ->where(
                [
                    'result.is_delete'           => 0,
                    'result.is_audio'            => 0,
                    'attention.source_type'      => 3,
                    'attention.user_type'        => 2,
                    'attention.is_delete'        => 0,
                    'delivery.is_delete'         => 0,
                    'delivery.is_born'           => 0,
                    'attention.attention_source' => $relOutpatientId,
                ]
            )
            ->where($row)
            ->where($where)
            ->field('count(distinct consumerInfo.id) total')
            ->select();
    }

    public function getRiskScreeningBirths($consumerId, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $data = Db::table('t_risk_screening_answer')
            ->whereIn('question_code', [4101, 4102, 4103])
            ->where(
                [
                    'is_delete'   => 0,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId
                ]
            )
            ->field('question_code questionCode, answer')
            ->order('question_code')
            ->find();

        if (empty($data)) {
            return 1;
        } else {
            switch ($data['questionCode']) {
                case 4101 :
                    return 1;
                    break;
                case 4102 :
                    return 2;
                    break;
                case 4103 :
                    return 3;
                    break;
                default :
                    return 1;
            }
        }
    }
}