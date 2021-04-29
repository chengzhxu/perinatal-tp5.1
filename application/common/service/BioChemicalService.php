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

class BioChemicalService
{

    use Send;

    /**
     * 方法描述 新增生化指标
     *
     * @author   zhd
     * @date 2021-04-23 11:46:30
     * @name time
     * @param $data
     * @param $consumerId
     * @param null $doctorId
     */
    public static function insertBiochemical($data, $consumerId, $doctorId = null)
    {

        $biochemicalModel = new BiochemicalModel();
        $where = [
            'results.consumer_id' => $consumerId,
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
        if (!empty($indicatorInfo) || $indicatorInfo != null) {
            self::returnMsg(6201);
        }

        $weiXin = new Weixin();
        foreach ($data['indicatorList'] as $item => $value) {
            $weiXin->insertCommon(
                't_biochemical_results',
                [
                    'consumer_id'       => $consumerId,
                    'indicator_code'    => $value['indicatorCode'],
                    'report_date'       => $data['reportDate'],
                    'user_result_value' => $value['value'],
                    'value_unit'        => $value['valueUnit'],
                    'doctor_id'         => $doctorId
                ]
            );
        }
    }

    /**
     * 方法描述 删除生化指标
     *
     * @author   zhd
     * @date 2021-04-23 11:47:30
     * @param $consumerId
     * @name time
     * @param $data
     */
    public static function deleteBiochemical($data, $consumerId)
    {
        $where = [
            'results.consumer_id' => $consumerId,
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
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);

        $weiXin = new Weixin();
        foreach ($indicatorInfo as $item => $value) {
            $weiXin->updateCommon(
                't_biochemical_results',
                [
                    'consumer_id'    => $consumerId,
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