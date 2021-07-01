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



    public function handle($consumerId, $pregnancyState, $reportType, $targetId = null)
    {

        $now = date('Y-m-d', time());
        $weiXin = new Weixin();

        // $first 为null 则表示gdm为完成
        $first = $weiXin->queryCommon('t_consumer_report_record', ['consumer_id' => $consumerId, 'pregnancy_state' => $pregnancyState, 'is_delete' => 0], 'first_record firstRecord');

        $flag = $this->isFirst($consumerId, $pregnancyState);

        if (empty($first) && $flag) {
            $weiXin->insertCommon('t_consumer_report_record',
                [
                    'consumer_id' => $consumerId,
                    'pregnancy_state' => $pregnancyState,
                    'report_type' => $reportType,
                    'first_record' => $now
                ]);
        }

        if (empty($first) || $first['firstRecord'] == $now) {
            $weiXin->insertCommon('t_consumer_report_analyze',
                [
                    'consumer_id' => $consumerId,
                    'pregnancy_state' => $pregnancyState,
                    'report_type' => $reportType,
                    'report_date' => $now,
                    'target_id' => $targetId
                ]);
        } /*else {
            if ($first['reportDate'] == $now) {
                switch ($reportType) {
                    case 'gdm' :

                        break;

                    case 'ffq' :

                        break;

                    case 'risk' :
                        break;
                }
            }
        }*/
    }

    public function cancel($consumerId, $pregnancyState, $reportType, $targetId = null)
    {

        $weiXin = new Weixin();
        $where = [
            'consumer_id' => $consumerId,
            'pregnancy_state' => $pregnancyState,
            'report_type' => $reportType,
            'is_delete' => 0
        ];

        ($targetId != null && $where['target_id'] = $targetId);

        $analyze = $weiXin->queryCommon('t_consumer_report_analyze', $where, 'report_date reportDate');
        if (!empty($analyze) && $analyze['reportDate'] == date('Y-m-d', time())) {
            $weiXin->updateCommon('t_consumer_report_analyze', $where, ['is_delete' => 1]);

            $count = $weiXin->countCommon('t_consumer_report_analyze', ['consumer_id' => $consumerId, 'pregnancy_state' => $pregnancyState, 'is_delete' => 0]);
            if ($count == 0) {
                $weiXin->updateCommon('t_consumer_report_record', ['consumer_id' => $consumerId, 'pregnancy_state' => $pregnancyState, 'is_delete' => 0], ['is_delete' => 1]);
            }
        }
    }

    public function have($consumerId, $pregnancyState, $reportType, $targetId = null)
    {
        $weiXin = new Weixin();
        $where = [
            'consumer_id' => $consumerId,
            'pregnancy_state' => $pregnancyState,
            'report_type' => $reportType
        ];

        ($targetId != null && $where['target_id'] = $targetId);

        $weiXin->updateCommon('t_consumer_report_analyze', $where, ['is_have' => 1]);
    }

    public function isFirst($consumerId, $pregnancyState)
    {
        $flag = false;
        $now = date('Y-m-d', time());

        $questionnaireModel = new QuestionnaireModel();
        $weiXin = new Weixin();

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);

        $pregnancy = $questionnaireModel->getGroupFfq($consumerId, ['state' => 1]);

        if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {
            $gdm = $weiXin->queryCommon('t_answer', ['consumer_id' => $consumerId, 'is_delete' => 0], 'create_time createTime');
            if (!((!empty($gdm) && date('Y-m-d', strtotime($gdm['createTime'])) == $now && $consumerInfo['isEvaluation'] == 1) || empty($gdm))) {
                return $flag;
            }

            $risk = $weiXin->queryCommon('t_risk_screening_result', ['consumer_id' => $consumerId, 'is_delete' => 0], 'update_time updateTime, is_send isSend');
            if (!(empty($risk) || (!empty($risk) && date('Y-m-d', strtotime($risk['updateTime'])) == $now && $risk['isSend'] == 0))) {
                return $flag;
            }

            $ffqStatus = isset($pregnancy[Constant::PREGNANCY_STATE[1]]) ? $pregnancy[Constant::PREGNANCY_STATE[1]] === 0 ? 0 : 1 : 0;
            if ($ffqStatus == 0) {
                return true;
            } else {
                return $flag;
            }
        }

        if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {
            $gdm = $weiXin->queryCommon('t_pregnancy_screening_result', ['consumer_id' => $consumerId, 'is_delete' => 0], 'create_time createTime');
            if (!((!empty($gdm) && date('Y-m-d', strtotime($gdm['createTime'])) == $now && $consumerInfo['pregnancyEvaluation'] == 1) || empty($gdm))) {
                return $flag;
            }

            $ffqStatus = isset($pregnancy[Constant::PREGNANCY_STATE[0]]) ? $pregnancy[Constant::PREGNANCY_STATE[0]] === 0 ? 0 : 1 : 0;
            if ($ffqStatus == 0) {
                return true;
            } else {
                return $flag;
            }
        }

    }
}