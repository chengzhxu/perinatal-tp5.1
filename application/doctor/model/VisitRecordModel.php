<?php

namespace app\doctor\model;

use app\utils\Constant;
use think\Db;
use think\Model;

class VisitRecordModel extends Model
{

    // 用户复诊记录
    protected $table = 't_consumer_visit_record';

    private static $instance;

    static function getInstance()
    {
        if (FALSE == (self::$instance instanceof self)) {
            self::$instance = new self();
        }

        return self::$instance;
    }


    /**
     * GDM
     */
    public function getInterventionList(array $params, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $where    = [
            'consumer_id' => $params['consumerId'],
            'delivery_id' => $birthId,
            'is_delete'   => 0
        ];
        $gdmField = ["id", "create_time as createTime", "current_group as groupLabel", "extra_type as extraType", "is_send as isSend"];

        return Db::name('t_log_intervention')
            ->where($where)->field($gdmField)
            ->order('id desc')
            ->select();
    }


    /**
     * 高危筛查
     */
    public function getRiskList(array $params, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $where = [
            'consumer_id' => $params['consumerId'],
            'delivery_id' => $birthId,
            'is_delete'   => 0,
            'is_audio'    => 0
        ];

        $riskField = ["id", "create_time as createTime", "group_label as groupLabel", "is_send as isSend"];

        return Db::name('t_risk_screening_result')
            ->where($where)->field($riskField)
            ->order('id desc')
            ->select();
    }

    /**
     * FFQ
     */
    public function getFfqList(array $params, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $where = [
            'consumer_id' => $params['consumerId'],
            'delivery_id' => $birthId,
            'is_delete'   => 0,
        ];

        $riskField = ["id", "create_time as createTime", "operation_token as operationToken", "is_send as isSend"];

        return Db::name('t_ffq_questionnaire_result')
            ->where($where)->field($riskField)
            ->select();
    }


    /**
     * 膳食
     */
    public function getFoodList(array $params, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $where = [
            'consumer_id' => $params['consumerId'],
            'delivery_id' => $birthId,
            'is_delete'   => 0,
        ];

        $riskField = ["id", "create_time as createTime", "channel_type as channelType", "is_send as isSend"];

        return Db::name('t_food_accurate')
            ->where($where)->field($riskField)
            ->select();
    }


    /**
     * 体重
     */
    public function getWeightList(array $params, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $where = [
            'consumer_id' => $params['consumerId'],
            'delivery_id' => $birthId,
            'is_delete'   => 0,
        ];

        $riskField = ["id", "record_date as recordDate", "create_time as createTime", "is_send as isSend"];

        return Db::name('t_weight_report')
            ->where($where)->field($riskField)
            ->select();
    }


    /**
     * 血糖预防报告
     */
    public function getBloodList(array $params, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $where = [
            'consumer_id' => $params['consumerId'],
            'delivery_id' => $birthId,
            'is_delete'   => 0,
        ];

        $riskField = ["id", "record_date as recordDate", "create_time as createTime", "is_send as isSend"];

        return Db::name('t_blood_report')
            ->where($where)->field($riskField)
            ->select();
    }


    public function countVisitNum($relOutpatient, $date)
    {
        $where = [
            ['rel_outpatient_id', '=', $relOutpatient],
            ['is_delete', '=', 0],
            ['visit_time', 'like', $date . '%']
        ];
        $res   = Db::table($this->table)->where($where)->field('count(DISTINCT(consumer_id)) num')->find();

        return $res ? $res['num'] : 0;
    }

    public function countUnVisitNum($relOutpatient, $date)
    {
        $where = [
            ['rel_outpatient_id', '=', $relOutpatient],
            ['is_delete', '=', 0],
            ['visit_time', 'like', $date . '%']
        ];

        $consumerArr = Db::table($this->table)->where($where)
            ->field('consumer_id')
            ->group('consumer_id')
            ->select();
        $visitIdArr  = array_column($consumerArr, 'consumer_id');

        if ( !$visitIdArr) return 0;

        $visitWhere[] = ['consumer_id', 'in', $visitIdArr];

        return (new VisitModel())->countNum($relOutpatient, $date, '%Y-%m-%d', $visitWhere);
    }
}