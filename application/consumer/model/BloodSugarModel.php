<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/9
 * Time: 14:10
 */

namespace app\consumer\model;

use think\Db;

class BloodSugarModel
{

    public function queryBloodSugarInfo($where, $flag)
    {
        if ($flag == 0) {
            $subSql = Db::name('t_user_record_result')
                ->alias('result')
                ->join('t_user_indicator indicator', 'indicator.indicator_code = result.record_type')
                ->field('result.record_date')
                ->where($where)
                ->group('record_date')
                ->order('record_date DESC')
                ->limit(1)
                ->buildSql();

            $res = Db::name('t_user_record_result')
                ->alias('result')
                ->join($subSql . ' record2', 'result.record_date = record2.record_date')
                ->join('t_user_indicator indicator', 'indicator.indicator_code = result.record_type')
                ->where($where)
                ->field('result.id resultId, result.record_date recordDate, case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as value, result.record_type indicatorCode, result.value_unit valueUnit, result.record_key recordKey')
                ->select();
        } else {
            $res = Db::name('t_user_record_result')
                ->alias('result')
                ->join('t_user_indicator indicator', 'indicator.indicator_code = result.record_type')
                ->where($where)
                ->field('result.id resultId, result.record_date recordDate, case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as value, result.record_type indicatorCode, result.value_unit valueUnit, result.record_key recordKey')
                ->select();
        }

        return $res;
    }

    public function querySpecifiedInfo($where, $field)
    {
        $res = Db::name('t_user_record_result')
            ->alias('result')
            ->join('t_user_indicator indicator', 'indicator.indicator_code = result.record_type')
            ->where($where)
            ->field($field)
            ->select();

        return $res;
    }

    /*
     * 通用查询方法
     * */
    public function selectCommon($tableName, $where = '', $field, $order = '')
    {
        $res = Db::name($tableName)
            ->where($where)
            ->field($field)
            ->order($order)
            ->select();

        return $res;
    }
}