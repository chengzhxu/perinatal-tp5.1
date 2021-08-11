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


use app\doctor\model\DataModel;

class DataService
{

    public function dataObtain($param, $hospitalOutpatientId, $operation = 1)
    {

        $page = isset($param['page']) && $param['page'] ? $param['page'] : 1;
        $pageSize = isset($param['pageSize']) && $param['pageSize'] ? $param['pageSize'] : 10;
        $switch = $param['type'];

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
                return $obj->paginate($pageSize, false, ['page' => $page]);
                break;
            case 'risk_info_detail' :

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
        if (isset($param['illnessList']) && $param['illnessList'] != null && is_array($param['illnessList'])) {
            // array_push($where, ['illness.illness', 'in', $param['illnessList']]);
            $where['illnessList'] = $param['illnessList'];
        }

        return $where;
    }
}