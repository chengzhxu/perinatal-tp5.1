<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/3 14:32
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use app\utils\Constant;
use think\Db;

class JobModel
{

    /**
     * 方法描述 查询体重预警人群所在的门诊和出现的次数
     *
     * @return array|null|\PDOStatement|string|\think\Model
     * @author   zhd
     * @date     2020-06-03 15:31:30
     * @name     time
     */
    public function selectWeightWarningList()
    {

        // 计算差值时间
        $yesterday = date("Y-m-d", strtotime("-1 day"));
        $start = $yesterday . ' 00:00:00';
        $end = $yesterday . ' 23:59:59';

        return Db::query("
SELECT source.attention_source, COUNT(*) AS countNum FROM ( 
SELECT DISTINCT 
  attention.`attention_source`,
  warning.`consumer_id`,
  IF(warning.weight_warning = 0 OR warning.weight_warning IS NULL, IF((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 0, 1), IF((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 2, 1)) weightWarning 
FROM 
  t_consumer_warning warning  
  JOIN t_wx_consumer_info consumerInfo ON consumerInfo.id = warning.consumer_id
  JOIN t_attention attention ON attention.attention_user = warning.consumer_id AND attention.user_type = 2 AND attention.source_type = 3 
  JOIN t_hospital_outpatient hospitalOutpatient ON hospitalOutpatient.id = attention.attention_source AND hospitalOutpatient.is_delete = 0 AND hospitalOutpatient.op_status = 0
  LEFT JOIN t_log_warning_push warningPush ON warningPush.consumer_id = warning.consumer_id AND warningPush.is_delete = 0 AND TIMESTAMPDIFF(WEEK, consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY), '%Y-%m-%d')) = warningPush.gestational_week 
  
WHERE warning.`weight_warning` = 1 AND warning.`is_delete` = 0 AND attention.`is_delete` = 0 AND warning.update_time >= '{$start}' AND warning.update_time <= '{$end}' 
HAVING weightWarning = 2 
) source 
GROUP BY source.attention_source ");
    }


    /**
     * 方法描述 查询门诊里的医生
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-06-03 15:31:30
     */
    public function selectOutpatientDoctor($outpatientList)
    {

        return Db::name('t_hospital_outpatient')
            ->alias('hospitalOutpatient')
            ->join('t_wx_doctor_info doctorInfo', 'hospitalOutpatient.hospital_id = doctorInfo.hospital_id AND hospitalOutpatient.outpatient_id = doctorInfo.department_id AND doctorInfo.`verify_status` = 3 AND doctorInfo.is_delete = 0')
            ->join('t_wx_user_info userInfo', 'userInfo.id = doctorInfo.user_id AND userInfo.user_type = 0 AND userInfo.is_delete = 0')
            ->where([['hospitalOutpatient.id', 'in', $outpatientList]])
            ->where(
                [
                    'hospitalOutpatient.is_delete' => 0,
                    'hospitalOutpatient.op_status' => 0,
                ]
            )
            ->field('userInfo.openid, hospitalOutpatient.id')
            ->select();
    }

    public function getSendOgttList()
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'consumerInfo.`user_id` = userInfo.`id` AND userInfo.`user_type` = 1')
            ->join('t_biochemical_results results', 'consumerInfo.`id` = results.`consumer_id` AND results.`indicator_code` = 1001 AND results.`id` IS NULL and results.is_delete = 0 and results.op_status = 0', 'left')
            ->whereRaw("TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),'%Y-%m-%d')) >= 24")
            ->where(
                [
                    'consumerInfo.is_send_ogtt' => 0,
                    'consumerInfo.is_evaluation' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.perfect_status' => 1,
                ]
            )
            ->field('distinct consumerInfo.id consumerId, userInfo.`openid`')
            ->select();
    }

    public function getOtherGroupList()
    {
        return Db::query("
        
        select consumer_id consumerId, evaluation_keyword evaluationKeyword from t_consumer_evaluation_result where id in (
SELECT 
  max(result.id) resultId
FROM
  t_consumer_evaluation_result result 
  join t_wx_consumer_info consumerInfo on result.`consumer_id` = consumerInfo.`id` 
where consumerInfo.group_label = 'other_disease_group' and result.evaluation_keyword is not null 
group by result.`consumer_id`
)
        
        ");
    }

    /**
     * 方法描述 查询最后记录体重的时间与当前时间超过30天的预警状态患者
     *
     * @param
     * @name time
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date 2021-06-25 16:28:30
     */
    public function warningDisposeList()
    {
        $day = 30;
        return Db::table('t_consumer_warning')
            ->alias('warning')
            ->join('t_wx_consumer_info consumerInfo', 'warning.consumer_id = consumerInfo.id')
            ->join('t_consumer_weight weight', 'warning.consumer_id = weight.consumer_id')
            ->where(
                [
                    'warning.is_delete' => 0,
                    'warning.op_status' => 0,
                    'warning.weight_warning' => 1,
                    'weight.is_delete' => 0,
                ]
            )
            ->group('weight.consumer_id, consumerInfo.last_menstrual')
            ->having("TIMESTAMPDIFF(DAY, MAX(weight.update_time), NOW()) >= {$day}")
            ->field('weight.consumer_id consumerId, consumerInfo.last_menstrual lastMenstrual')
            ->select();
    }

    public function selectMonitorHospitalList($permission)
    {
        return Db::table('t_hospital')
            ->alias('hospital')
            ->join('t_hospital_role hospitalRole', 'hospital.id = hospitalRole.hospital_id')
            ->join('t_permissions_role permissionsRole', 'permissionsRole.role_id = hospitalRole.role_id')
            ->join('t_permissions_list permissionsList', 'permissionsList.id = permissionsRole.permissions_id')
            ->where(
                [
                    'hospital.is_delete' => 0,
                    'hospitalRole.is_delete' => 0,
                    'permissionsRole.is_delete' => 0,
                    'permissionsList.is_delete' => 0,
                    'permissionsList.model_code' => $permission
                ]
            )
            ->field('distinct hospital.id hospitalId')
            ->select();

    }

    public function selectMonitorPeople($hospital, $extra, $lapse)
    {
        $lastDays = $lapse * 3 + 1;
        $lastDate = date('Y-m-d', strtotime("-{$lastDays} days"));      //超过三次则不再发送提醒
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['hospitalOutpatient.hospital_id', '=', $hospital],
            ['indicator.report_code', '=', $extra],
            ['indicator.is_delete', '=', 0],
            ['hospitalOutpatient.is_delete', '=', 0],
            ['userInfo.user_type', '=', 1],
            ['result.record_date', '>=', $lastDate]
        ];


        $sub = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
//            ->join('t_log_intervention intervention', 'intervention.consumer_id = consumerInfo.id')
            ->join('t_user_record_result result', 'result.consumer_id = consumerInfo.id and result.is_delete = 0')
            ->join('t_user_indicator indicator', "indicator.indicator_code = result.record_type", 'left')
            ->where($where)
            ->field("
            distinct 
            consumerInfo.id consumerId, 
            userInfo.openid, 
            consumerInfo.real_name realName, 
            consumerInfo.due_date dueDate,
            max(result.record_date) lapseDate
            ")
            ->group('consumerInfo.id')
            ->having("DATEDIFF(DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY),'%Y-%m-%d'), lapseDate) % {$lapse} = 0 ")
            ->buildSql();

        return Db::table($sub)
            ->alias('sub')
            ->field('*')
            ->whereRaw("DATE_FORMAT(sub.lapseDate, '%Y-%m-%d') != DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY), '%Y-%m-%d')")
            ->having("DATEDIFF(DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY), '%Y-%m-%d'), sub.lapseDate) % {$lapse} = 0")
            ->select();
    }


    public function selectWeightPeople($hospital, $lapse)
    {
        $lastDays = $lapse * 3 + 1;
        $lastDate = date('Y-m-d', strtotime("-{$lastDays} days"));      //超过三次则不再发送提醒
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['hospitalOutpatient.hospital_id', '=', $hospital],
            ['hospitalOutpatient.is_delete', '=', 0],
            ['userInfo.user_type', '=', 1],
            ['result.record_date', '>=', $lastDate]
        ];


        $sub = Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->join('t_consumer_weight result', 'result.consumer_id = consumerInfo.id and result.is_delete = 0')
            ->where($where)
            ->field("
            distinct 
            consumerInfo.id consumerId, 
            userInfo.openid, 
            consumerInfo.real_name realName, 
            consumerInfo.due_date dueDate,
            max(result.record_date) lapseDate
            ")
            ->group('consumerInfo.id')
            ->having("DATEDIFF(DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY),'%Y-%m-%d'), lapseDate) % {$lapse} = 0 ")
            ->buildSql();

        return Db::table($sub)
            ->alias('sub')
            ->field('*')
            ->whereRaw("DATE_FORMAT(sub.lapseDate, '%Y-%m-%d') != DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY), '%Y-%m-%d')")
            ->having("DATEDIFF(DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 DAY), '%Y-%m-%d'), sub.lapseDate) % {$lapse} = 0")
            ->select();
    }

    public function selectIncompletePeople($hospital, $date)
    {

        $sub = Db::table('t_log_blood_sugar')
            ->where([['record_date', '=', $date], ['is_delete', '=', 0]])
            ->whereRaw('is_mark != 0')
            ->field('consumer_id consumerId, group_concat(distinct record_type) recordType')
            ->group('consumer_id')
            ->buildSql();

        return Db::table($sub)
            ->alias('bloodSugar')
            ->join('t_wx_consumer_info consumerInfo', 'bloodSugar.consumerId = consumerInfo.id')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->join('t_attention attention', 'bloodSugar.consumerId = attention.attention_user')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source')
            ->where(
                [
                    'attention.source_type' => 3,
                    'attention.user_type' => 2,
                    'hospitalOutpatient.hospital_id' => $hospital,
                    'hospitalOutpatient.is_delete' => 0,
                    'userInfo.user_type' => 1,
                ]
            )
            ->field('userInfo.openid, consumerInfo.id consumerId, bloodSugar.recordType, consumerInfo.real_name realName, consumerInfo.due_date dueDate')
            ->group('consumerInfo.id')
            ->select();
    }

    public function highBloodVisitTemp()
    {
        return Db::table('t_blood_sugar_statistic')
            ->alias('statistic')
            ->join('t_wx_consumer_info consumerInfo', 'statistic.consumer_id = consumerInfo.id')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->where(
                [
                    'statistic.end_date' => date("Y-m-d", strtotime("-1 day")),
                    'statistic.is_delete' => 0,
                    'consumerInfo.is_delete' => 0,
                    'userInfo.is_delete' => 0
                ]
            )
            ->field('userInfo.openid, consumerInfo.id consumerId, consumerInfo.real_name realName')
            ->whereRaw('statistic.high_num * 3 >= statistic.record_num')
            ->select();
    }

    public function selectConsumerBloodList($hospitalId, $date, $page, $pageSize)
    {
        $sub = Db::table('t_log_blood_sugar')
            ->where(['is_delete' => 0, 'record_date' => $date])
            ->whereIn('is_mark', [1, 2, 3])
            ->field('consumer_id consumerId')
            ->group('consumer_id')
            ->buildSql();
        return Db::table('t_hospital')
            ->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospital.id = hospitalOutpatient.hospital_id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = attention.attention_user')
            ->join('t_wx_user_info userInfo', 'consumerInfo.user_id = userInfo.id')
            ->join($sub . ' blood', 'blood.consumerId = consumerInfo.id')
            ->where(
                [
                    'hospitalOutpatient.is_delete' => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'hospital.is_delete' => 0,
                    'hospital.op_status' => 0,
                    'hospital.id' => $hospitalId,
                    'attention.source_type' => 3,
                    'attention.user_type' => 2,
                    'attention.is_delete' => 0,
                    'consumerInfo.pregnancy_state' => Constant::PREGNANCY_STATE[1],
                    'consumerInfo.is_evaluation' => 1,
                    'userInfo.is_delete' => 0,
                ]
            )
            ->field('
            consumerInfo.id consumerId,
            consumerInfo.last_menstrual lastMenstrual,
            consumerInfo.pregnancy_state pregnancyState,
            consumerInfo.registration_number registrationNumber,
            consumerInfo.real_name realName,
            consumerInfo.height,
            consumerInfo.height,birth_date birthDate,
            consumerInfo.pregnancy_weight pregnancyWeight,
            consumerInfo.births,
            userInfo.openid
            ')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function selectCGMPeople($hospital, $type)
    {
        $where = [
            ['attention.source_type', '=', 3],
            ['attention.user_type', '=', 2],
            ['hospitalOutpatient.hospital_id', '=', $hospital],
            ['hospitalOutpatient.is_delete', '=', 0],
            ['userInfo.user_type', '=', 1],
            ['consumerInfo.pregnancy_state', '=', Constant::PREGNANCY_STATE[$type]],
        ];
        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.id = attention.attention_source')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->join('t_glucometer_bind bind', 'bind.consumer_id = consumerInfo.id and bind.state = 0')
            ->where($where)
            ->field("
            distinct 
            consumerInfo.id consumerId, 
            userInfo.openid, 
            consumerInfo.real_name realName
            ")
            ->group('consumerInfo.id')
            ->select();
    }
}