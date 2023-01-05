<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2021/4/3
 * Time: 19:41
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\QuestionRepo;

class RiskScreeningService
{

    /**
     * 方法描述 获取报告答案列表
     *
     * @param $consumerId
     * @name time
     * @return array
     * @author   zhd
     * @date 2021-04-03 19:43:30
     */
    public function getAnswerList($consumerId, $flag = 0, $birthId = '')
    {
        $answers = AnswerRepo::getConsumerAnswers($consumerId, ['question_code' => 'questionCode', 'answer'], $flag, $birthId);

        if (empty($answers) && $flag != 1) {
            $answers = AnswerRepo::getConsumerAnswers($consumerId,
                ['question_code' => 'questionCode', 'answer'], 1, $birthId);
        }

        $questionCodes = QuestionRepo::getQuestionCodes();

        $answers = array_filter($answers, function ($item) use ($questionCodes) {
            return in_array($item['questionCode'], $questionCodes);
        });
        $answers = array_values($answers);

        return $answers;
    }

    public function earlyOverWeight($lastMenstrual, $lastWeight, $nowWeight)
    {

        if ($lastWeight == '') {
            return 0;
        }

        $week = getGestationalWeek($lastMenstrual, date('Y-m-d', time()));

        if ($week == 'early' && $lastWeight - $nowWeight > 2) {
            return 1;
        }

        return 0;
    }

    public function insertRiskIllness($consumerId, $feature, $birthId = '')
    {

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if ( !empty($feature)) {
            $weiXin = new Weixin();
            $weiXin->updateCommon('t_risk_screening_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], ['is_delete' => 1]);

            $insert = [];
            foreach ($feature as $item => $value) {
                array_push($insert, ['illness' => $value, 'consumer_id' => $consumerId, 'delivery_id' => $birthId]);
            }

            $weiXin->insertAllCommon('t_risk_screening_illness', $insert);
        }

    }
}