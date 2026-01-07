<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/6/29 13:40
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\QuestionnaireModel;
use app\doctor\model\InterventionModel;
use app\utils\Constant;

class ReportAnalyzeService
{


    public function handle($consumerId, $pregnancyState, $reportType, $targetId = NULL, $birthId = '')
    {

        $now    = date('Y-m-d', time());
        $weiXin = new Weixin();

        $flag = FALSE;
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        // $first 为null 则表示gdm为完成
        $where = [
            'consumer_id'     => $consumerId,
            'delivery_id'     => $birthId,
            'pregnancy_state' => $pregnancyState,
            'is_delete'       => 0
        ];
        $first = $weiXin->queryCommon('t_consumer_report_record', $where, 'first_record firstRecord');

        if (empty($first)) {
            $flag = $this->isFirst($consumerId, $pregnancyState, $reportType);
            if ($flag) {
                $weiXin->insertCommon('t_consumer_report_record',
                    [
                        'consumer_id'     => $consumerId,
                        'delivery_id'     => findConsumerLastDeliveryId($consumerId),
                        'pregnancy_state' => $pregnancyState,
                        'report_type'     => $reportType,
                        'first_record'    => $now
                    ]);
                $flag = TRUE;
            }
        }

        if (( !empty($first) && $first['firstRecord'] == $now) || $flag) {
            $weiXin->insertCommon('t_consumer_report_analyze',
                [
                    'consumer_id'     => $consumerId,
                    'delivery_id'     => findConsumerLastDeliveryId($consumerId),
                    'pregnancy_state' => $pregnancyState,
                    'report_type'     => $reportType,
                    'report_date'     => $now,
                    'target_id'       => $targetId,
                    'report_name'     => Constant::REPORT_MAPPING[$pregnancyState][$reportType]
                ]);
        }
    }

    public function cancel($consumerId, $pregnancyState, $reportType, $targetId = NULL, $birthId = '')
    {

        $weiXin = new Weixin();
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $where = [
            'consumer_id'     => $consumerId,
            'delivery_id'     => $birthId,
            'pregnancy_state' => $pregnancyState,
            'report_type'     => $reportType,
            'is_delete'       => 0
        ];

        ($targetId != NULL && $where['target_id'] = $targetId);

        $analyze = $weiXin->queryCommon('t_consumer_report_analyze', $where, 'report_date reportDate');
        if ( !empty($analyze) && $analyze['reportDate'] == date('Y-m-d', time())) {
            $weiXin->updateCommon('t_consumer_report_analyze', $where, ['is_delete' => 1]);

            $cWhere = [
                'consumer_id'     => $consumerId,
                'delivery_id'     => findConsumerLastDeliveryId($consumerId),
                'pregnancy_state' => $pregnancyState,
                'is_delete'       => 0
            ];
            $count  = $weiXin->countCommon('t_consumer_report_analyze', $cWhere);
            if ($count == 0) {
                $weiXin->updateCommon('t_consumer_report_record', $cWhere, ['is_delete' => 1]);
            }
        }
    }

    public function have($consumerId, $pregnancyState, $reportType, $targetId = NULL)
    {
        $weiXin = new Weixin();
        $where  = [
            'consumer_id'     => $consumerId,
            'delivery_id'     => findConsumerLastDeliveryId($consumerId),
            'pregnancy_state' => $pregnancyState,
            'report_type'     => $reportType,
            'is_delete'       => 0
        ];

        ($targetId != NULL && $where['target_id'] = $targetId);

        $weiXin->updateCommon('t_consumer_report_analyze', $where, ['is_have' => 1]);
    }

    public function isFirst($consumerId, $pregnancyState, $reportType)
    {
        $flag = FALSE;

        $questionnaireModel = new QuestionnaireModel();
        $weiXin             = new Weixin();

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);

        $pregnancy = $questionnaireModel->getGroupFfq($consumerId, ['state' => 1]);
        if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {

            $riskWhere = [
                'consumer_id' => $consumerId,
                'delivery_id' => findConsumerLastDeliveryId($consumerId),
                'is_delete'   => 0
            ];
            $risk      = $weiXin->countCommon('t_risk_screening_result', $riskWhere);
            if ($reportType == 'ffq' && $pregnancy[Constant::PREGNANCY_STATE[1]] == 1 && $consumerInfo['isEvaluation'] == 0 && $risk == 0) {
                return TRUE;
            }

            if ($reportType == 'gdm' && ( !isset($pregnancy[Constant::PREGNANCY_STATE[1]]) || (isset($pregnancy[Constant::PREGNANCY_STATE[1]]) && $pregnancy[Constant::PREGNANCY_STATE[1]] == 0)) && $risk == 0) {
                return TRUE;
            }

            if ($reportType == 'risk' && ( !isset($pregnancy[Constant::PREGNANCY_STATE[1]]) || (isset($pregnancy[Constant::PREGNANCY_STATE[1]]) && $pregnancy[Constant::PREGNANCY_STATE[1]] == 0)) && $risk == 1) {
                return TRUE;
            }

            return $flag;
        }

        if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {
            if ($reportType == 'ffq' && $consumerInfo['pregnancyEvaluation'] == 0) {
                return TRUE;
            }

            if ($reportType == 'gdm' && ( !isset($pregnancy[Constant::PREGNANCY_STATE[0]]) || (isset($pregnancy[Constant::PREGNANCY_STATE[0]]) && $pregnancy[Constant::PREGNANCY_STATE[0]] == 0))) {
                return TRUE;
            }

            return $flag;
        }

    }
}