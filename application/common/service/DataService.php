<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/10 14:46
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\doctor\model\ClinicalModel;
use app\doctor\model\DataModel;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use think\Db;
use think\facade\Cache;

class DataService
{

    private $param;

    public function dataObtain($param, $hospitalOutpatientId, $operation = 1)
    {

        $page     = isset($param['page']) && $param['page'] ? $param['page'] : 1;
        $pageSize = isset($param['pageSize']) && $param['pageSize'] ? $param['pageSize'] : 10;
        $switch   = $param['type'];

        $this->param = $param;
        $where       = $this->compose($param);
        if ($operation == 1) {
            return $this->dataPaginate($switch, $where, $hospitalOutpatientId, $page, $pageSize, 1);
        } else {
            //TODO 导出逻辑加入
            return $this->dataPaginate($switch, $where, $hospitalOutpatientId, $page, $pageSize, 2);
        }
    }

    private function dataPaginate($switch, $where, $hospitalOutpatientId, $page, $pageSize, $opt)
    {
        $dataModel = new DataModel();
        switch ($switch) {
            case 'risk_base' :
                $obj    = $dataModel->riskBaseData($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array  = $result->toArray();
                $data   = $this->calculateConvert($array['data']);
                $data   = $this->clinical($data);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'risk_info_detail' :
                $obj    = $dataModel->riskInfoDetail($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array  = $result->toArray();
                $data   = $this->calculateConvert($this->assemble($array['data']));

                if ($opt == 2) return $data;
                $total = $dataModel->countRiskInfoDetail($where, $hospitalOutpatientId);

                return ['page' => getPage($page, $pageSize, $total[0]['num']), 'data' => $data];
                break;
            case 'ffq_and_gdm' :

                $having = 'res IS NOT NULL';
                if (isset($this->param['startTime']) && $this->param['startTime'] != NULL) {
                    $having .= " and screeningTime >=  '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != NULL) {
                    $having .= " and screeningTime <= '{$this->param['endTime']}'";
                }
                $obj = $dataModel->ffqAndGdm($having, $hospitalOutpatientId);
                $obj->limit(($page - 1) * $pageSize, $pageSize);
                $result = $obj->select();
                $data   = $this->calculateConvert($result);

                if ($opt == 2) return $data;

                $total = $dataModel->countFfqAndGdm($having, $hospitalOutpatientId);

                return ['page' => getPage($page, $pageSize, $total['countNum']), 'data' => $data];
                break;
            case 'doctor_operation_record' :

                $obj    = $dataModel->doctorOperationRecord($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);

                if ($opt == 2) return $result->toArray()['data'];

                return $result;
                break;
            case 'weight_record_data' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != NULL) {
                    $having .= " and result.update_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != NULL) {
                    $having .= " and result.update_time <= '{$this->param['endTime']}'";
                }
                if (isset($this->param['groupLabel']) && $this->param['groupLabel'] != NULL) {
                    $having .= " and result.group_label = '{$this->param['groupLabel']}'";
                }
                $obj = $dataModel->weightRecordData($where, $having, $hospitalOutpatientId);
                $obj->limit(($page - 1) * $pageSize, $pageSize);
                $result = $obj->select();
                $data   = $this->clinical($this->calculateShouldNum($this->calculateConvert($this->assemble($result))));

                if ($opt == 2) return $data;

                $total = $dataModel->countWeightRecordData($where, $having, $hospitalOutpatientId);

                return ['page' => getPage($page, $pageSize, $total['countNum']), 'data' => $data];
                break;
            case 'variety_illness' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != NULL) {
                    $having .= " and create_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != NULL) {
                    $having .= " and create_time <= '{$this->param['endTime']}'";
                }
                $obj = $dataModel->varietyIllness($having, $hospitalOutpatientId);
                (isset($this->param['groupLabel']) && $this->param['groupLabel'] != NULL) && ($obj->where(['consumerInfo.group_label' => $this->param['groupLabel']]));
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array  = $result->toArray();
                $data   = $this->clinical($this->calculateConvert($array['data']));

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'variety_statistic' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != NULL) {
                    $having .= " and create_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != NULL) {
                    $having .= " and create_time <= '{$this->param['endTime']}'";
                }
                $obj = $dataModel->countVarietyIllness($having, $hospitalOutpatientId);
                (isset($this->param['groupLabel']) && $this->param['groupLabel'] != NULL) && ($obj->where(['consumerInfo.group_label' => $this->param['groupLabel']]));
                $data   = $obj->select();
                $result = [
                    Constant::LOW_RISK_GROUP      => 0,
                    Constant::HIGH_RISK_GROUP     => 0,
                    Constant::DISEASE_GROUP       => 0,
                    Constant::OTHER_DISEASE_GROUP => 0,
                ];
                foreach ($data as $i => $v) {
                    $result[$v['groupLabel']] = $v['total'];
                }

                return $result;
                break;
            case 'delivery_result' :

                $having = $this->deliveryIllnessType();
                $obj    = $dataModel->delivery($where, $having, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array  = $result->toArray();
                $data   = $this->calculateConvert($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'delivery_statistic' :
                $having   = $this->deliveryIllnessType();
                $obj      = $dataModel->deliveryStatistic($where, $having, $hospitalOutpatientId);
                $babyInfo = $obj->select();
                $result   = [
                    'macrosomia'        => 0,
                    'prematureOrInfant' => 0,
                    'cesareanDelivery'  => 0
                ];
                if ( !empty($babyInfo)) {
                    $result['macrosomia']        = $babyInfo[0]['deliveryTotal'] == 0 ? 0 :
                        strval(round($babyInfo[0]['macrosomiaNum'] / $babyInfo[0]['deliveryTotal'], 4) * 100);
                    $result['prematureOrInfant'] = $babyInfo[0]['deliveryTotal'] == 0 ? 0 :
                        strval(round($babyInfo[0]['prematureOrInfant'] / $babyInfo[0]['deliveryTotal'], 4) * 100);
                    $result['cesareanDelivery']  = $babyInfo[0]['total'] == 0 ? 0 :
                        strval(round($babyInfo[0]['deliveryMethod'] / $babyInfo[0]['total'], 4) * 100);
                }

                return $result;
                break;
            case 'weight_exception_risk' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != NULL) {
                    $having .= " and result.update_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != NULL) {
                    $having .= " and result.update_time <= '{$this->param['endTime']}'";
                }
                if (isset($this->param['groupLabel']) && $this->param['groupLabel'] != NULL) {
                    $having .= " and result.group_label = '{$this->param['groupLabel']}'";
                }
                $obj = $dataModel->weightExceptionRisk($where, $having, $hospitalOutpatientId);
                $obj->limit(($page - 1) * $pageSize, $pageSize);
                $result = $obj->select();
                $data   = $this->calculateConvert($this->assemble($result));

                if ($opt == 2) return $data;
                $count = $dataModel->countWeightExceptionRisk($where, $having, $hospitalOutpatientId);

                return ['page' => getPage($page, $pageSize, $count[0]['countNum']), 'data' => $data];
                break;
            case 'laboratory_data' :

                break;
            case 'statistics' :
                $result = $dataModel->statistics($where, $hospitalOutpatientId);

                return $result;
                break;
            case 'weight_exception_statistics' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != NULL) {
                    $having .= " and result.update_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != NULL) {
                    $having .= " and result.update_time <= '{$this->param['endTime']}'";
                }
                if (isset($this->param['groupLabel']) && $this->param['groupLabel'] != NULL) {
                    $having .= " and result.group_label = '{$this->param['groupLabel']}'";
                }
                $obj       = $dataModel->weightExceptionRisk($where, $having, $hospitalOutpatientId);
                $exception = $obj->field('warning.remark, count(DISTINCT(`consumerInfo`.`id` )) total')->group('warning.remark')->select();
//                $obj = $dataModel->weightExceptionStatistics($where, $having, $hospitalOutpatientId);
//                $exception = $obj->field('warning.remark, count(1) total')->group('warning.remark')->select();

                $result = [
                    'overmuch'  => [
                        'total'         => 0,
                        'highRiskGroup' => 0,
                        'lowRiskGroup'  => 0,
                    ],
                    'toolittle' => [
                        'total'         => 0,
                        'highRiskGroup' => 0,
                        'lowRiskGroup'  => 0,
                    ],
                ];
                if ( !empty($exception)) {
                    foreach ($exception as $item => $value) {
                        if ($value['remark'] == '增重过多') $result['overmuch']['total'] = $value['total'];
                        if ($value['remark'] == '增重过少') $result['toolittle']['total'] = $value['total'];
                    }
                }
                $group      = $dataModel->weightExceptionRisk($where, $having, $hospitalOutpatientId);
                $groupLabel = $group->field('result.group_label, warning.remark, COUNT(DISTINCT(`consumerInfo`.`id` )) total')->group('result.group_label, warning.remark')->select();
//                $group = $dataModel->weightExceptionStatistics($where, $having, $hospitalOutpatientId);
//                $groupLabel = $group->field('result.group_label, warning.remark, COUNT(1) total')->group('result.group_label, warning.remark')->select();
                if ( !empty($groupLabel)) {
                    foreach ($groupLabel as $item => $value) {
                        if ($value['remark'] == '增重过多') $result['overmuch'][CommonUtil::convertUnderline1($value['group_label'])] = $value['total'];
                        if ($value['remark'] == '增重过少') $result['toolittle'][CommonUtil::convertUnderline1($value['group_label'])] = $value['total'];
                    }
                }

                return $result;
                break;
            default :

        }
    }

    private function compose($param)
    {

        $where = [];
        if (isset($param['startTime']) && $param['startTime'] != NULL) {
            array_push($where, ['result.update_time', '>=', "{$param['startTime']}"]);
        }
        if (isset($param['endTime']) && $param['endTime'] != NULL) {
            array_push($where, ['result.update_time', '<=', "{$param['endTime']}"]);
        }
        if (isset($param['groupLabel']) && $param['groupLabel'] != NULL) {
            array_push($where, ['result.group_label', '=', $param['groupLabel']]);
        }
        if (isset($param['gestational']) && $param['gestational'] != NULL) {
            list($s, $e) = convertGestational($param['gestational']);
            array_push($where, ['consumerInfo.last_menstrual', '>=', $s]);
            array_push($where, ['consumerInfo.last_menstrual', '<=', $e]);
        }
        if (isset($param['attendingGroup']) && $param['attendingGroup'] != NULL) {
            array_push($where, ['consumerInfo.attending_group', '=', $param['attendingGroup']]);
        }
        if (isset($param['instructType']) && $param['instructType'] != NULL) {
            array_push($where, ['result.type', '=', $param['instructType']]);
        }
        if (isset($param['doctorId']) && $param['doctorId'] != NULL) {
            array_push($where, ['result.doctor_id', '=', $param['doctorId']]);
        }
        if (isset($param['illnessList']) && $param['illnessList'] != NULL && is_array($param['illnessList'])) {
            // array_push($where, ['illness.illness', 'in', $param['illnessList']]);
            $where['illnessList'] = $param['illnessList'];
        }

        return $where;
    }

    private function assemble($data)
    {
        $riskScreening = (new HospitalModel())->queryDataDict('risk_screening_illness', []);
        $illness       = [];
        $sub           = [];
        foreach ($riskScreening as $item => $value) {
            $illness[$value['item_key']] = $value;
            $sub[$value['item_value1']]  = $value['item_value1'];
        }

        foreach ($data as $item => $value) {
            foreach ($sub as $i1 => $v1) {
                $data[$item][$i1] = [];
            }

            $illnessList = explode(',', $value['illnessList']);
            foreach ($illnessList as $i2 => $v2) {
                if (isset($illness[$v2])) {
                    array_push($data[$item][$illness[$v2]['item_value1']], $illness[$v2]['item_value']);
                }
            }
        }

        return $data;
    }

    private function calculateConvert($data)
    {

        foreach ($data as $item => $value) {
            $data[$item]['bmi'] = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);

            if ( !empty($value['isBorn'])) {
                $gestationalWeek = '';
            } else {
                $gestationalWeek = gestationalWeek($value['lastMenstrual']);
            }
            $data[$item]['gestationalWeek'] = $gestationalWeek;
            $data[$item]['age']             = birthday($value['birthDate']);

            $deliveryResult = '';
            if (isset($value['deliveryResult']) && !empty(Constant::CONSUMER_DELIVERY_RESULT_ENUM[$value['deliveryResult']])) {
                $deliveryResult = Constant::CONSUMER_DELIVERY_RESULT_ENUM[$value['deliveryResult']];
            }
            $data[$item]['deliveryResult'] = $deliveryResult;
            if (isset($value['deliveryNum'])) {
                $deliveryNum                = $value['deliveryNum'] + 1;
                $data[$item]['deliveryNum'] = Constant::CN_NUM[$deliveryNum];
            }

            if (empty($value['registrationNumber']) && !empty($value['cRegistrationNumber'])) {
                $data[$item]['registrationNumber'] = $value['cRegistrationNumber'];
            }
            if (empty($value['pregnancyWeight']) && !empty($value['cPregnancyWeight'])) {
                $data[$item]['pregnancyWeight'] = $value['cPregnancyWeight'];
            }
            if (empty($value['lastMenstrual']) && !empty($value['cLastMenstrual'])) {
                $data[$item]['lastMenstrual'] = $value['cLastMenstrual'];
            }

            if (isset($value['groupLabel'])) $data[$item]['groupLabel'] = Constant::GROUP_LIST[$value['groupLabel']];
        }

        return $data;
    }

    private function calculateShouldNum($data)
    {

        $ids = [];
        foreach ($data as $item => $value) {
            array_push($ids, $value['consumerId']);
        }

        $dataModel      = new DataModel();
        $mapper         = $dataModel->countWeightNumber($ids);
        $consumerMapper = [];
        foreach ($mapper as $item => $value) {
            $consumerMapper[$value['consumer_id']] = $value['num'];
        }

        foreach ($data as $item => $value) {
            $pregnancy                = week($value['lastMenstrual'], strtotime(date('Y-m-d', strtotime($value['perfectTime']))), 1);
            $data[$item]['shouldNum'] = 40 - $pregnancy + 1;
            if (isset($consumerMapper[$value['consumerId']])) {
                $data[$item]['fillNum'] = $consumerMapper[$value['consumerId']];
            } else {
                $data[$item]['fillNum'] = 0;
            }
        }

        return $data;
    }

    private function deliveryIllnessType()
    {
        $having = ' 1 = 1 ';
        if (isset($this->param['deliveryIllnessType']) && $this->param['deliveryIllnessType'] != '') {
            switch ($this->param['deliveryIllnessType']) {
                case 'macrosomia' :
                    $having = 'result.macrosomia_num != 0';
                    break;
                case 'prematureOrInfant' :
                    $having = 'result.premature_or_infant != 0';
                    break;
                case 'cesareanDelivery' :
                    $having = 'result.delivery_method = 1';
                    break;
            }
        }

        return $having;
    }

    private function clinical($data)
    {

        $idList = [];
        foreach ($data as $item => $value) {
            array_push($idList, $value['consumerId']);
        }

        $clinicalModel = new ClinicalModel();
        $clinicalList  = $clinicalModel->selectClinical($idList);
        $clinical      = [];
        foreach ($clinicalList as $item => $value) {
            if (isset($clinical[$value['consumerId']])) {
                array_push($clinical[$value['consumerId']], $value['clinicalTag']);
            } else {
                $clinical[$value['consumerId']] = [];
                array_push($clinical[$value['consumerId']], $value['clinicalTag']);
            }
        }

        foreach ($data as $item => $value) {
            $data[$item]['clinicalList'] = [];

            if (isset($clinical[$value['consumerId']])) {
                $data[$item]['clinicalList'] = $clinical[$value['consumerId']];
            }
        }

        return $data;
    }

    /**
     * 医院注册数
     */
    public function registerCount($hospitalId = 0, $type = NULL)
    {
        if ( !$hospitalId) return 0;

        $where = [
            ['hospital.id', '=', $hospitalId]
        ];

        $present = date('Y-m-d');
        switch ($type) {
            case 'day':         //当日
                $where[] = ['consumer.reg_time', '>=', $present];
                break;
            case 'week':            //当周
                $first     = 1;//第一天为周一则为1，第一天为周末为0
                $w         = date("w") ? date("w") - $first : 6;
                $weekStart = date('Y-m-d 00:00:00', strtotime("$present-$w" . "days"));
                $where[]   = ['consumer.reg_time', '>=', $weekStart];
                break;
            case 'month':
                $firstDay = date('Y-m-01 00:00:00', time());
                $where[]  = ['consumer.reg_time', '>=', $firstDay];
                break;
        }

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->where($where)->field('count(DISTINCT(consumer.id)) num')->find();

        return $res ? $res['num'] : 0;
    }

    /**
     * 医院报告数
     */
    public function reportCount($hospitalId = 0, $type = NULL)
    {
        if ( !$hospitalId) return 0;

        $where = [
            ['hospital.id', '=', $hospitalId]
        ];

        $present = date('Y-m-d');
        switch ($type) {
            case 'day':         //当日
                $where[] = ['report.report_date', '=', $present];
                break;
            case 'week':            //当周
                $first     = 1;//第一天为周一则为1，第一天为周末为0
                $w         = date("w") ? date("w") - $first : 6;
                $weekStart = date('Y-m-d', strtotime("$present-$w" . "days"));
                $where[]   = ['report.report_date', '>=', $weekStart];
                break;
            case 'month':
                $firstDay = date('Y-m-01', time());
                $where[]  = ['report.report_date', '>=', $firstDay];
                break;
        }

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join('t_common_consumer_report report', 'report.consumer_id = consumer.id and outpatient.is_delete = 0')
            ->where($where)->field('count(report.id) num')->find();

        return $res ? $res['num'] : 0;
    }

    /**
     * 医院随访数
     */
    public function visitCount($hospitalId = 0, $type = NULL)
    {
        if ( !$hospitalId) return 0;

        $where = [
            ['hospital.id', '=', $hospitalId],
            ['push.temp_id', 'in', [Constant::AUTO_VISIT_TEMPLATE, Constant::VISIT_TEMPLATE]]
        ];

        $present = date('Y-m-d');
        switch ($type) {
            case 'day':         //当日
                $where[] = ['push.push_time', '=', $present];
                break;
            case 'week':            //当周
                $first     = 1;//第一天为周一则为1，第一天为周末为0
                $w         = date("w") ? date("w") - $first : 6;
                $weekStart = date('Y-m-d', strtotime("$present-$w" . "days"));
                $where[]   = ['push.push_time', '>=', $weekStart];
                break;
            case 'month':
                $firstDay = date('Y-m-01', time());
                $where[]  = ['push.push_time', '>=', $firstDay];
                break;
        }

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join('t_wx_pushnoticebatch push', 'push.target_id = consumer.id and push.user_type = 1 and push.is_delete = 0 and push.op_status = 0')
            ->where($where)->field('count(push.id) num')->find();

        return $res ? $res['num'] : 0;
    }


    /**
     * 驾驶舱
     */
    public function cageData($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $res                = $this->cage($hospitalId);                 //注册 & 报告数
        $totalRegisterCount = $res ? $res['registerCount'] : 0;
        $reportUserCount    = $res ? $res['reportCount'] : 0;
//        $totalReportCount   = $res ? $res['totalReportCount'] : 0;      //报告总数
        $oneReportUser = $this->havingOneReport($hospitalId);          //一次报告用户数

        $gdmHighRes          = $this->gdm($hospitalId);                         //gdm高危组
        $highUserCount       = $gdmHighRes ? $gdmHighRes['userCount'] : 0;
        $highReportUserCount = $gdmHighRes ? $gdmHighRes['reportCount'] : 0;

        $gdmDiseaseRes          = $this->gdm($hospitalId, Constant::DISEASE_GROUP);     //gdm疾病组
        $diseaseUserCount       = $gdmDiseaseRes ? $gdmDiseaseRes['userCount'] : 0;
        $diseaseReportUserCount = $gdmDiseaseRes ? $gdmDiseaseRes['reportCount'] : 0;

        //工具记录
        $weightRes       = $this->weightData($hospitalId);        //体重
        $weightUserCount = isset($weightRes['userCount']) ? $weightRes['userCount'] : 0;
        $weightCounts    = isset($weightRes['counts']) ? $weightRes['counts'] : 0;

        $kcalRes       = $this->kcalData($hospitalId);        //膳食
        $kcalUserCount = isset($kcalRes['userCount']) ? $kcalRes['userCount'] : 0;
        $kcalCounts    = isset($kcalRes['counts']) ? $kcalRes['counts'] : 0;

        $sbsRes         = $this->sbsData($hospitalId);        //运动 & 血糖
        $sportUserCount = isset($sbsRes['sportsUserCount']) ? $sbsRes['sportsUserCount'] : 0;
        $sportCounts    = isset($sbsRes['sportsCounts']) ? $sbsRes['sportsCounts'] : 0;
        $bloodUserCount = isset($sbsRes['bloodUserCount']) ? $sbsRes['bloodUserCount'] : 0;
        $bloodCounts    = isset($sbsRes['bloodCounts']) ? $sbsRes['bloodCounts'] : 0;

        $pressureRes = $this->pressureData($hospitalId);        //血压
        $bpUserCount = isset($pressureRes['userCount']) ? $pressureRes['userCount'] : 0;
        $bpCounts    = isset($pressureRes['counts']) ? $pressureRes['counts'] : 0;

        $toolsRes = [
            'weightUserCount' => number_format($weightUserCount),
            'weightCoverage'  => $totalRegisterCount ? strval(round($weightUserCount / $totalRegisterCount, 2) * 100) : 0,
            'weightUserAvg'   => $weightUserCount ? strval(round($weightCounts / $weightUserCount, 1)) : 0,
            'kcalUserCount'   => number_format($kcalUserCount),
            'kcalCoverage'    => $totalRegisterCount ? strval(round($kcalUserCount / $totalRegisterCount, 2) * 100) : 0,
            'kcalUserAvg'     => $kcalUserCount ? strval(round($kcalCounts / $kcalUserCount, 1)) : 0,
            'sportUserCount'  => number_format($sportUserCount),
            'sportCoverage'   => $totalRegisterCount ? strval(round($sportUserCount / $totalRegisterCount, 2) * 100) : 0,
            'sportUserAvg'    => $sportUserCount ? strval(round($sportCounts / $sportUserCount, 1)) : 0,
            'bsUserCount'     => number_format($bloodUserCount),
            'bsCoverage'      => $totalRegisterCount ? strval(round($bloodUserCount / $totalRegisterCount, 2) * 100) : 0,
            'bsUserAvg'       => $bloodUserCount ? strval(round($bloodCounts / $bloodUserCount, 1)) : 0,
            'bpUserCount'     => number_format($bpUserCount),
            'bpCoverage'      => $totalRegisterCount ? strval(round($bpUserCount / $totalRegisterCount, 2) * 100) : 0,
            'bpUserAvg'       => $bpUserCount ? strval(round($bpCounts / $bpUserCount, 1)) : 0,
        ];

        //医生开具报告
        $limit = 3;
        $doctorReportRes   = $this->doctorReport($hospitalId);
        $doctorArr         = [];
        $reportArr         = [];
        $doctorReportCount = 0;
        foreach ($doctorReportRes as $k => $v) {
            if ($k < $limit) {
                $doctorArr[] = $v['realName'];
                $reportArr[] = $v['reportCount'];
            } else {
                $docName      = '其他';
                $doctorArr[$limit] = $docName;
                $otherCount   = isset($reportArr[$limit]) ? $reportArr[$limit] : 0;
                $reportArr[$limit] = $v['reportCount'] + $otherCount;
            }
            $doctorReportCount += $v['reportCount'];
        }
        $systemReportCount = $this->systemReport($hospitalId);              //系统报告数
        $totalReportCount  = $systemReportCount + $doctorReportCount;
        $reportRes         = [
            'doctorChartRes'    => ['doctorArr' => $doctorArr, 'list' => $reportArr],
            'totalReportCount'  => number_format($totalReportCount),
            'doctorReportCount' => number_format($doctorReportCount),
            'systemReportCount' => number_format($systemReportCount),
            'doctorProportion'  => $totalReportCount ? strval(round($doctorReportCount / $totalReportCount, 2) * 100) : 0,
            'systemProportion'  => $totalReportCount ? strval(round($systemReportCount / $totalReportCount, 2) * 100) : 0,
        ];

        //随访
        $doctorVisitRes   = $this->doctorVisit($hospitalId);
        $systemVisitCount = $this->systemVisit($hospitalId);
        $doctorArr        = [];
        $visitArr         = [];
        $doctorVisitCount = 0;
        foreach ($doctorVisitRes as $k => $v) {
            if ($k < $limit) {
                $doctorArr[] = $v['realName'];
                $visitArr[]  = $v['visitCount'];
            } else {
                $docName      = '其他';
                $doctorArr[$limit] = $docName;
                $otherCount   = isset($visitArr[$limit]) ? $visitArr[$limit] : 0;
                $visitArr[$limit]  = $v['visitCount'] + $otherCount;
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
            'gdmHighUserCount'         => number_format($highUserCount),
            'gdmHighUserCoverage'      => $totalRegisterCount ? strval(round($highReportUserCount / $totalRegisterCount, 2) * 100) : 0,
            'gdmHighReportCoverage'    => $highReportUserCount ? strval(round($highUserCount / $highReportUserCount, 2) * 100) : 0,
            'gdmDiseaseUserCount'      => number_format($diseaseUserCount),
            'gdmDiseaseUserCoverage'   => $totalRegisterCount ? strval(round($diseaseReportUserCount / $totalRegisterCount, 2) * 100) : 0,
            'gdmDiseaseReportCoverage' => $diseaseReportUserCount ? strval(round($diseaseUserCount / $diseaseReportUserCount, 2) * 100) : 0,
            'toolsRes'                 => $toolsRes,
            'reportRes'                => $reportRes,
            'visitRes'                 => $visitRes
        ];
    }


    private function cage($hospitalId = 0)
    {
        $where = ['hospital.id' => $hospitalId];
        $field = "count(DISTINCT consumer.id) registerCount, count(DISTINCT report.consumer_id) reportCount, count(report.id) totalReportCount";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join('t_common_consumer_report report', 'report.consumer_id = consumer.id and report.is_delete = 0')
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
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join('t_common_consumer_report report', 'report.consumer_id = consumer.id and outpatient.is_delete = 0')
            ->where($where)->group('consumer.id')->having('reportCount = 1')->field($field)->select();

        return count($res);
    }

    private function gdm($hospitalId = 0, $group = Constant::HIGH_RISK_GROUP)
    {
        $where = [
            'hospital.id'          => $hospitalId,
            'consumer.group_label' => $group
        ];
        $field = " count(DISTINCT consumer.id) userCount, count(DISTINCT report.consumer_id) reportCount ";

        return Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_common_consumer_report report", "report.consumer_id = consumer.id and outpatient.is_delete = 0 and report.type = 'gdm'")
            ->where($where)->field($field)->find();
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
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_user_kcal_summary kcal", "kcal.consumer_id = consumer.id and kcal.is_delete = 0")
            ->where($where)->field($field)->find();
    }

    //运动 & 血糖
    private function sbsData($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $typeArr = ['motion_record', 'blood_sugar_record'];
        $where   = [
            ['hospital.id', '=', $hospitalId],
            ['ind.report_code', 'in', $typeArr]
        ];
        $field   = " ind.report_code, count(DISTINCT res.consumer_id) userCount, count(DISTINCT res.record_date) resCount ";

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_user_record_result res", "res.consumer_id = consumer.id and res.is_delete = 0")
            ->join("t_user_indicator ind", "ind.indicator_code =res.record_type ")
            ->where($where)->field($field)->group('ind.report_code')->select();

        $result = [];
        foreach ($res as $r) {
            if ($r['report_code'] == 'motion_record') {          //运动
                $result['sportsUserCount'] = $r['userCount'];
                $result['sportsCounts']    = $r['resCount'];
            } else if ($r['report_code'] == 'blood_sugar_record') {          //血糖
                $result['bloodUserCount'] = $r['userCount'];
                $result['bloodCounts']    = $r['resCount'];
            }
        }

        return $result;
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
            INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
            INNER JOIN `t_consumer_visit` `visit` ON `visit`.`consumer_id`=consumer.id and visit.is_delete = 0 
            WHERE  `hospital`.`id` = {$hospitalId}  and ( visit.create_by = 0 or visit.create_by is NULL )";

        $res = (new Weixin())->queryBySql($sql);

        return $res ? $res[0]['visitCount'] : 0;
    }

    /**
     * 用户注册趋势
     */
    public function registerTrend(array $params, $hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $num       = -10;
        $type      = !empty($params['type']) ? $params['type'] : 0;      //分组类型 - 0：日；1：周；2：月
        $startDate = !empty($params['startDate']) ? $params['startDate'] : NULL;
        $endDate   = !empty($params['endDate']) ? $params['endDate'] : date('Y-m-d H:i:s');
        switch ($type) {
            case 0:             //日
                $group = " date_format(consumer.reg_time, '%Y-%m-%d') ";
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " day"));
                break;
            case 1:             //周
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " weeks"));
                $group = " date_format(consumer.reg_time, '%Y%u') ";
                break;
            case 2:             //月
                $group = " date_format(consumer.reg_time, '%Y-%m') ";
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " month"));

                break;
        }

        $where = [
            ['hospital.id', '=', $hospitalId],
            ['consumer.reg_time', '>=', $startDate],
            ['consumer.reg_time', '<=', $endDate],
        ];
        $field = " {$group} date, count(consumer.id) count  ";

        $res = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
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
    public function reportData(array $params, $hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $num       = -10;
        $type      = !empty($params['type']) ? $params['type'] : 0;      //分组类型 - 0：日；1：周；2：月
        $startDate = !empty($params['startDate']) ? $params['startDate'] : NULL;
        $endDate   = !empty($params['endDate']) ? $params['endDate'] : date('Y-m-d H:i:s');
        switch ($type) {
            case 0:             //日
                $group = " date_format(report.report_date, '%Y-%m-%d') ";
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " day"));
                break;
            case 1:             //周
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " weeks"));
                $group = " date_format(report.report_date, '%Y%u') ";
                break;
            case 2:             //月
                $group = " date_format(report.report_date, '%Y-%m') ";
                if ( !$startDate) $startDate = date('Y-m-d', strtotime($num . " month"));

                break;
        }

        $where = [
            ['hospital.id', '=', $hospitalId],
            ['report.report_date', '>=', $startDate],
            ['report.report_date', '<=', $endDate],
        ];
        $field = " {$group} date, 
                    case report.type 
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
                    count(report.id) reportCount,
                    GROUP_CONCAT(DISTINCT consumer.id ) consumerId,
                    count(DISTINCT consumer.id) consumerCount";
        $res   = Db::table('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->join("t_common_consumer_report report", "report.consumer_id = consumer.id and outpatient.is_delete = 0")
            ->where($where)->group("{$group}, report.type")->field($field)->select();

        $registerCount = Cache::store('redis')->get(sprintf(Constant::REDIS_HOSPITAL_REGISTER_CONSUMER_COUNT, $hospitalId));
        if ( !$registerCount) {
            $regRes        = $this->cage($hospitalId);
            $registerCount = $regRes ? $regRes['registerCount'] : 0;
        }
//        $reportCount = array_sum(array_column($res, 'reportCount'));

        $dateArr = array_unique(array_column($res, 'date'));
        $typeArr = array_unique(array_column($res, 'reportType'));
//        $popRes  = [];
        $tRes = [];
        foreach ($res as $r) {
//            $rCount                                       = isset($popRes[$r['reportType']]['reportCount']) ? $popRes[$r['reportType']]['reportCount'] : 0;
//            $consumerId                                   = isset($popRes[$r['reportType']]['consumerId']) ? $popRes[$r['reportType']]['consumerId'] : [];
//            $cid                                          = $r['consumerId'] ? explode(',', $r['consumerId']) : [];
//            $cidArr                                       = array_unique(array_merge($consumerId, $cid));
//            $popRes[$r['reportType']]['reportCount']      = $r['reportCount'] + $rCount;
//            $popRes[$r['reportType']]['consumerId']       = $cidArr;
//            $popRes[$r['reportType']]['reportProportion'] = $reportCount ? strval(round(($r['reportCount'] + $rCount) / $reportCount, 2) * 100) : 0;
//            $popRes[$r['reportType']]['userProportion']   = $registerCount ? strval(round(count($cidArr) / $registerCount, 2) * 100) : 0;

            $tCount                             = isset($tRes[$r['reportType']][$r['date']]) ? $tRes[$r['reportType']][$r['date']] : 0;
            $tRes[$r['reportType']][$r['date']] = $r['reportCount'] + $tCount;
        }

        $model = new Weixin();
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

        $chartRes = [];
        foreach ($typeArr as $t) {
            $row  = isset($tRes[$t]) ? $tRes[$t] : [];
            $item = [];
            foreach ($dateArr as $d) {
                $item[] = isset($row[$d]) ? $row[$d] : 0;
            }
            $chartRes[] = [
                'typeName' => $t,
                'res'      => $item
            ];
        }

//        $reportPieRes = [];                 //报告类型饼状分布
//        $userPieRes   = [];                 //用户饼状分布
//        foreach ($popRes as $k => $v) {
//            $reportPieRes[] = [
//                'reportType' => $k,
//                'value'      => $v['reportCount'],
//                'proportion' => $v['reportProportion']
//            ];
//            $userPieRes[]   = [
//                'reportType' => $k,
//                'value'      => count($v['consumerId']),
//                'proportion' => $v['userProportion']
//            ];
//        }

        return [
//            'list'         => $res,
            'dateArr'            => array_values($dateArr),
//            'reportPieRes' => $reportPieRes,
//            'userChartRes' => $userPieRes,
            'chartRes'           => $chartRes,
            'totalRegisterCount' => $registerCount,
            'gdmGroupRes'        => ['gdmGroup' => $gdmGroup, 'list' => $gdmList],
            'riskGroupRes'       => ['riskGroup' => $riskGroup, 'list' => $riskList],
            'weightGroupRes'     => ['weightGroup' => $weightGroup, 'list' => $weightList],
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
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_risk_screening_result` `report` ON `report`.`consumer_id`=consumer.id and report.is_delete = 0 and report.is_save = 1
                WHERE  `hospital`.`id` = {$hospitalId}  
                and report.create_time >= '{$startDate}' and report.create_time <= '{$endDate}'
                GROUP BY report.group_label";

        return $model->queryBySql($sql);
    }

    //营养高危报告分组统计
    private function weightGroupData($hospitalId = 0, $startDate = NULL, $endDate = NULL, $model = NULL)
    {
        if ( !$hospitalId) return [];

        if ( !$model) $model = new Weixin();

        $sql = "SELECT  
                case report.weight_flag
                     when 1 then '低体重' 
                    when 2 then '超重' 
                    else '正常' end as weightFlag, 
                 count(DISTINCT report.consumer_id) userCount 
                FROM `t_hospital` `hospital` 
                INNER JOIN `t_hospital_outpatient` `hospitalOutpatient` ON `hospitalOutpatient`.`hospital_id`=`hospital`.`id` 
                INNER JOIN `t_attention` `attention` ON `attention`.`attention_source`=hospitalOutpatient.id and hospitalOutpatient.is_delete = 0 
                INNER JOIN `t_wx_consumer_info` `consumer` ON `consumer`.`id`=attention.attention_user and attention.is_delete = 0 
                INNER JOIN `t_outpatient` `outpatient` ON `outpatient`.`id`=hospitalOutpatient.outpatient_id and outpatient.is_delete = 0 
                INNER JOIN `t_weight_report` `report` ON `report`.`consumer_id`=consumer.id and report.is_delete = 0 and report.is_save = 1
                WHERE  `hospital`.`id` = {$hospitalId}  
                and report.create_time >= '{$startDate}' and report.create_time <= '{$endDate}'
                GROUP BY report.weight_flag";

        return $model->queryBySql($sql);
    }
}