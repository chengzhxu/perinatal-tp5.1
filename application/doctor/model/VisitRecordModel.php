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
        if (false == (self::$instance instanceof self)) {
            self::$instance = new self();
        }

        return self::$instance;
    }


    /**
     * GDM
    */
    public function getInterventionList(array $params){
        $where = [
            'consumer_id' => $params['consumerId'],
            'is_delete' => 0
        ];
        $gdmField = ["id", "create_time as createTime", "current_group as groupLabel"];
        return Db::name('t_log_intervention')
            ->where($where)->field($gdmField)
            ->order('id desc')
            ->select();
    }


    /**
     * 高危筛查
    */
    public function getRiskList(array $params){
        $where = [
            'consumer_id' => $params['consumerId'],
            'is_delete' => 0,
            'is_audio' => 0
        ];

        $riskField = ["id", "create_time as createTime", "group_label as groupLabel"];
        return Db::name('t_risk_screening_result')
            ->where($where)->field($riskField)
            ->order('id desc')
            ->select();
    }

    /**
     * FFQ
     */
    public function getFfqList(array $params){
        $where = [
            'consumer_id' => $params['consumerId'],
            'is_delete' => 0,
        ];

        $riskField = ["id", "create_time as createTime", "operation_token as operationToken"];
        return Db::name('t_ffq_questionnaire_result')
            ->where($where)->field($riskField)
            ->select();
    }


    /**
     * 膳食
     */
    public function getFoodList(array $params){
        $where = [
            'consumer_id' => $params['consumerId'],
            'is_delete' => 0,
        ];

        $riskField = ["id", "create_time as createTime", "current_group as groupLabel"];
        return Db::name('t_food_accurate')
            ->where($where)->field($riskField)
            ->select();
    }
}