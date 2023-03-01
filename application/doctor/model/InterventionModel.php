<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/9 13:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;

use app\utils\Constant;
use think\Db;

class InterventionModel
{

    private static $instance;

    static function getInstance()
    {
        if (FALSE == (self::$instance instanceof self)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * 方法描述 查询妈妈相关信息
     *
     * @param    $consumerId 妈妈id
     * @name     time
     * @return array|null|\PDOStatement|string|\think\Model
     * @author   zhd
     * @date     2019-08-11 15:31:30
     */
    public function selectConsumerInfo($consumerId, $field = "")
    {
        if ( !$field) {
            $field = "consumerInfo.id consumerId, consumerInfo.mobile, consumerInfo.real_name realName,
                    consumerInfo.profession,consumerInfo.birth_date birthDate,consumerInfo.last_menstrual lastMenstrual,
                    consumerInfo.height,consumerInfo.pregnancy_weight pregnancyWeight,consumerInfo.now_weight nowWeight,
                    consumerInfo.group_label groupLabel,
                    (consumerInfo.now_weight - consumerInfo.pregnancy_weight) as weightDifference,consumerInfo.is_evaluation isEvaluation, 
                    userInfo.openid,consumerInfo.register_status registerStatus, consumerInfo.births, 
                    consumerInfo.registration_number registrationNumber, consumerInfo.pregnancy_evaluation pregnancyEvaluation, 
                    pregnancy_state pregnancyState";
        }

        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id and userInfo.is_delete = 0')
            ->where('consumerInfo.id', '=', $consumerId)
            ->field($field)
            ->find();
    }

    /**
     * 方法描述 查询gi列表
     *
     * @param $data
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-08-11 15:31:30
     */
    public function selectGiList($data)
    {
        return Db::name('t_gi_list')
            ->alias('giList')
            ->where($data)
            ->field('giList.food_type foodType,giList.food_name foodName,replace(giList.gi_value,".00","") giValue')
            ->select();
    }

    public function selectFoodList($where, $page = 1, $pageSize = 15)
    {
        return Db::name('t_food_nutritional')
            ->where('is_delete', '=', '0')
            ->where($where)
            ->field(
                'replace(fd_name," ","") fdName,
                           round(edible,0) weight,
                           round(edible,0) energyKcal,
                           image_url  AS img,
                            id'
            )
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function queryDataDict($queryType, $sort = 'asc')
    {
        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('dn.code', $queryType)
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.op_status', 0)
            ->order('sort', $sort)
            ->field('di.item_key,di.item_value,di.item_value1,di.item_value2')
            ->select();

        return $subSql;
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
            ->field('di.dict_id, di.item_value,di.item_value1,di.item_value2')
            ->find();

        return $subSql;
    }

    public function queryConsumerLastWeight($consumerId, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $result = Db::name('t_consumer_weight')
            ->where(['consumer_id' => $consumerId, 'is_delete' => 0, 'delivery_id' => $birthId])
            ->order('record_date desc')
            ->order('update_time desc')
            ->field('weight')
            ->find();

        return $result;
    }

    /**
     * 方法描述 查询健康报告列表
     *
     * @param    $data
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-09-19 19:46:30
     */
    public function selectInterventionList($data)
    {
        $where = [
            'doctorInfo.is_delete'         => 0,
            'intervention.consumer_id'     => $data['consumerId'],
            'intervention.delivery_id'     => $data['birthId'],
            'intervention.is_delete'       => 0,
            'intervention.pregnancy_state' => $data['pregnancyState'],
            'intervention.extra_type'      => isset($data['extraType']) && $data['extraType'] == 1 ? 1 : 0,
        ];

        $signType = $data['pregnancyState'] == Constant::PREGNANCY_STATE[0] ? 1 : 4;

        if (isset($data['hospitalId']) && $data['hospitalId'] != NULL) {
            $where['doctorInfo.hospital_id'] = $data['hospitalId'];
        }
        if (isset($data['is_send']) && $data['is_send'] != NULL) {
            $where['intervention.is_send'] = $data['is_send'];
        }

        return Db::name('t_log_intervention')
            ->alias('intervention')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = intervention.doctor_id')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = intervention.consumer_id')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id AND outpatient.is_delete = 0', 'left')
            ->join('t_sign_center sign', "sign.target_id = intervention.id and sign.sign_type = {$signType} and sign.is_delete = 0", 'left')
            ->where($where)
            ->field(
                "concat(outpatient.outpatient_name,'-',doctorInfo.real_name) createBy,
                outpatient.outpatient_name outpatientName,
                doctorInfo.real_name doctorRealName,
            DATE_FORMAT(intervention.create_time,'%Y/%m/%d %H:%i') createTime,
            intervention.id interventionId,
            IFNULL(intervention.current_group, consumerInfo.group_label) groupLabel,
            case intervention.is_send
            when 0 then '未发送'
            when 1 then '已发送'
            end as isSendString,
            intervention.is_send isSend,
            intervention.is_print isPrint,
            sign.is_sign isSign,
            sign.id signId,
            consumerInfo.real_name realName"
            )
            ->order('intervention.id desc')
            ->paginate($data['pageSize'], FALSE, ['page' => $data['page']]);
    }

    /**
     * 方法描述 查询干预信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-10-08
     */
    public function selectInterventionInfo($interventionId)
    {
        return Db::name('t_log_intervention')
            ->alias('intervention')
            ->join('t_sys_dict_item item', 'item.item_key = intervention.physical_activity_level and item.is_delete = 0 and item.op_status = 0', 'left')
            ->where(
                [
                    'intervention.is_delete' => 0,
                    'intervention.op_status' => 0,
                    'intervention.id'        => $interventionId
                ]
            )
            ->field('
                       intervention.id interventionId,
                       intervention.consumer_id consumerId,
                       intervention.doctor_id doctorId,
                       item.item_value1 physicalActivityLevel,
                       intervention.physical_activity_level physicalActivityLevelString,
                       intervention.total_heat hotCardValue,
                       intervention.fasting_plasma_glucose fastingPlasmaGlucose,
                       intervention.one_hour_blood_glucose oneHourBloodGlucose,
                       intervention.two_hour_blood_glucose twoHourBloodGlucose,
                       intervention.food_exchange foodExchange,
                       intervention.current_group currentGroup,
                       intervention.current_weight currentWeight,
                       intervention.current_gestational_week currentGestationalWeek,
                       intervention.distribution_list distributionList,
                       intervention.weight_ratio weightRatio,
                       ifnull(intervention.doctor_advice, "") doctorAdvice,
                       intervention.table_each_meal tableEachMeal,
                       intervention.recipes_case recipesCase,
                       intervention.exchange_food_table exchangeFoodTable,
                       intervention.exercise_advice exerciseAdvice,
                       intervention.gi_food_table giFoodTable,
                       intervention.doctor_advice_value doctorAdviceValue,
                       intervention.print_function printFunction,
                       intervention.food_exchange_method foodExchangeMethod,
                       intervention.illness_label illnessLabel,
                       intervention.current_births currentBirths,
                       intervention.recipe,
                       intervention.create_time createTime,
                       intervention.pregnancy_state pregnancyState,
                       intervention.extra_type extraType
                       '
            )
            ->find();
    }

    public function getLastOgtt($consumerId, $indicatorCode, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $where = [
            'indicator.op_status'   => 0,
            'indicator.is_delete'   => 0,
            'result.op_status'      => 0,
            'result.is_delete'      => 0,
            'indicator.report_code' => $indicatorCode,
            'result.consumer_id'    => $consumerId,
            'result.delivery_id'    => $birthId,
        ];

        $sql = Db::name('t_biochemical_results')
            ->alias('result')
            ->join('t_biochemical_indicator indicator', 'indicator.indicator_code = result.indicator_code')
            ->where($where)
            ->field('max(result.report_date)')
            ->buildSql();

        return Db::name('t_biochemical_results')
            ->alias('result')
            ->join('t_biochemical_indicator indicator', 'indicator.indicator_code = result.indicator_code')
            ->where($where)
            ->whereRaw('result.report_date = (' . $sql . ')')
            ->field('result.indicator_code indicatorCode, result.report_date reportDate, if(result.user_result_value = 0.00, "", result.user_result_value) userResultValue, result.value_unit valueUnit')
            ->select();
    }

    public function selectDict($queryType, $sort = 'asc')
    {
        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->join('t_exchange_food exchangeFood', 'exchangeFood.id = di.item_key')
            ->where('dn.code', $queryType)
            ->where('di.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.is_delete', 0)
            ->where('dn.op_status', 0)
            ->where('exchangeFood.is_delete', 0)
            ->order('sort', $sort)
            ->field('exchangeFood.id, exchangeFood.base_value baseValue, exchangeFood.food_unit foodUnit, di.item_value foodName, di.item_value1 category, di.item_value2 meal')
            ->select();

        return $subSql;
    }

    public function getExchangeFoodList($category, $row, $page, $pageSize)
    {
        return Db::table('t_exchange_food')
            ->where($row)
            ->where(['category' => $category])
            ->where(['is_delete' => 0])
            ->field('category, food_name foodName, base_value baseValue, food_unit foodUnit')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function getDistributionList($consumerId, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_log_intervention')
            ->where(
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['is_delete', '=', 0],
                    ['pregnancy_state', '=', Constant::PREGNANCY_STATE[1]],
                ]
            )
            ->whereIn('current_group', [Constant::HIGH_RISK_GROUP, Constant::DISEASE_GROUP])
            ->whereNotNull('distribution_list')
            ->whereRaw('distribution_list != "null" and distribution_list != ""')
            ->field('distribution_list distributionList, total_heat totalHeat')
            ->order('id desc')
            ->find();
    }
}