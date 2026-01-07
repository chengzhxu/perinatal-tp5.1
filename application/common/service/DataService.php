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

        $page = isset($param['page']) && $param['page'] ? $param['page'] : 1;
        $pageSize = isset($param['pageSize']) && $param['pageSize'] ? $param['pageSize'] : 10;
        $switch = $param['type'];

        $this->param = $param;
        $where = $this->compose($param);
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
                $obj = $dataModel->riskBaseData($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();
                $data = $this->calculateConvert($array['data']);
                $data = $this->clinical($data);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'risk_info_detail' :
                $obj = $dataModel->riskInfoDetail($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();
                $data = $this->calculateConvert($this->assemble($array['data']));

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
                $data = $this->calculateConvert($result);

                if ($opt == 2) return $data;

                $total = $dataModel->countFfqAndGdm($having, $hospitalOutpatientId);

                return ['page' => getPage($page, $pageSize, $total['countNum']), 'data' => $data];
                break;
            case 'doctor_operation_record' :

                $obj = $dataModel->doctorOperationRecord($where, $hospitalOutpatientId);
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
                $data = $this->clinical($this->calculateShouldNum($this->calculateConvert($this->assemble($result))));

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
                $array = $result->toArray();
                $data = $this->clinical($this->calculateConvert($array['data']));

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
                $data = $obj->select();
                $result = [
                    Constant::LOW_RISK_GROUP => 0,
                    Constant::HIGH_RISK_GROUP => 0,
                    Constant::DISEASE_GROUP => 0,
                    Constant::OTHER_DISEASE_GROUP => 0,
                ];
                foreach ($data as $i => $v) {
                    $result[$v['groupLabel']] = $v['total'];
                }

                return $result;
                break;
            case 'delivery_result' :

                $having = $this->deliveryIllnessType();
                $obj = $dataModel->delivery($where, $having, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();
                $data = $this->calculateConvert($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'delivery_statistic' :
                $having = $this->deliveryIllnessType();
                $obj = $dataModel->deliveryStatistic($where, $having, $hospitalOutpatientId);
                $babyInfo = $obj->select();
                $result = [
                    'macrosomia' => 0,
                    'prematureOrInfant' => 0,
                    'cesareanDelivery' => 0
                ];
                if (!empty($babyInfo)) {
                    $result['macrosomia'] = $babyInfo[0]['deliveryTotal'] == 0 ? 0 :
                        strval(round($babyInfo[0]['macrosomiaNum'] / $babyInfo[0]['deliveryTotal'], 4) * 100);
                    $result['prematureOrInfant'] = $babyInfo[0]['deliveryTotal'] == 0 ? 0 :
                        strval(round($babyInfo[0]['prematureOrInfant'] / $babyInfo[0]['deliveryTotal'], 4) * 100);
                    $result['cesareanDelivery'] = $babyInfo[0]['total'] == 0 ? 0 :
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
                $data = $this->calculateConvert($this->assemble($result));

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
                $obj = $dataModel->weightExceptionRisk($where, $having, $hospitalOutpatientId);
                $exception = $obj->field('warning.remark, count(DISTINCT(`consumerInfo`.`id` )) total')->group('warning.remark')->select();
//                $obj = $dataModel->weightExceptionStatistics($where, $having, $hospitalOutpatientId);
//                $exception = $obj->field('warning.remark, count(1) total')->group('warning.remark')->select();

                $result = [
                    'overmuch' => [
                        'total' => 0,
                        'highRiskGroup' => 0,
                        'lowRiskGroup' => 0,
                    ],
                    'toolittle' => [
                        'total' => 0,
                        'highRiskGroup' => 0,
                        'lowRiskGroup' => 0,
                    ],
                ];
                if (!empty($exception)) {
                    foreach ($exception as $item => $value) {
                        if ($value['remark'] == '增重过多') $result['overmuch']['total'] = $value['total'];
                        if ($value['remark'] == '增重过少') $result['toolittle']['total'] = $value['total'];
                    }
                }
                $group = $dataModel->weightExceptionRisk($where, $having, $hospitalOutpatientId);
                $groupLabel = $group->field('result.group_label, warning.remark, COUNT(DISTINCT(`consumerInfo`.`id` )) total')->group('result.group_label, warning.remark')->select();
//                $group = $dataModel->weightExceptionStatistics($where, $having, $hospitalOutpatientId);
//                $groupLabel = $group->field('result.group_label, warning.remark, COUNT(1) total')->group('result.group_label, warning.remark')->select();
                if (!empty($groupLabel)) {
                    foreach ($groupLabel as $item => $value) {
                        if ($value['remark'] == '增重过多') $result['overmuch'][CommonUtil::convertUnderline1($value['group_label'])] = $value['total'];
                        if ($value['remark'] == '增重过少') $result['toolittle'][CommonUtil::convertUnderline1($value['group_label'])] = $value['total'];
                    }
                }

                return $result;
                break;

            case 'audit_template';
                $where[] = ['result.message_type', '=', "audit_template"];
                $obj = $dataModel->messageCenter($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();

                $data = $this->calculateMsgCenter($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'auto_visit_template';
                $where[] = ['result.message_type', '=', "auto_visit_template"];
                $where[] = ['result.message_content', 'not like', "%s%"];
                $obj = $dataModel->messageCenter($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();

                $data = $this->calculateMsgCenter($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'visit_template';
                $where[] = ['result.message_type', '=', "visit_template"];
                $where[] = ['result.message_content', 'not like', "%s%"];
                $obj = $dataModel->messageCenter($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();

                $data = $this->calculateMsgCenter($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'blood_sugar_warning_template';
                $where[] = ['result.message_type', 'in', ['blood_sugar_high', 'blood_sugar_low', 'blood_sugar_warning']];
                $where[] = ['result.message_content', 'not like', "%s%"];
                $obj = $dataModel->messageCenter($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();

                $data = $this->calculateMsgCenter($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case Constant::CGM_WARNING_TEMPLATE;
                $where[] = ['result.message_type', '=', Constant::CGM_WARNING_TEMPLATE];
                $where[] = ['result.message_content', 'not like', "%s%"];
                $obj = $dataModel->messageCenter($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, FALSE, ['page' => $page]);
                $array = $result->toArray();

                $data = $this->calculateMsgCenter($array['data']);

                if ($opt == 2) return $data;

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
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
        if (isset($param['realName']) && $param['realName'] != NULL) {
            array_push($where, ['consumerInfo.real_name', 'like', "%{$param['realName']}%"]);
        }

        return $where;
    }

    private function assemble($data)
    {
        $riskScreening = (new HospitalModel())->queryDataDict('risk_screening_illness', []);
        $illness = [];
        $sub = [];
        foreach ($riskScreening as $item => $value) {
            $illness[$value['item_key']] = $value;
            $sub[$value['item_value1']] = $value['item_value1'];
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

            if (!empty($value['isBorn'])) {
                $gestationalWeek = '';
            } else {
                $gestationalWeek = gestationalWeek($value['lastMenstrual']);
            }
            $data[$item]['gestationalWeek'] = $gestationalWeek;
            $data[$item]['age'] = birthday($value['birthDate']);

            $deliveryResult = '';
            if (isset($value['deliveryResult']) && !empty(Constant::CONSUMER_DELIVERY_RESULT_ENUM[$value['deliveryResult']])) {
                $deliveryResult = Constant::CONSUMER_DELIVERY_RESULT_ENUM[$value['deliveryResult']];
                if (strrpos($deliveryResult, "（")) {
                    $deliveryResult = substr($deliveryResult, 0, strrpos($deliveryResult, "（"));
                }
            }
            $data[$item]['deliveryResult'] = $deliveryResult;
            if (isset($value['deliveryNum'])) {
                $deliveryNum = $value['deliveryNum'] + 1;
                $data[$item]['deliveryNum'] = Constant::CN_NUM[$deliveryNum];
            }

            if (empty($value['registrationNumber']) && !empty($value['cRegistrationNumber'])) {
                $data[$item]['registrationNumber'] = $value['cRegistrationNumber'];
            }
            if (is_numeric($data[$item]['registrationNumber']) && $data[$item]['registrationNumber'][0] == 0) {
                if (strlen($data[$item]['registrationNumber']) > 1) {
                    $data[$item]['registrationNumber'] = chunk_split($data[$item]['registrationNumber'], strlen($data[$item]['registrationNumber']) - 1, ' ');
                }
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

    private function calculateMsgCenter($data = [])
    {
        foreach ($data as &$row) {
            if (!empty($row['groupLabel'])) $row['groupLabel'] = Constant::GROUP_LIST[$row['groupLabel']];

            $gestationalWeek = 0;
            if ($row['pregnancyState'] == Constant::PREGNANCY_STATE[1] && !empty($row['lastMenstrual'])) {
                $gestationalWeek = gestationalWeek($row['lastMenstrual']);
            }
            $row['gestationalWeek'] = $gestationalWeek;

            $row['age'] = !empty($row['birthDate']) ? birthday($row['birthDate']) : 0;
        }

        return $data;
    }

    private function calculateShouldNum($data)
    {

        $ids = [];
        foreach ($data as $item => $value) {
            array_push($ids, $value['consumerId']);
        }

        $dataModel = new DataModel();
        $mapper = $dataModel->countWeightNumber($ids);
        $consumerMapper = [];
        foreach ($mapper as $item => $value) {
            $consumerMapper[$value['consumer_id']] = $value['num'];
        }

        foreach ($data as $item => $value) {
            $pregnancy = week($value['lastMenstrual'], strtotime(date('Y-m-d', strtotime($value['perfectTime']))), 1);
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
        $clinicalList = $clinicalModel->selectClinical($idList);
        $clinical = [];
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
        if (!$hospitalId) return 0;

        $where = [
            ['hospital.id', '=', $hospitalId]
        ];

        $present = date('Y-m-d');
        switch ($type) {
            case 'day':         //当日
                $where[] = ['consumer.reg_time', '>=', $present];
                break;
            case 'week':            //当周
                $first = 1;//第一天为周一则为1，第一天为周末为0
                $w = date("w") ? date("w") - $first : 6;
                $weekStart = date('Y-m-d 00:00:00', strtotime("$present-$w" . "days"));
                $where[] = ['consumer.reg_time', '>=', $weekStart];
                break;
            case 'month':
                $firstDay = date('Y-m-01 00:00:00', time());
                $where[] = ['consumer.reg_time', '>=', $firstDay];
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
        if (!$hospitalId) return 0;

        $where = [
            ['hospital.id', '=', $hospitalId]
        ];

        $present = date('Y-m-d');
        switch ($type) {
            case 'day':         //当日
                $where[] = ['report.report_date', '=', $present];
                break;
            case 'week':            //当周
                $first = 1;//第一天为周一则为1，第一天为周末为0
                $w = date("w") ? date("w") - $first : 6;
                $weekStart = date('Y-m-d', strtotime("$present-$w" . "days"));
                $where[] = ['report.report_date', '>=', $weekStart];
                break;
            case 'month':
                $firstDay = date('Y-m-01', time());
                $where[] = ['report.report_date', '>=', $firstDay];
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
        if (!$hospitalId) return 0;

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
                $first = 1;//第一天为周一则为1，第一天为周末为0
                $w = date("w") ? date("w") - $first : 6;
                $weekStart = date('Y-m-d', strtotime("$present-$w" . "days"));
                $where[] = ['push.push_time', '>=', $weekStart];
                break;
            case 'month':
                $firstDay = date('Y-m-01', time());
                $where[] = ['push.push_time', '>=', $firstDay];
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
}