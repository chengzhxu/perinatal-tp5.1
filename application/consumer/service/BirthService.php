<?php

namespace app\consumer\service;

use app\common\logic\redis\RedisManager;
use app\common\model\Weixin;
use app\utils\Constant;
use think\Db;
use think\facade\Log;

class BirthService
{
    /**
     * 用户胎次 init
     */
    public function initConsumerBirth($consumerId, $pregnancyState = NULL, $lastMenstrual = NULL, $model = NULL)
    {
        if ( !$consumerId) return FALSE;
        try {
            $redis    = RedisManager::getRedisConn();
            $redisKey = sprintf(Constant::REDIS_CONSUMER_INIT_DELIVERY, $consumerId);
            if ($redis->get($redisKey)) return TRUE;

            Db::startTrans();

            if ( !$model) $model = new Weixin();
            $consumerTable = 't_wx_consumer_info';
            $deliveryTable = 't_delivery_result';

            //判断是否已操作
            $checkWhere = [
                ['consumer_id', '=', $consumerId],
                ['delivery_id', '>', 0]
            ];
            if ( !$model->queryCommon('t_answer', $checkWhere, 'id')) {
//                if ( !$pregnancyState || !$lastMenstrual) {
                $consumer           = $model->queryCommon($consumerTable, ['id' => $consumerId],
                    'id, last_menstrual, pregnancy_state, births, registration_number, pregnancy_weight, group_label, perfect_status');
                $pregnancyState     = $consumer['pregnancy_state'];
                $lastMenstrual      = $consumer['last_menstrual'];
                $registrationNumber = $consumer['registration_number'];
                $pregnancyWeight    = $consumer['pregnancy_weight'];
                $groupLabel         = $consumer['group_label'];
                $births             = $consumer['births'];
                $perfectStatus      = $consumer['perfect_status'];
//                }

                $deliveryWhere    = [
                    'consumer_id' => $consumerId,
                    'is_delete'   => 0
                ];
                $lastDeliveryDate = '';
                $lastDeliveryId   = 0;
                $deliveryRes      = $model->queryCommonsOrder($deliveryTable, $deliveryWhere,
                    'id, delivery_time, is_born, delivery_result', 'delivery_time desc');
                foreach ($deliveryRes as $d) {
                    $this->rewriteConsumerData($consumerId, $d['id'], $d['delivery_time']);

                    if ($d['is_born'] && !$d['delivery_result']) {
                        $model->updateCommon($deliveryTable, ['id' => $d['id']], ['delivery_result' => 1]);
                    }
                    if ( !$lastDeliveryDate) {
                        $lastDeliveryId   = $d['id'];
                        $lastDeliveryDate = $d['delivery_time'];
                    }
                }

                if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {              //孕期
                    $deliveryWhere['is_born'] = 0;
                    $deliveryBron             = $model->queryCommon($deliveryTable, $deliveryWhere, 'id');
                    if ($perfectStatus && ( !$lastDeliveryDate || $lastDeliveryDate < $lastMenstrual) && !$deliveryBron) {             //添加新的胎次记录
                        $deItem     = [
                            'consumer_id'         => $consumerId,
                            'is_born'             => 0,
                            'pregnancy_date'      => $lastMenstrual,
                            'births'              => $births,
                            'registration_number' => $registrationNumber,
                            'pregnancy_weight'    => $pregnancyWeight,
                            'group_label'         => $groupLabel,
                        ];
                        $deliveryId = $model->insertCommon($deliveryTable, $deItem);
                        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode(['insertDeliveryData' => $deItem], JSON_UNESCAPED_UNICODE), 'log');
                        if ($deliveryId) $this->rewriteConsumerData($consumerId, $deliveryId, date('Y-m-d H:i:s'), TRUE);
                    } else if ($lastDeliveryId) {                          //拆分胎次记录
                        $this->rewriteConsumerData($consumerId, $lastDeliveryId, date('Y-m-d H:i:s'), TRUE);
                    }
                }
            }

            (new ReportCollectService())->collectReportByConsumer($consumerId);

            $redis->set($redisKey, 1);
            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return FALSE;
        }

        return TRUE;
    }

    /**
     * 更新用户数据表（按胎次）
     */
    private function rewriteConsumerData($consumerId = 0, $birthId = 0, $gapDate = '', $isZero = FALSE)
    {
        try {
            if ( !$consumerId || !$birthId || !$gapDate) return FALSE;

            $tabArr = $this->choseTable();

            $model = new Weixin();
            $where = [
                ['consumer_id', '=', $consumerId],
                ['create_time', '<=', $gapDate]
            ];
            if ($isZero) $where[] = ['delivery_id', '=', 0];
            $set = ['delivery_id' => $birthId];
            foreach ($tabArr as $row) {
                $model->updateCommon($row['tab'], $where, $set);
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }


    /**
     * 清空胎次数据
     */
    public function emptyConsumerBirths($consumerId = 0)
    {
        try {
            $tabArr = $this->choseTable();
            $model  = new Weixin();

            foreach ($tabArr as $row) {
                $tabName = $row['tab'];

                $sql = " update {$tabName} set delivery_id = 0 where id > 0 ";
                if ($consumerId) $sql .= " and consumer_id = {$consumerId} ";

                $model->queryBySql($sql);
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return $e->getMessage();
        }

        return 'success';
    }

    private function choseTable()
    {
        return [
            ['tab' => 't_answer', 'gapCol' => ''],
            ['tab' => 't_answer_log', 'gapCol' => ''],
            ['tab' => 't_biochemical_results', 'gapCol' => ''],
            ['tab' => 't_blood_report', 'gapCol' => ''],
            ['tab' => 't_blood_report_detail', 'gapCol' => ''],
            ['tab' => 't_blood_sugar_statistic', 'gapCol' => ''],
            ['tab' => 't_clinical_diagnose', 'gapCol' => ''],
            ['tab' => 't_consumer_blood_pressure_record', 'gapCol' => ''],
            ['tab' => 't_consumer_evaluation_result', 'gapCol' => ''],
            ['tab' => 't_consumer_illness', 'gapCol' => ''],
            ['tab' => 't_consumer_pregnancy_weight', 'gapCol' => ''],
            ['tab' => 't_consumer_report_analyze', 'gapCol' => ''],
            ['tab' => 't_consumer_report_record', 'gapCol' => ''],
            ['tab' => 't_consumer_warning', 'gapCol' => ''],
            ['tab' => 't_consumer_weight', 'gapCol' => ''],
            ['tab' => 't_doctor_operation_record', 'gapCol' => ''],
            ['tab' => 't_ffq_questionnaire_answer', 'gapCol' => ''],
            ['tab' => 't_ffq_questionnaire_result', 'gapCol' => ''],
            ['tab' => 't_food_accurate', 'gapCol' => ''],
            ['tab' => 't_hospital_store_click_log', 'gapCol' => ''],
            ['tab' => 't_log_accurate', 'gapCol' => ''],
            ['tab' => 't_log_blood_sugar', 'gapCol' => ''],
            ['tab' => 't_log_choose_food', 'gapCol' => ''],
            ['tab' => 't_log_choose_medicine', 'gapCol' => ''],
            ['tab' => 't_log_consumer_warning', 'gapCol' => ''],
            ['tab' => 't_log_evaluation_reject', 'gapCol' => ''],
            ['tab' => 't_log_group', 'gapCol' => ''],
            ['tab' => 't_log_intervention', 'gapCol' => ''],
            ['tab' => 't_log_print', 'gapCol' => ''],
            ['tab' => 't_log_warning_push', 'gapCol' => ''],
            ['tab' => 't_log_weight_doctor_operate', 'gapCol' => ''],
            ['tab' => 't_message_center', 'gapCol' => ''],
            ['tab' => 't_pregnancy_screening_result', 'gapCol' => ''],
            ['tab' => 't_risk_screening_answer', 'gapCol' => ''],
            ['tab' => 't_risk_screening_illness', 'gapCol' => ''],
            ['tab' => 't_risk_screening_result', 'gapCol' => ''],
            ['tab' => 't_screening_standard_record', 'gapCol' => ''],
            ['tab' => 't_standard_record', 'gapCol' => ''],
            ['tab' => 't_standard_record_info', 'gapCol' => ''],
            ['tab' => 't_user_kcal_summary', 'gapCol' => ''],
            ['tab' => 't_user_record_result', 'gapCol' => ''],
            ['tab' => 't_weight_report', 'gapCol' => ''],
            ['tab' => 't_consumer_visit', 'gapCol' => ''],
            ['tab' => 't_consumer_visit_record', 'gapCol' => ''],
            ['tab' => 't_log_send', 'gapCol' => ''],
            ['tab' => 't_log_view', 'gapCol' => ''],
            ['tab' => 't_log_evaluation_time', 'gapCol' => ''],
            ['tab' => 't_pregnant_teach_consumer_custom', 'gapCol' => ''],
            ['tab' => 't_pregnant_teach_print', 'gapCol' => ''],
        ];
    }

    /**
     * 怀孕 - 更新为孕期
     */
    public function toPregnancy($consumerId, $deliveryId)
    {
        if ( !$consumerId || !$deliveryId) return FALSE;

        $model  = new Weixin();
        $tabArr = $this->choseTable();

        $where = ['consumer_id' => $consumerId, 'delivery_id' => 0];
        $set   = ['delivery_id' => $deliveryId];
        foreach ($tabArr as $row) {
            $model->updateCommon($row['tab'], $where, $set);
        }

        $model->updateCommon('t_common_consumer_report', $where, $set);
    }


    public function fetchConsumerSurplusBirth()
    {
        try {
            $tabArr = $this->choseTable();
            $drTab  = 't_delivery_result';
            $model  = new Weixin();

            $sql = "select consumer_id, pregnancy_date, count(*) c from t_delivery_result 
                        where  is_delete = 0
                        GROUP BY consumer_id,pregnancy_date 
                        HAVING c > 1
                        order by c desc";

            $res = $model->queryBySql($sql);
            foreach ($res as $r) {
                $drWhere = ['consumer_id' => $r['consumer_id']];
                $drArr   = $model->queryCommonsOrder($drTab, $drWhere, 'id', 'id desc');
                $useId   = 0;
                foreach ($drArr as $d) {
                    foreach ($tabArr as $t) {
                        $daObj = $model->queryCommonOrder($t['tab'], ['delivery_id' => $d['id']], 'id', 'id asc');
                        if ($daObj) {
                            $useId = $d['id'];
                            break;
                        }
                    }
                    if ($useId) break;
                }
                if ( !$useId && $drArr) $useId = $drArr[0]['id'];

                if ($useId) {
                    $uSql = "update " . $drTab . " set is_delete = 1 where consumer_id = " . $r['consumer_id'] . " and id <> " . $useId;
                    $model->queryBySql($uSql);
                }
            }

            return 'success';

        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return $e->getMessage();
        }
    }
}