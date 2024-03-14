<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/9
 * Time: 14:10
 */

namespace app\consumer\model;

use app\utils\Constant;
use think\Db;

class BloodSugarModel
{

    public function queryBloodSugarInfo($where, $flag, $order = '')
    {
        $field = 'result.id resultId, result.record_date recordDate, 
        case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as value, 
        case when right(result.base_value, 1) != 0 then result.base_value else round(result.base_value) end as baseValue,
        result.record_type indicatorCode, result.value_unit valueUnit, result.record_key recordKey, 
        result.record_target_date recordTargetDate, result.extra_type extraType, 
        result.start_time startTime, result.end_time endTime';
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
                ->field($field)
                ->order($order)
                ->select();
        } else {
            $res = Db::name('t_user_record_result')
                ->alias('result')
                ->join('t_user_indicator indicator', 'indicator.indicator_code = result.record_type')
                ->where($where)
                ->field($field)
                ->order($order)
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

    /**
     * 方法描述 查询月每天热量摄入状态
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-08 11:43:30
     */
    public function getMonthStatus($date, $where)
    {
        return Db::name('t_user_kcal_summary')
            ->whereRaw("DATE_FORMAT(record_date, '%Y-%m') = :data", ['data' => $date])
            ->where($where)
            ->field('record_date recordDate,
            breakfast_kcal breakfastKcal,
            breakfast_plus_kcal breakfastPlusKcal,
            lunch_kcal lunchKcal,
            lunch_plus_kcal lunchPlusKcal,
            dinner_kcal dinnerKcal,
            dinner_plus_kcal dinnerPlusKcal,
            total_kcal totalKcal,
            target_kcal targetKcal'
            )
            ->select();
    }

    /**
     * 方法描述 查询指定日期的数据
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-08 18:01:30
     */
    public function getDateRecordByFood($date, $consumerId, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'result.record_type = indicator.indicator_code')
            ->where(
                [
                    'result.is_delete' => 0,
                    'indicator.is_delete' => 0,
                    'result.op_status' => 0,
                    'result.record_date' => $date,
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                ]
            )
            ->whereRaw("indicator.report_code IN ('meals_record', 'meals_record_plus')")
            ->field("indicator.report_code")
            ->select();
    }

    /**
     * 方法描述 查询指定日期的数据
     *
     * @param
     * @name time
     * @return array
     * @author   zhd
     * @date     2020-07-08 18:01:30
     */
    public function getFoodRecordList($startDate, $endDate, $consumerId, $reportCode, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'result.record_type = indicator.indicator_code')
            ->where(
                [
                    'result.is_delete' => 0,
                    'indicator.is_delete' => 0,
                    'result.op_status' => 0,
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                    'indicator.report_code' => $reportCode,
                ]
            )
            ->where(
                [
                    ['result.record_date', '>=', $startDate],
                    ['result.record_date', '<=', $endDate],
                ]
            )
            ->field("result.id resultId, result.record_date recordDate, case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as value, result.record_type indicatorCode, result.value_unit valueUnit, result.record_key recordKey, result.record_target_date recordTargetDate")
            ->select();
    }

    public function getMaxRecordTime($consumerId, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_record_result')
            ->alias('result')
            ->join('t_user_indicator indicator', 'result.record_type = indicator.indicator_code')
            ->whereRaw('indicator.report_code in ("meals_record", "meals_record_plus")')
            ->where(
                [
                    'result.is_delete' => 0,
                    'result.op_status' => 0,
                    'indicator.is_delete' => 0,
                    'indicator.op_status' => 0,
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                ]
            )
            ->field('max(result.record_date) maxDate')
            ->find();
    }

    public function selectStandardFoodForPlus($where)
    {
        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'result.record_type = indicator.indicator_code')
            ->join('t_standard_food food', 'food.id = result.record_key')
            ->join('t_sys_dict_item item', 'item.id = result.value_unit')
            ->join('t_sys_dict_new dict', 'dict.id = item.dict_id')
            ->where($where)
            ->field('result.id resultId,
                          result.record_date recordDate,
                          CASE
                            WHEN RIGHT(result.record_value, 1) != 0 
                            THEN result.record_value 
                            ELSE ROUND(result.record_value) 
                          END AS `value`,
                          result.record_type indicatorCode,
                          item.item_value2 valueUnit,
                          food.food_name recordKey,
                          round(result.record_value * item.item_value1 * IF(food.energy_kcal>0,food.energy_kcal,0) / 100) as kcal,
                          round(result.record_value * item.item_value1 * IF(food.cho>0,food.cho,0) / 100) as cho,
                          round(result.record_value * item.item_value1 * IF(food.protein>0,food.protein,0) / 100) as protein,
                          round(result.record_value * item.item_value1 * IF(food.fat>0,food.fat,0) / 100) as fat,
                          food.image_url imageUrl,
                           food.id foodId,
                           food.gi_type giType')
            ->select();
    }

    public function selectNutritionAgentForPlus($where)
    {
        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'result.record_type = indicator.indicator_code')
            ->join('t_nutrition_agent agent', 'agent.id = result.record_key')
            ->join('t_sys_dict_item item', 'item.id = result.value_unit')
            ->join('t_sys_dict_new dict', 'dict.id = item.dict_id')
            ->where($where)
            ->field('result.id resultId,
                          result.record_date recordDate,
                          CASE
                            WHEN RIGHT(result.record_value, 1) != 0 
                            THEN result.record_value 
                            ELSE ROUND(result.record_value) 
                          END AS `value`,
                          result.record_type indicatorCode,
                          item.item_value2 valueUnit,
                          agent.food_name recordKey,
                           "" as kcal,
                           agent.image_url imageUrl,
                            agent.id foodId')
            ->select();
    }


    public function fetchNoRecord($startDate, $endDate, $consumerId, $birthId = '')
    {
        if (!$startDate || !$endDate || !$consumerId) return [];
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $where = [
            ['record_date', '>=', $startDate],
            ['record_date', '<=', $endDate],
            ['consumer_id', '=', $consumerId],
            ['delivery_id', '=', $birthId],
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
            ['extra_type', '=', 1],
        ];

        return $this->selectCommon('t_user_record_result', $where, 'record_type, record_date', 'id desc');
    }

    public function queryDict($queryType, $queryKey, $sort = 'asc')
    {
        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('dn.code', $queryType)
            ->where('di.item_key', $queryKey)
            ->where('di.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.is_delete', 0)
            ->where('dn.op_status', 0)
            ->order('sort', $sort)
            ->field('di.id, di.dict_id, di.item_value,di.item_value1,di.item_value2')
            ->select();

        return $subSql;
    }

    /**
     * 方法描述 查询某天三大营养摄入值
     *
     * @param $consumerId
     * @param $startDate
     * @param $endDate
     * @name time
     * @return array
     * @author   zhd
     * @date
     */
    public function queryDayNutrientIntake($consumerId, $startDate, $endDate, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'indicator.indicator_code = result.record_type')
            ->join('t_standard_food food', 'food.id = result.record_key')
            ->join('t_sys_dict_item item', 'item.id = result.value_unit')
            ->where(
                [
                    ['result.record_date', '>=', $startDate],
                    ['result.record_date', '<=', $endDate],
                    ['result.record_type', '<>', 3007],
                    ['indicator.report_code', '=', 'meals_record_plus'],
                    ['result.consumer_id', '=', $consumerId],
                    ['result.delivery_id', '=', $birthId],
                    ['result.is_delete', '=', 0],
                    ['result.op_status', '=', 0],
                ]
            )
            ->field('SUM(item.item_value1 * result.record_value / 100 * IF(food.cho>0,food.cho,0)) AS cho,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.protein>0,food.protein,0)) AS protein,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.fat>0,food.fat,0)) AS fat,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.ca>0,food.ca,0)) AS ca,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.fe>0,food.fe,0)) AS fe,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.vit_a>0,food.vit_a,0)) AS vitA,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.thiamin>0,food.thiamin,0)) AS thiamin,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.riboflavin>0,food.riboflavin,0)) AS riboflavin,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.niacin>0,food.niacin,0)) AS niacin,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.diet_fiber>0,food.diet_fiber,0)) AS dietFiber,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.zn>0,food.zn,0)) AS zn,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.se>0,food.se,0)) AS se,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.vit_c>0,food.vit_c,0)) AS vitC,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.p>0,food.p,0)) AS p,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.k>0,food.k,0)) AS k,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.na>0,food.na,0)) AS na,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.mg>0,food.mg,0)) AS mg,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.cu>0,food.cu,0)) AS cu,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.mn>0,food.mn,0)) AS mn,
  SUM(item.item_value1 * result.record_value / 100 * IF(food.vit_e>0,food.vit_e,0)) AS vitE
  ')
            ->find();

        // 不展示
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.vit_d>0,food.vit_d,0)) AS vitD,
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.folate>0,food.folate,0)) AS folate,
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.i>0,food.i,0)) AS i,
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.b6>0,food.b6,0)) AS b6,
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.b12>0,food.b12,0)) AS b12,
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.vit_k>0,food.vit_k,0)) AS vitK
//        SUM(item.item_value1 * result.record_value / 100 * IF(food.choline>0,food.choline,0)) AS choline
    }

    /**
     * 方法描述 查询某天三大营养摄入值
     *
     * @param $consumerId
     * @param $startDate
     * @param $endDate
     * @name time
     * @return array
     * @author   zhd
     * @date
     */
    public function queryOtherNutrition($consumerId, $startDate, $endDate, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'indicator.indicator_code = result.record_type')
            ->join('t_nutrition_agent agent', 'agent.id = result.record_key')
            ->join('t_sys_dict_item item', 'item.id = result.value_unit')
            ->where(
                [
                    ['result.record_date', '>=', $startDate],
                    ['result.record_date', '<=', $endDate],
                    ['result.record_type', '=', 3007],
                    ['indicator.report_code', '=', 'meals_record_plus'],
                    ['result.consumer_id', '=', $consumerId],
                    ['result.delivery_id', '=', $birthId],
                    ['result.is_delete', '=', 0],
                    ['result.op_status', '=', 0],
                ]
            )
            ->field('
            SUM(agent.diet_fiber * item.item_value1 * result.record_value) AS dietFiber,
            SUM(agent.vit_a * item.item_value1 * result.record_value) AS vitA,
            SUM(agent.vit_e * item.item_value1 * result.record_value) AS vitE,
            SUM(agent.thiamin * item.item_value1 * result.record_value) AS thiamin,
            SUM(agent.riboflavin * item.item_value1 * result.record_value) AS riboflavin,
            SUM(agent.niacin * item.item_value1 * result.record_value) AS niacin,
            SUM(agent.vit_c * item.item_value1 * result.record_value) AS vitC,
            SUM(agent.ca * item.item_value1 * result.record_value) AS ca,
            SUM(agent.p * item.item_value1 * result.record_value) AS p,
            SUM(agent.k * item.item_value1 * result.record_value) AS k,
            SUM(agent.na * item.item_value1 * result.record_value) AS na,
            SUM(agent.mg * item.item_value1 * result.record_value) AS mg,
            SUM(agent.fe * item.item_value1 * result.record_value) AS fe,
            SUM(agent.zn * item.item_value1 * result.record_value) AS zn,
            SUM(agent.se * item.item_value1 * result.record_value) AS se,
            SUM(agent.cu * item.item_value1 * result.record_value) AS cu,
            SUM(agent.mn * item.item_value1 * result.record_value) AS mn
  ')
            ->find();
        // 不展示的元素
        //            SUM(agent.vit_k * item.item_value1 * result.record_value) AS vitK,
        //            SUM(agent.vit_d * item.item_value1 * result.record_value) AS vitD,
        //            SUM(agent.i * item.item_value1 * result.record_value) AS i,
        //            SUM(agent.b6 * item.item_value1 * result.record_value) AS b6,
        //            SUM(agent.b12 * item.item_value1 * result.record_value) AS b12,
        //            SUM(agent.folate * item.item_value1 * result.record_value) AS folate,
        //            SUM(agent.choline * item.item_value1 * result.record_value) AS choline
    }

    public function getUserRecodeKcalCurve($consumerId, $startDate, $endDate, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_user_kcal_summary')
            ->where(
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['is_delete', '=', 0],
                    ['record_date', '>=', $startDate],
                    ['record_date', '<=', $endDate],
                ]
            )
            ->field('record_date recordDate, total_kcal totalKcal, target_kcal targetKcal')
            ->order('id desc')
            ->limit(30)
            ->select();
    }

    public function getKcalByDateBefore($consumerId, $date, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_log_intervention')
            ->where(
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['create_time', '<=', $date],
                    ['pregnancy_state', '=', Constant::PREGNANCY_STATE[1]]
                ]
            )
            ->field('id, total_heat totalHeat, physical_activity_level')
            ->limit(1)
            ->order('id desc')
            ->find();
    }

    public function getKcalByDateAfter($consumerId, $date, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_log_intervention')
            ->where(
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['create_time', '>', $date],
                    ['pregnancy_state', '=', Constant::PREGNANCY_STATE[1]]
                ]
            )
            ->field('id, total_heat totalHeat, physical_activity_level')
            ->limit(1)
            ->find();
    }

    public function getRecordFoodInfo($recordId, $table, $field)
    {
        return Db::name('t_user_record_result')
            ->alias('result')
            ->join($table . ' food', 'food.id = result.record_key')
            ->where(
                [
                    'result.id' => $recordId
                ]
            )
            ->field($field)
            ->find();
    }

    public function getFoodList($table, $consumerId, $type, $field, $where, $page, $pageSize, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name($table)
            ->alias('food')
            ->join('t_log_choose_food choose', "food.`id` = choose.`food_id` 
            AND choose.`consumer_id` = $consumerId AND choose.`delivery_id` = $birthId AND choose.`type` = $type", 'left')
            ->field($field)
            ->whereRaw($where)
            ->order('choose.choose_count desc, food.id asc')
            ->paginate($pageSize, FALSE, ['page' => $page]);

    }

    public function firstBloodSugarInfo($consumerId, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'indicator.indicator_code = result.record_type')
            ->where(
                [
                    'indicator.report_code' => 'blood_sugar_record',
                    'indicator.is_delete' => 0,
                    'indicator.op_status' => 0,
                    'result.op_status' => 0,
                    'result.is_delete' => 0,
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                ]
            )
            ->order('result.record_date asc')
            ->field('result.record_date recordDate')
            ->find();
    }

    public function getMealType($consumerId, $date, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_user_record_result')
            ->alias('result')
            ->join('t_user_indicator indicator', 'result.record_type = indicator.indicator_code')
            ->where(
                [
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                    'result.record_date' => $date,
                    'result.is_delete' => 0,
                    'result.op_status' => 0,
                    'indicator.report_code' => 'meals_record_plus',
                ]
            )
            ->field('result.record_type recordType')
            ->select();
    }

    public function bloodSugarList($consumerId, $type, $page, $pageSize, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $signType = 8;

        return Db::table('t_blood_report')
            ->alias('report')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = report.sender', 'left')
            ->join('t_sign_center sign', "sign.target_id = report.id and sign.sign_type = {$signType} and sign.is_delete = 0", 'left')
            ->where(
                [
                    'report.consumer_id' => $consumerId,
                    'report.delivery_id' => $birthId,
                    'report.is_delete' => 0
                ]
            )
            ->where($type)
            ->field('report.id reportId, report.real_name realName, report.create_time createTime, doctorInfo.real_name doctorRealName, report.hospital_name hospitalName, report.outpatient_name outpatientName, report.is_send isSend, report.is_print isPrint, sign.id signId, sign.is_sign isSign')
            ->order('report.id desc')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function getMaxRecodeTime($consumerId, $recordCode, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_user_indicator')
            ->join('indicator')
            ->join('t_user_record_result result', 'indicator.indicator_code = result.record_type')
            ->where(
                [
                    'indicator.report_code' => $recordCode,
                    'indicator.is_delete' => 0,
                    'result.is_delete' => 0,
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId
                ]
            )
            ->field('max(record_date) recordDate')
            ->find();
    }
}
