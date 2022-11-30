<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/23 11:22
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\BiochemicalModel;
use app\utils\Send;
use think\Db;
use think\facade\Log;

class BioChemicalService
{

    use Send;

    /**
     * 方法描述 新增生化指标
     *
     * @param $data
     * @param $consumerId
     * @param null $doctorId
     * @author   zhd
     * @date 2021-04-23 11:46:30
     * @name time
     */
    public static function insertBiochemical($data, $consumerId, $doctorId = NULL)
    {
        try {
            $biochemicalModel = new BiochemicalModel();
            $birthId = findConsumerLastDeliveryId($consumerId);
            $where            = [
                'results.consumer_id' => $consumerId,
                'results.delivery_id' => $birthId,
                'results.report_date' => $data['reportDate'],
                'report.report_code'  => $data['reportCode'],
                'report.is_delete'    => 0,
                'report.op_status'    => 0,
                'results.is_delete'   => 0,
                'results.op_status'   => 0,
                'indicator.is_delete' => 0,
                'indicator.op_status' => 0,
            ];

            /** 查询今日是否已经添加郭相应的测评 */
            $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);
            if ( !empty($indicatorInfo) || $indicatorInfo != NULL) {
                return ['code' => 6201, 'msg' => ''];
            }

            $indicatorList = $data['indicatorList'];
            if ( !$indicatorList) return ['code' => 6204, 'msg' => '数据不能为空'];

            $indicatorCodeArr = array_unique(array_column($indicatorList, 'indicatorCode'));
            $indicatorScope   = self::getBiochemicalScope($indicatorCodeArr);

            $weiXin = new Weixin();

            $item  = [
                'consumer_id'       => $consumerId,
                'delivery_id'       => $birthId,
//                'indicator_code'    => 9001,
//                'report_date'       => '2022-11-30',
//                'user_result_value' => 23,
//                'value_unit'        => 'nmol/L',
//                'doctor_id'         => $doctorId
            ];
            $id= $weiXin->insertCommon('t_biochemical_results', $item);

            print_r($id);
//            Db::commit();
            exit();



            foreach ($indicatorList as $item => $value) {
                $scope = isset($indicatorScope[$value['indicatorCode']]) ? $indicatorScope[$value['indicatorCode']] : [];
                if ($scope) {
                    if ($value['value'] < $scope['lowVal'] || $value['value'] > $scope['highVal']){
                        return ['code' => 6205, 'msg' => $scope['name'] . '正确的输入范围为【'.$scope['lowVal'] . '--' . $scope['highVal'] .'】'];
                    }
                }

                $item  = [
                    'consumer_id'       => $consumerId,
                    'delivery_id'       => $birthId,
                    'indicator_code'    => $value['indicatorCode'],
                    'report_date'       => $data['reportDate'],
                    'user_result_value' => $value['value'],
                    'value_unit'        => $value['valueUnit'],
                    'doctor_id'         => $doctorId
                ];
                print_r($item);exit();

                $weiXin->insertCommon(
                    't_biochemical_results',
                    [
                        'consumer_id'       => $consumerId,
                        'delivery_id'       => $birthId,
                        'indicator_code'    => $value['indicatorCode'],
                        'report_date'       => $data['reportDate'],
                        'user_result_value' => $value['value'],
                        'value_unit'        => $value['valueUnit'],
                        'doctor_id'         => $doctorId
                    ]
                );
            }
//            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
//            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    //获取生化指标有效范围
    public static function getBiochemicalScope($indicatorCodeArr = [])
    {
        $model = new Weixin();
        $where = [
            ['is_delete', '=', 0]
        ];
        if ($indicatorCodeArr) $where[] = ['indicator_code', 'in', $indicatorCodeArr];

        $field = 'indicator_code, indicator_name, high_standard, low_standard';
        $res   = $model->queryCommonsOrder('t_biochemical_indicator', $where, $field, 'id');

        $result = [];
        foreach ($res as $row) {
            if ( !empty($row['high_standard']) && !empty($row['low_standard'])) {
                $result[$row['indicator_code']]['highVal'] = $row['high_standard'];
                $result[$row['indicator_code']]['lowVal']  = $row['low_standard'];
                $result[$row['indicator_code']]['name']  = $row['indicator_name'];
            }
        }

        return $result;
    }

    /**
     * 方法描述 删除生化指标
     *
     * @param $consumerId
     * @name time
     * @param $data
     * @author   zhd
     * @date 2021-04-23 11:47:30
     */
    public static function deleteBiochemical($data, $consumerId)
    {
        $birthId = findConsumerLastDeliveryId($consumerId);
        $where = [
            'results.consumer_id' => $consumerId,
            'results.delivery_id' => $birthId,
            'results.report_date' => $data['reportDate'],
            'report.report_code'  => $data['reportCode'],
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        $biochemicalModel = new BiochemicalModel();
        $indicatorInfo    = $biochemicalModel->selectBiochemicalIndicatorInfo($where);

        $weiXin = new Weixin();
        foreach ($indicatorInfo as $item => $value) {
            $weiXin->updateCommon(
                't_biochemical_results',
                [
                    'consumer_id'    => $consumerId,
                    'delivery_id'    => $birthId,
                    'indicator_code' => $value['indicatorCode'],
                    'report_date'    => $data['reportDate'],
                    'is_delete'      => 0,
                    'op_status'      => 0,
                ],
                ['op_status' => 1, 'op_update_time' => date('Y-m-d H:i:s', time())]
            );
        }
    }

}