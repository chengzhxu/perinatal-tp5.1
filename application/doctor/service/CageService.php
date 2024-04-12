<?php

namespace app\doctor\service;

use app\common\model\Weixin;
use app\utils\Constant;
use think\Db;
use think\facade\Cache;

class CageService
{
    /**
     * 驾驶舱
     */
    public function cageData($hospitalCode = NULL, $isMobile = 0)
    {
        $hospitalId = $this->decryptHospitalCode($hospitalCode);
        if ( !$hospitalId || !is_numeric($hospitalId)) return [];

        $model = new Weixin();

        $hWhere   = ['id' => $hospitalId, 'is_delete' => 0, 'op_status' => 0];
        $hospital = $model->queryCommonOrder('t_hospital', $hWhere, 'name', 'id desc');
        if ( !$hospital) return [];

        $res                = $this->cage($hospitalId);                 //注册 & 报告数
        $totalRegisterCount = $res ? $res['registerCount'] : 0;
        $reportUserCount    = $res ? $res['reportCount'] : 0;
//        $totalReportCount   = $res ? $res['totalReportCount'] : 0;      //报告总数
        $oneReportUser = $this->havingOneReport($hospitalId);          //一次报告用户数

        //分组统计
        $groupRes              = $this->groupLabel($hospitalId);
        $groupHighUserCount    = 0;
        $groupDiseaseUserCount = 0;
        foreach ($groupRes as $g) {
            if ($g['group_label'] == 'high_risk_group') $groupHighUserCount = $g['userCount'];
            if ($g['group_label'] == 'disease_group') $groupDiseaseUserCount = $g['userCount'];
        }

        $gdmReportCount = $this->gdm($hospitalId, $model);                         //gdm 报告

        $beforeHighGroupCount    = $this->beforeGdmHigh($hospitalId, Constant::HIGH_RISK_GROUP, $model);  //曾经有过高危
        $beforeDiseaseGroupCount = $this->beforeGdmHigh($hospitalId, Constant::DISEASE_GROUP, $model);  //曾经有过疾病组
        $gdmHigh2Low             = $this->beforeGdmGroup($hospitalId, Constant::HIGH_RISK_GROUP, $model);  //当前低危&曾经有过高危
        $gdmDisease2Low          = $this->beforeGdmGroup($hospitalId, Constant::DISEASE_GROUP, $model);  //当前低危&曾经有过疾病组

        //工具记录
        $weightRes       = $this->weightData($hospitalId);        //体重
        $weightUserCount = isset($weightRes['userCount']) ? $weightRes['userCount'] : 0;
        $weightCounts    = isset($weightRes['counts']) ? $weightRes['counts'] : 0;

        $kcalRes       = $this->kcalData($hospitalId);        //膳食
        $kcalUserCount = isset($kcalRes['userCount']) ? $kcalRes['userCount'] : 0;
        $kcalCounts    = isset($kcalRes['counts']) ? $kcalRes['counts'] : 0;

        //运动 & 血糖
        $sportUserCount = Cache::store('redis')->get(sprintf(Constant::REDIS_HOSPITAL_CAGE_SPORT_USER_COUNT, $hospitalId));
        $sportCounts    = Cache::store('redis')->get(sprintf(Constant::REDIS_HOSPITAL_CAGE_SPORT_RECORD_COUNT, $hospitalId));
        $bloodUserCount = Cache::store('redis')->get(sprintf(Constant::REDIS_HOSPITAL_CAGE_BLOOD_SUGAR_USER_COUNT, $hospitalId));
        $bloodCounts    = Cache::store('redis')->get(sprintf(Constant::REDIS_HOSPITAL_CAGE_BLOOD_SUGAR_RECORD_COUNT, $hospitalId));
        if ( !$sportUserCount || !$bloodUserCount) {
            $sbsRes         = $this->sbsData($hospitalId);
            $sportUserCount = $sbsRes['sportUserCount'];
            $sportCounts    = $sbsRes['sportCounts'];
            $bloodUserCount = $sbsRes['bloodUserCount'];
            $bloodCounts    = $sbsRes['bloodCounts'];
        }

        $pressureRes = $this->pressureData($hospitalId);        //血压
        $bpUserCount = isset($pressureRes['userCount']) ? $pressureRes['userCount'] : 0;
        $bpCounts    = isset($pressureRes['counts']) ? $pressureRes['counts'] : 0;

        $toolsUseCount = $weightCounts + $kcalCounts + $sportCounts + $bloodCounts + $bpCounts;

        $toolsRes = [
            'weightUserCount'     => number_format($weightUserCount),
            'weightCoverage'      => $totalRegisterCount ? strval(round($weightUserCount / $totalRegisterCount, 2) * 100) : 0,
            'weightUserAvg'       => $weightUserCount ? strval(round($weightCounts / $weightUserCount, 1)) : 0,
            'weightUseProportion' => $toolsUseCount ? strval(round($weightCounts / $toolsUseCount, 2) * 100) : 0,
            'kcalUserCount'       => number_format($kcalUserCount),
            'kcalCoverage'        => $totalRegisterCount ? strval(round($kcalUserCount / $totalRegisterCount, 2) * 100) : 0,
            'kcalUserAvg'         => $kcalUserCount ? strval(round($kcalUserCount / $kcalCounts, 1)) : 0,
            'kcalUseProportion'   => $toolsUseCount ? strval(round($kcalCounts / $toolsUseCount, 2) * 100) : 0,
            'sportUserCount'      => number_format($sportUserCount),
            'sportCoverage'       => $totalRegisterCount ? strval(round($sportUserCount / $totalRegisterCount, 2) * 100) : 0,
            'sportUserAvg'        => $sportUserCount ? strval(round($sportUserCount / $sportCounts, 1)) : 0,
            'sportUseProportion'  => $toolsUseCount ? strval(round($sportCounts / $toolsUseCount, 2) * 100) : 0,
            'bsUserCount'         => number_format($bloodUserCount),
            'bsCoverage'          => $totalRegisterCount ? strval(round($bloodUserCount / $totalRegisterCount, 2) * 100) : 0,
            'bsUserAvg'           => $bloodUserCount ? strval(round($bloodUserCount / $bloodCounts, 1)) : 0,
            'bsUseProportion'     => $toolsUseCount ? strval(round($bloodCounts / $toolsUseCount, 2) * 100) : 0,
            'bpUserCount'         => number_format($bpUserCount),
            'bpCoverage'          => $totalRegisterCount ? strval(round($bpUserCount / $totalRegisterCount, 2) * 100) : 0,
            'bpUserAvg'           => $bpUserCount ? strval(round($bpCounts / $bpUserCount, 1)) : 0,
            'bpUseProportion'     => $toolsUseCount ? strval(round($bpCounts / $toolsUseCount, 2) * 100) : 0,
            'toolsUseCount'       => $toolsUseCount
        ];

        //手机端显示所有医生
        $limit = $isMobile ? 999 : 3;
        //随访
        $doctorVisitRes   = $this->doctorVisit($hospitalId);
        $systemVisitCount = $this->systemVisit($hospitalId);
        $doctorArr        = [];
        $visitArr         = [];
        $doctorVisitCount = 0;
        $dArr             = [];
        foreach ($doctorVisitRes as $k => $v) {
            if ($k < $limit) {
                $doctorArr[]          = $v['realName'];
                $visitArr[]           = $v['visitCount'];
                $dArr[$v['realName']] = $v['visitCount'];
            } else {
                $docName           = '其他';
                $doctorArr[$limit] = $docName;
                $otherCount        = isset($visitArr[$limit]) ? $visitArr[$limit] : 0;
                $visitArr[$limit]  = $v['visitCount'] + $otherCount;
                $dArr[$docName]    = $v['visitCount'] + $otherCount;
            }
            $doctorVisitCount += $v['visitCount'];
        }
        $totalVisitCount = $doctorVisitCount + $systemVisitCount;
        $visitRes        = [
            'doctorChartRes'   => ['doctorArr' => $doctorArr, 'list' => $visitArr],
            'doctorVisitCount' => number_format($doctorVisitCount),
            'totalVisitCount'  => number_format($totalVisitCount),
            'systemVisitCount' => number_format($systemVisitCount),
            'doctorProportion' => $totalVisitCount ? strval(round($doctorVisitCount / $totalVisitCount, 2) * 100) : 0,
            'systemProportion' => $totalVisitCount ? strval(round($systemVisitCount / $totalVisitCount, 2) * 100) : 0,
        ];
        //医生开具报告
        $doctorReportRes   = $this->doctorReport($hospitalId);
        $doctorArr         = [];
        $reportArr         = [];
        $doctorReportCount = 0;
        $vArr              = [];
        foreach ($doctorReportRes as $k => $v) {
            if ($k < $limit) {
                $doctorArr[] = $v['realName'];
                $reportArr[] = $v['reportCount'];
                $vArr[]      = isset($dArr[$v['realName']]) ? $dArr[$v['realName']] : 0;
            } else {
                $docName           = '其他';
                $doctorArr[$limit] = $docName;
                $otherCount        = isset($reportArr[$limit]) ? $reportArr[$limit] : 0;
                $reportArr[$limit] = $v['reportCount'] + $otherCount;
                $vArr[]            = isset($dArr[$docName]) ? $dArr[$docName] : 0;
            }
            $doctorReportCount += $v['reportCount'];
        }
        $systemReportCount = $this->systemReport($hospitalId);              //系统报告数
        $totalReportCount  = $systemReportCount + $doctorReportCount;
        $reportRes         = [
            'doctorChartRes'    => ['doctorArr' => $doctorArr, 'list' => $reportArr, 'visitList' => $vArr],
            'totalReportCount'  => number_format($totalReportCount),
            'doctorReportCount' => number_format($doctorReportCount),
            'systemReportCount' => number_format($systemReportCount),
            'doctorProportion'  => $totalReportCount ? strval(round($doctorReportCount / $totalReportCount, 2) * 100) : 0,
            'systemProportion'  => $totalReportCount ? strval(round($systemReportCount / $totalReportCount, 2) * 100) : 0,
        ];

        Cache::store('redis')->set(
            sprintf(Constant::REDIS_HOSPITAL_REGISTER_CONSUMER_COUNT, $hospitalId),
            $totalRegisterCount,
            1800
        );

        return [
            'totalRegisterCount'       => number_format($totalRegisterCount),
            'reportUserCount'          => number_format($reportUserCount),
            'oneReportUserCount'       => number_format($oneReportUser),
            'moreReportUserCount'      => number_format($reportUserCount - $oneReportUser),
            'gdmHighUserCount'         => number_format($groupHighUserCount),
            'gdmHighImCoverage'        => $beforeHighGroupCount ? strval(round($gdmHigh2Low / $beforeHighGroupCount, 2) * 100) : 0,
            'gdmDiseaseImCoverage'     => $beforeDiseaseGroupCount ? strval(round($gdmDisease2Low / $beforeDiseaseGroupCount, 2) * 100) : 0,
            'gdmHighUserCoverage'      => $totalRegisterCount ? strval(round($gdmReportCount / $totalRegisterCount, 2) * 100) : 0,
            'gdmHighReportCoverage'    => $gdmReportCount ? strval(round($groupHighUserCount / $gdmReportCount, 2) * 100) : 0,
            'gdmDiseaseUserCount'      => number_format($groupDiseaseUserCount),
            'gdmDiseaseUserCoverage'   => $totalRegisterCount ? strval(round($gdmReportCount / $totalRegisterCount, 2) * 100) : 0,
            'gdmDiseaseReportCoverage' => $gdmReportCount ? strval(round($groupDiseaseUserCount / $gdmReportCount, 2) * 100) : 0,
            'toolsRes'                 => $toolsRes,
            'reportRes'                => $reportRes,
            'visitRes'                 => $visitRes,
            'hospitalName'             => $hospital['name']
        ];
    }


    private function cage($hospitalId = 0)
    {
        $where = ['hospital.id' => $hospitalId, 'attention.user_type' => 2, 'consumer.perfect_status' => 1];
        $field = "count(DISTINCT consumer.id) registerCount, count(DISTINCT report.consumer_id) reportCount, count(report.id) totalReportCount";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join('t_common_consumer_report report', 'report.consumer_id = consumer.id and report.is_delete = 0', 'left')
            ->where($where)->field($field)->find();

    }

    private function havingOneReport($hospitalId = 0)
    {
        $where = ['hospital.id' => $hospitalId];
        $field = " count(report.id) reportCount ";

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join('t_common_consumer_report report', 'report.consumer_id = consumer.id and outpatient.is_delete = 0')
            ->where($where)->group('consumer.id')->having('reportCount = 1')->field($field)->select();

        return count($res);
    }


    private function groupLabel($hospitalId = 0)
    {
        $where = [
            'hospital.id' => $hospitalId
        ];
        $field = " count(DISTINCT consumer.id) userCount, consumer.group_label ";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->where($where)->group('consumer.group_label')->field($field)->select();
    }


    private function gdm($hospitalId = 0, $model = NULL)
    {
        if ( !$model) $model = new Weixin();

        $sql = "SELECT 
                    count(DISTINCT consumer.id) userCount
                    FROM t_hospital hospital
                    INNER JOIN t_hospital_outpatient hospitalOutpatient on hospitalOutpatient.hospital_id = hospital.id
                    INNER JOIN t_attention attention on attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0
                    INNER JOIN t_wx_consumer_info consumer on consumer.id = attention.attention_user and attention.is_delete = 0        
                    INNER JOIN t_wx_user_info userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
                    INNER JOIN t_outpatient outpatient on outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0
                    INNER JOIN t_log_intervention report on report.consumer_id = consumer.id and report.is_delete = 0
                    WHERE attention.source_type = 3 and attention.user_type = 2 and attention.is_delete = 0 
                    and hospital.id = {$hospitalId} ";

        $res = $model->queryBySql($sql);

        return $res ? $res[0]['userCount'] : 0;
    }

    private function beforeGdmGroup($hospitalId = 0, $group = Constant::HIGH_RISK_GROUP, $model = NULL)
    {
        if ( !$hospitalId) return [];

        if ( !$model) $model = new Weixin();

        $sql = "SELECT  
                 count(DISTINCT log.consumer_id) userCount 
                FROM `t_hospital` `hospital` 
                INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
                INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
                INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
                INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_log_group` `log` ON `log`.`consumer_id`=consumer.id and log.is_delete = 0
                WHERE  `hospital`.`id` = {$hospitalId} and consumer.group_label = 'low_risk_group' 
                and (log.group_label = '{$group}' or log.original_group_label = '$group')";

        $res = $model->queryBySql($sql);

        return $res ? $res[0]['userCount'] : 0;
    }

    private function beforeGdmHigh($hospitalId = 0, $group = Constant::HIGH_RISK_GROUP, $model = NULL)
    {
        if ( !$hospitalId) return [];

        if ( !$model) $model = new Weixin();

        $sql = "SELECT  
                 count(DISTINCT log.consumer_id) userCount 
                FROM `t_hospital` `hospital` 
                INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
                INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
                INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
                INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0  
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_log_group` `log` ON `log`.`consumer_id`=consumer.id and log.is_delete = 0
                WHERE  `hospital`.`id` = {$hospitalId} 
                and (log.group_label = '{$group}' or log.original_group_label = '$group')";

        $res = $model->queryBySql($sql);

        return $res ? $res[0]['userCount'] : 0;
    }

    //体重
    private function weightData($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $where = [
            'hospital.id' => $hospitalId
        ];
        $field = "count(DISTINCT weight.consumer_id) userCount, count(weight.id) counts";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_consumer_weight weight", "weight.consumer_id = consumer.id and weight.is_delete = 0")
            ->where($where)->field($field)->find();
    }

    //膳食
    private function kcalData($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $where = [
            'hospital.id' => $hospitalId
        ];
        $field = "count(DISTINCT kcal.consumer_id) userCount, count(DISTINCT kcal.record_date) counts";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_user_kcal_summary kcal", "kcal.consumer_id = consumer.id and kcal.is_delete = 0")
            ->where($where)->field($field)->find();
    }

    //运动 & 血糖
    public function sbsData($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $typeArr = ['motion_record', 'blood_sugar_record'];
        $where   = [
            ['hospital.id', '=', $hospitalId],
            ['ind.report_code', 'in', $typeArr]
        ];
        $field   = " ind.report_code, count(DISTINCT res.consumer_id) userCount, count(DISTINCT res.record_date) resCount";

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_user_record_result res", "res.consumer_id = consumer.id and res.is_delete = 0")
            ->join("t_user_indicator ind", "ind.indicator_code =res.record_type ")
            ->where($where)->field($field)->group('ind.report_code')->select();

        $sportUserCount = 0;
        $sportCounts    = 0;
        $bloodUserCount = 0;
        $bloodCounts    = 0;
        foreach ($res as $r) {
            if ($r['report_code'] == 'motion_record') {          //运动
                $sportUserCount = $r['userCount'];
                $sportCounts    = $r['resCount'];
            } else if ($r['report_code'] == 'blood_sugar_record') {          //血糖
                $bloodUserCount = $r['userCount'];
                $bloodCounts    = $r['resCount'];
            }
        }

        Cache::store('redis')->set(
            sprintf(Constant::REDIS_HOSPITAL_CAGE_BLOOD_SUGAR_USER_COUNT, $hospitalId),
            $bloodUserCount,
            3600
        );
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_HOSPITAL_CAGE_BLOOD_SUGAR_RECORD_COUNT, $hospitalId),
            $bloodCounts,
            3600
        );
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_HOSPITAL_CAGE_SPORT_USER_COUNT, $hospitalId),
            $sportUserCount,
            3600
        );
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_HOSPITAL_CAGE_SPORT_RECORD_COUNT, $hospitalId),
            $sportCounts,
            3600
        );

        return [
            'sportUserCount' => $sportUserCount,
            'sportCounts'    => $sportCounts,
            'bloodUserCount' => $bloodUserCount,
            'bloodCounts'    => $bloodCounts,
        ];
    }

    //血压
    private function pressureData($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $where = [
            'hospital.id' => $hospitalId
        ];
        $field = "count(DISTINCT pre.consumer_id) userCount, count(DISTINCT pre.record_date) counts";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_consumer_blood_pressure_record pre", "pre.consumer_id = consumer.id and pre.is_delete = 0")
            ->where($where)->field($field)->find();
    }

    //医生工作 - 报告 & 随访
    private function doctorReport($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $where = ['hospital.id' => $hospitalId];
        $field = "doctor.id, doctor.real_name realName, count(report.id) reportCount ";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_wx_doctor_info doctor', 'doctor.hospital_id = hospital.id and doctor.is_delete = 0')
            ->join('t_common_consumer_report report', 'report.doctor_id = doctor.id and report.is_delete = 0 and report.is_save = 1')
            ->where($where)->group('doctor.id')->order('reportCount desc')->field($field)->select();
    }

    private function systemReport($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $sql = "SELECT  
             count(report.id) reportCount 
            FROM `t_hospital` `hospital` 
            INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
            INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
            INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
            INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
            INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
            INNER JOIN `t_common_consumer_report` `report` ON `report`.`consumer_id`=consumer.id and report.is_delete = 0 and report.is_save = 1
            WHERE  `hospital`.`id` = {$hospitalId}  and ( report.doctor_id = 0 or report.doctor_id is NULL )";

        $res = (new Weixin())->queryBySql($sql);

        return $res ? $res[0]['reportCount'] : 0;
    }


    //随访
    private function doctorVisit($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $where = ['hospital.id' => $hospitalId];
        $field = "doctor.id, doctor.real_name realName, count(visit.id) visitCount ";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_wx_doctor_info doctor', 'doctor.hospital_id = hospital.id and doctor.is_delete = 0')
            ->join('t_consumer_visit visit', 'visit.create_by = doctor.id and visit.is_delete = 0 ')
            ->where($where)->group('doctor.id')->order('visitCount desc')->field($field)->select();
    }

    private function systemVisit($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $sql = "SELECT  
             count(visit.id) visitCount 
            FROM `t_hospital` `hospital` 
            INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
            INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
            INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
            INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
            INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
            INNER JOIN `t_consumer_visit` `visit` ON `visit`.`consumer_id`=consumer.id and visit.is_delete = 0 
            WHERE  `hospital`.`id` = {$hospitalId}  and ( visit.create_by = 0 or visit.create_by is NULL )";

        $res = (new Weixin())->queryBySql($sql);

        return $res ? $res[0]['visitCount'] : 0;
    }

    /**
     * 用户注册趋势
     */
    public function registerTrend(array $params)
    {
        $hospitalCode = !empty($params['hospitalCode']) ? $params['hospitalCode'] : NULL;
        $hospitalId   = $this->decryptHospitalCode($hospitalCode);

        if ( !$hospitalId || !is_numeric($hospitalId)) return [];

        $num       = -10;
        $type      = !empty($params['type']) ? $params['type'] : 0;      //分组类型 - 0：日；1：周；2：月
        $startDate = !empty($params['startDate']) ? $params['startDate'] : NULL;
        $endDate   = !empty($params['endDate']) ? $params['endDate'] : date('Y-m-d H:i:s');
        switch ($type) {
            case 0:             //日
                $group = " date_format(consumer.reg_time, '%Y.%m.%d') ";
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " day"));
                break;
            case 1:             //周
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " weeks"));
                $group = " date_format(consumer.reg_time, '%Y第%u周') ";
                break;
            case 2:             //月
                $group = " date_format(consumer.reg_time, '%Y.%m') ";
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " month"));

                break;
        }

        $where = [
            ['hospital.id', '=', $hospitalId],
            ['consumer.reg_time', '>=', $startDate],
            ['consumer.reg_time', '<=', $endDate],
        ];
        $field = " {$group} date, count(DISTINCT consumer.id) count  ";

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->where($where)->group($group)->field($field)->select();

        $total = $res ? array_sum(array_column($res, 'count')) : 0;

        return [
            'list'    => array_column($res, 'count'),
            'dateArr' => array_column($res, 'date'),
            'avg'     => $res ? number_format(ceil($total / count($res))) : 0
        ];
    }

    /**
     * 报告类型分布
     */
    public function reportData(array $params)
    {
        $hospitalCode = !empty($params['hospitalCode']) ? $params['hospitalCode'] : NULL;
        $hospitalId   = $this->decryptHospitalCode($hospitalCode);

        if ( !$hospitalId || !is_numeric($hospitalId)) return [];

        $type      = !empty($params['type']) ? $params['type'] : 0;      //分组类型 - 0：日；1：周；2：月
        $endDate   = date('Y-m-d H:i:s');
        $startDate = date('Y-m-d');
        switch ($type) {
            case 1:             //周
                $day       = date('w');
                $startDate = date('Y-m-d', strtotime('-' . $day . ' days'));
                break;
            case 2:             //月
                $startDate = date('Y-m-01');
                break;
        }

        $where = [
            ['hospital.id', '=', $hospitalId],
            ['report.report_date', '>=', $startDate],
            ['report.report_date', '<=', $endDate],
            ['report.type', '<>', ""],
        ];
        $field = "  case report.type 
                    when 'weight' then '孕期体重增长干预指导' 
                    when 'risk' then '营养风险筛查及干预指导' 
                    when 'pregnancyEvaluation' then '孕前营养风险筛查及干预指导' 
                    when 'gdm' then 'GDM风险筛查及干预指导' 
                    when 'ffq' then 'FFQ-营养评估及干预指导' 
                    when 'pregnancyFfq' then '孕前营养评估' 
                    when 'blood' then '血糖预防报告' 
                    when 'accurate' then '24小时膳食回顾法-营养评估及干预指导' 
                    when 'gdmAccurate' then '24小时膳食回顾法-GDM患者营养评估及干预指导' 
                    when 'dietaryGuidanceReport' then '膳食指导报告列表' 
                    else '' end as reportType, 
                    report.type rt,
                    count(report.id) reportCount,
                    GROUP_CONCAT(DISTINCT(consumer.id)) consumerIds";
        $res   = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_wx_user_info userinfo', 'userinfo.id = consumer.user_id AND userinfo.user_type = 1 AND userinfo.is_delete = 0 ')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_common_consumer_report report", "report.consumer_id = consumer.id and outpatient.is_delete = 0", 'left')
            ->where($where)->group("report.type")->field($field)->select();

        $registerCount = Cache::store('redis')->get(sprintf(Constant::REDIS_HOSPITAL_REGISTER_CONSUMER_COUNT, $hospitalId));
        if ( !$registerCount) {
            $regRes        = $this->cage($hospitalId);
            $registerCount = $regRes ? $regRes['registerCount'] : 0;
        }

        $model       = new Weixin();
        $gdmGroupRes = $this->gdmGroupData($hospitalId, $startDate, $endDate, $model);
        $gdmGroup    = [];
        $gdmList     = [];
        foreach ($gdmGroupRes as $r) {
            $gdmGroup[] = $r['currentGroup'];
            $gdmList[]  = $r['userCount'];
        }

        $riskGroupRes = $this->riskGroupData($hospitalId, $startDate, $endDate, $model);
        $riskGroup    = [];
        $riskList     = [];
        foreach ($riskGroupRes as $r) {
            $riskGroup[] = $r['currentGroup'];
            $riskList[]  = $r['userCount'];
        }

        $weightGroupRes = $this->weightGroupData($hospitalId, $startDate, $endDate, $model);
        $weightGroup    = [];
        $weightList     = [];
        foreach ($weightGroupRes as $r) {
            $weightGroup[] = $r['weightFlag'];
            $weightList[]  = $r['userCount'];
        }

        $consumerIdArr        = array_column($res, 'consumerIds');
        $amConsumers          = implode(',', array_values($consumerIdArr));
        $amConsumerArr        = explode(',', $amConsumers);
        $totalReportUserCount = count(array_unique($amConsumerArr));

        $reportIconArr             = [];
        $reportUserCount           = [];
        $reportUserCountProportion = [];
        foreach ($res as $r) {
            $c                           = count(explode(',', $r['consumerIds']));
            $reportUserCount[]           = $c;
            $reportUserCountProportion[] = $totalReportUserCount ? strval(round($c / $totalReportUserCount, 2) * 100) : 0;
            $reportIconArr[]             = !empty(Constant::CAGE_REPORT_ICON[$r['rt']]) ? Constant::CAGE_REPORT_ICON[$r['rt']] : '';
            unset($r['rt']);
        }
        $pieChartRes = [
            'reportType'          => array_column($res, 'reportType'),
            'list'                => array_column($res, 'reportCount'),
            'userCount'           => $reportUserCount,
            'userCountProportion' => $reportUserCountProportion,
            'iconArr'             => $reportIconArr
        ];

        return [
            'pieChartRes'          => $pieChartRes,
            'totalRegisterCount'   => $registerCount,
            'totalReportUserCount' => $totalReportUserCount,
            'gdmGroupRes'          => ['gdmGroup' => $gdmGroup, 'list' => $gdmList],
            'riskGroupRes'         => ['riskGroup' => $riskGroup, 'list' => $riskList],
            'weightGroupRes'       => ['weightGroup' => $weightGroup, 'list' => $weightList],
        ];
    }

    //gdm报告分组统计
    private function gdmGroupData($hospitalId = 0, $startDate = NULL, $endDate = NULL, $model = NULL)
    {
        if ( !$hospitalId) return [];

        if ( !$model) $model = new Weixin();

        $sql = "SELECT  
                case report.current_group
                    when 'disease_group' then '疾病组' 
                    when 'high_risk_group' then '高危组' 
                    when 'low_risk_group' then '低危组' 
                    when 'other_disease_group' then '其他疾病组'  
                    else '' end as currentGroup, 
                 count(DISTINCT report.consumer_id) userCount 
                FROM `t_hospital` `hospital` 
                INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
                INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
                INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
                INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_log_intervention` `report` ON `report`.`consumer_id`=consumer.id and report.is_delete = 0 and report.is_save = 1 
                WHERE  `hospital`.`id` = {$hospitalId}  and report.pregnancy_state = 'pregnant' and report.extra_type = 0 
                and report.create_time >= '{$startDate}' and report.create_time <= '{$endDate}'
                GROUP BY report.current_group";

        return $model->queryBySql($sql);
    }

    //营养高危报告分组统计
    private function riskGroupData($hospitalId = 0, $startDate = NULL, $endDate = NULL, $model = NULL)
    {
        if ( !$hospitalId) return [];

        if ( !$model) $model = new Weixin();

        $sql = "SELECT  
                case report.group_label
                     when 'low_risk_group' then '低危' 
                    when 'high_risk_group' then '高危'
                    else '' end as currentGroup, 
                 count(DISTINCT report.consumer_id) userCount 
                FROM `t_hospital` `hospital` 
                INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
                INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
                INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
                INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_risk_screening_result` `report` ON `report`.`consumer_id`=consumer.id and report.is_delete = 0 and report.is_save = 1
                WHERE  `hospital`.`id` = {$hospitalId}  
                and report.create_time >= '{$startDate}' and report.create_time <= '{$endDate}'
                GROUP BY report.group_label";

        return $model->queryBySql($sql);
    }

    //体重报告分组统计
    private function weightGroupData($hospitalId = 0, $startDate = NULL, $endDate = NULL, $model = NULL)
    {
        if ( !$hospitalId) return [];

        if ( !$model) $model = new Weixin();

        $sql = "SELECT  
                case report.weight_flag
                     when 1 then '超重' 
                    when 2 then '低体重' 
                    else '正常' end as weightFlag, 
                 count(DISTINCT report.consumer_id) userCount 
                FROM `t_hospital` `hospital` 
                INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
                INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
                INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
                INNER JOIN `t_wx_user_info` userInfo on userInfo.id = consumer.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0 
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_weight_report` `report` ON `report`.`consumer_id`=consumer.id and report.is_delete = 0 and report.is_save = 1
                WHERE  `hospital`.`id` = {$hospitalId}  
                and report.create_time >= '{$startDate}' and report.create_time <= '{$endDate}'
                GROUP BY report.weight_flag";

        return $model->queryBySql($sql);
    }

    private function decryptHospitalCode($hospitalCode = '')
    {
        if ( !$hospitalCode) return '';

        $salt = config('app.hospital_cage_salt');

        $decryptCode = base64_decode($hospitalCode);

        return str_replace($salt, '', $decryptCode);
    }
}