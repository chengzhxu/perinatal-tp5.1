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
use app\doctor\model\DataModel;
use app\utils\CalculatUtil;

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
            return $this->dataPaginate($switch, $where, $hospitalOutpatientId, $page, $pageSize);
        } else {
            return $this->data($switch, $where, $hospitalOutpatientId);
        }
    }

    private function dataPaginate($switch, $where, $hospitalOutpatientId, $page, $pageSize)
    {
        $dataModel = new DataModel();
        switch ($switch) {
            case 'risk_base' :
                $obj = $dataModel->riskBaseData($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, false, ['page' => $page]);
                $array = $result->toArray();
                $data = $this->calculateConvert($array['data']);

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'risk_info_detail' :
                $obj = $dataModel->riskInfoDetail($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, false, ['page' => $page]);
                $array = $result->toArray();
                $data = $this->calculateConvert($this->assemble($array['data']));
                $total = $dataModel->countRiskInfoDetail($where, $hospitalOutpatientId);
                return ['page' => getPage($page, $pageSize, $total[0]['num']), 'data' => $data];
                break;
            case 'ffq_and_gdm' :

                $having = 'res IS NOT NULL';
                if (isset($this->param['startTime']) && $this->param['startTime'] != null) {
                    $having .= ' and screeningTime >= ' . $this->param['startTime'];
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != null) {
                    $having .= ' and screeningTime <= ' . $this->param['endTime'];
                }
                $obj = $dataModel->ffqAndGdm($having, $hospitalOutpatientId);
                $obj->limit(($page - 1) * $pageSize, $pageSize);
                $result = $obj->select();
                $data = $this->calculateConvert($result);

                $total = $dataModel->countFfqAndGdm($having, $hospitalOutpatientId);
                return ['page' => getPage($page, $pageSize, $total['countNum']), 'data' => $data];
                break;
            case 'doctor_operation_record' :

                $obj = $dataModel->doctorOperationRecord($where, $hospitalOutpatientId);
                return $obj->paginate($pageSize, false, ['page' => $page]);
                break;
            case 'weight_record_data' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != null) {
                    $having .= " and result.update_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != null) {
                    $having .= " and result.update_time <= '{$this->param['endTime']}'";
                }
                if (isset($this->param['groupLabel']) && $this->param['groupLabel'] != null) {
                    $having .= " and result.group_label = '{$this->param['groupLabel']}'";
                }
                $obj = $dataModel->weightRecordData($where, $having, $hospitalOutpatientId);
                $obj->limit(($page - 1) * $pageSize, $pageSize);
                $result = $obj->select();
                $data = $this->calculateShouldNum($this->calculateConvert($this->assemble($result)));

                $total = $dataModel->countWeightRecordData($where, $having, $hospitalOutpatientId);
                return ['page' => getPage($page, $pageSize, $total['countNum']), 'data' => $data];
                break;
            case 'variety_illness' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != null) {
                    $having .= " and create_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != null) {
                    $having .= " and create_time <= '{$this->param['endTime']}'";
                }
                $obj = $dataModel->varietyIllness($having, $hospitalOutpatientId);
                return $obj->paginate($pageSize, false, ['page' => $page]);
                break;
            case 'delivery_result' :

                $obj = $dataModel->delivery($where, $hospitalOutpatientId);
                $result = $obj->paginate($pageSize, false, ['page' => $page]);
                $array = $result->toArray();
                $data = $this->calculateConvert($array['data']);

                return ['page' => getPage($page, $pageSize, $array['total']), 'data' => $data];
                break;
            case 'weight_exception_base' :

                break;
            case 'weight_exception_risk' :

                break;
            case 'laboratory_data' :

                break;
            case 'statistics' :
                $result = $dataModel->statistics($where, $hospitalOutpatientId);
                return $result;
                break;
            default :

        }
    }

    private function data($switch, $where, $hospitalOutpatientId)
    {
        $dataModel = new DataModel();
        switch ($switch) {
            case 'risk_base' :
                $obj = $dataModel->riskBaseData($where, $hospitalOutpatientId);
                return $obj->select();
                break;
            case 'risk_info_detail' :
                $obj = $dataModel->riskInfoDetail($where, $hospitalOutpatientId);
                return $this->calculateConvert($this->assemble($obj->select()));
                break;
            case 'ffq_and_gdm' :

                $having = 'res IS NOT NULL';
                if (isset($this->param['startTime']) && $this->param['startTime'] != null) {
                    $having .= ' and screeningTime >= ' . $this->param['startTime'];
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != null) {
                    $having .= ' and screeningTime <= ' . $this->param['endTime'];
                }
                $obj = $dataModel->ffqAndGdm($having, $hospitalOutpatientId);
                return $this->calculateConvert($obj->select());
                break;
            case 'doctor_operation_record' :

                $obj = $dataModel->doctorOperationRecord($where, $hospitalOutpatientId);
                return $obj->select();
                break;
            case 'weight_record_data' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != null) {
                    $having .= ' and result.update_date >= ' . $this->param['startTime'];
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != null) {
                    $having .= ' and result.update_date <= ' . $this->param['endTime'];
                }
                if (isset($this->param['groupLabel']) && $this->param['groupLabel'] != null) {
                    $having .= ' and result.group_label = ' . $this->param['groupLabel'];
                }
                $obj = $dataModel->weightRecordData($where, $having, $hospitalOutpatientId);
                return $this->calculateShouldNum($this->calculateConvert($this->assemble($obj->select())));
                break;
            case 'variety_illness' :

                $having = '';
                if (isset($this->param['startTime']) && $this->param['startTime'] != null) {
                    $having .= " and create_time >= '{$this->param['startTime']}'";
                }
                if (isset($this->param['endTime']) && $this->param['endTime'] != null) {
                    $having .= " and create_time <= '{$this->param['endTime']}'";
                }
                $obj = $dataModel->varietyIllness($having, $hospitalOutpatientId);
                return $this->calculateConvert($obj->select());
                break;
            case 'delivery_result' :
                $obj = $dataModel->delivery($where, $hospitalOutpatientId);
                return $this->calculateConvert($obj->select());
                break;
            case 'weight_exception_base' :


                break;
            case 'weight_exception_risk' :

                break;
            case 'laboratory_data' :

                break;
            default :

        }
    }

    private function compose($param)
    {

        $where = [];
        if (isset($param['startTime']) && $param['startTime'] != null) {
            array_push($where, ['result.update_time', '>=', $param['startTime']]);
        }
        if (isset($param['endTime']) && $param['endTime'] != null) {
            array_push($where, ['result.update_time', '<=', $param['endTime']]);
        }
        if (isset($param['groupLabel']) && $param['groupLabel'] != null) {
            array_push($where, ['result.group_label', '=', $param['groupLabel']]);
        }
        if (isset($param['gestational']) && $param['gestational'] != null) {
            list($s, $e) = convertGestational($param['gestational']);
            array_push($where, ['consumerInfo.last_menstrual', '>=', $s]);
            array_push($where, ['consumerInfo.last_menstrual', '<=', $e]);
        }
        if (isset($param['attendingGroup']) && $param['attendingGroup'] != null) {
            array_push($where, ['consumerInfo.attending_group', '=', $param['attendingGroup']]);
        }
        if (isset($param['instructType']) && $param['instructType'] != null) {
            array_push($where, ['result.type', '=', $param['type']]);
        }
        if (isset($param['doctorId']) && $param['doctorId'] != null) {
            array_push($where, ['result.doctor_id', '=', $param['doctorId']]);
        }
        if (isset($param['illnessList']) && $param['illnessList'] != null && is_array($param['illnessList'])) {
            // array_push($where, ['illness.illness', 'in', $param['illnessList']]);
            $where['illnessList'] = $param['illnessList'];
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
            $data[$item]['bmi'] = round(CalculatUtil::bmi($value['height']  / 100, $value['pregnancyWeight']), 2);
            $data[$item]['gestationalWeek'] = gestationalWeek($value['lastMenstrual']);
            $data[$item]['age'] = birthday($value['birthDate']);
        }

        return $data;
    }

    private function calculateShouldNum($data)
    {

        foreach ($data as $item => $value) {
            $pregnancy = week($value['lastMenstrual'], strtotime(date('Y-m-d', strtotime($value['perfectTime']))), 1);
            $data[$item]['shouldNum'] = 40 - $pregnancy + 1;
        }

        return $data;
    }
}