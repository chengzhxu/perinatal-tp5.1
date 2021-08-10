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

    public function dataObtain($param, $switch, $hospitalOutpatientId, $operation = 1)
    {

        $page = isset($param['page']) && $param['page'] ? $param['page'] : 1;
        $pageSize = isset($param['pageSize']) && $param['pageSize'] ? $param['pageSize'] : 10;

        $dataModel = new DataModel();
        switch ($switch) {
            case 'risk_base' :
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
                $obj = $dataModel->riskBaseData($where, $hospitalOutpatientId);
                if ($operation == 1) {
                    return $obj->paginate($pageSize, false, ['page' => $page]);
                } else {
                    return $obj->select();
                }
                break;
            default :

        }
    }

}