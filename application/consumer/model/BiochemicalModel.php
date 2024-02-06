<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/10/21 16:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;

use app\common\model\Weixin;
use think\Db;

class BiochemicalModel
{

    /**
     * 方法描述 查询生化指标信息
     *
     * @param $data
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-10-21 16:53:30
     * @name  time
     */
    public function selectBiochemicalIndicatorInfo($data)
    {

        return Db::name('t_biochemical_results')
            ->alias('results')
            ->join('t_biochemical_indicator indicator', 'results.indicator_code = indicator.indicator_code')
            ->join('t_biochemical_report report', 'indicator.report_code = report.report_code')
            ->where($data)
            ->field(
                'results.user_result_value userResultValue,
  results.value_unit valueUnit,
  results.report_date reportDate,
  results.report_time reportTime,
  indicator.indicator_code indicatorCode,
  indicator.high_standard highStandard,
  indicator.low_standard lowStandard,
  indicator.target_unit targetUnit,
  report.report_name reportName,
  report.report_type reportType,
  indicator.reference_value referenceValue,
  indicator.indicator_name indicatorName'
            )
            ->order('indicator.sort')
            ->select();
    }

    /**
     * 方法描述 查询生化指标列表
     *
     * @param $data
     * @param $page
     * @param $pageSize
     * @name  time
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-10-21 16:53:30
     */
    public function selectBiochemicalList($data, $str, $page, $pageSize)
    {

        return Db::name('t_biochemical_results')
            ->alias('results')
            ->join('t_biochemical_indicator indicator', 'results.indicator_code = indicator.indicator_code')
            ->join('t_biochemical_report report', 'indicator.report_code = report.report_code')
            ->where($data)
            ->where($str)
            ->field(
                'distinct
  report.report_name reportName,
  report.report_type reportType,
  results.report_date reportDate,
  results.report_time reportTime,
  report.report_code reportCode,
  group_concat(results.user_result_value) value,
  group_concat(results.value_unit) unit'
            )
            ->group('report.report_code, results.report_date, results.report_time')
            ->order('results.report_date desc, results.id DESC')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    /**
     * 方法描述 count生化指标列表
     *
     * @param $data
     * @param $page
     * @param $pageSize
     * @name  time
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-10-21 16:53:30
     */
    public function countBiochemicalList($data, $str)
    {

        return Db::name('t_biochemical_results')
            ->alias('results')
            ->join('t_biochemical_indicator indicator', 'results.indicator_code = indicator.indicator_code')
            ->join('t_biochemical_report report', 'indicator.report_code = report.report_code')
            ->where($data)
            ->where($str)
            ->field(
                'count(distinct
  report.report_name,
  report.report_type,
  results.report_date,
  report.report_code) countNum'
            )
            ->find();
    }

    /**
     * 方法描述 查询指标题目
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-10-26 17:52:30
     */
    public function selectBiochemicalProblem($reportCode)
    {
        return Db::name('t_biochemical_report')
            ->alias('report')
            ->join('t_biochemical_indicator indicator', 'report.`report_code` = indicator.`report_code`')
            ->join('t_biochemical_unit unit', 'indicator.`indicator_code` = unit.indicator_code')
            ->where(
                [
                    'report.report_code' => $reportCode,
                    'report.is_delete' => 0,
                    'report.op_status' => 0,
                    'indicator.is_delete' => 0,
                    'indicator.op_status' => 0,
                    'unit.is_delete' => 0,
                    'unit.op_status' => 0,
                ]
            )
            ->group(
                'indicator.`indicator_name`,report.`report_name`,report.`report_type`,report.`report_code`,unit.indicator_code,indicator.sort'
            )
            ->order('indicator.sort')
            ->field(
                'indicator.`indicator_name` indicatorName,
  report.`report_name` reportName,
  report.`report_type` reportType,
  report.`report_code` reportCode,
  unit.indicator_code indicatorCode,
  GROUP_CONCAT(unit.target_unit) targetUnit,
  indicator.sort'
            )
            ->select();

    }


    /**
     * 获取最后一天的生化记录
     */
    public function selectLastBiochemical($consumerId = 0, $deliveryId = 0)
    {
        if (!$consumerId) return [];

        $model = new Weixin();
        $where = [
            'r.consumer_id' => $consumerId,
            'r.delivery_id' => $deliveryId,
            'r.is_delete' => 0,
            'r.op_status' => 0,
        ];
        $dateRes = $model->queryCommonOrder('t_biochemical_results r', $where, 'report_date', 'report_date desc');
        if (!$dateRes) return [];

        $where['i.is_delete'] = 0;
        $where['i.op_status'] = 0;
        $where['rp.is_delete'] = 0;
        $where['rp.op_status'] = 0;
        $where['r.report_date'] = $dateRes['report_date'];
        $field = 'r.indicator_code indicatorCode, r.user_result_value userResultValue, r.value_unit valueUnit,
                    r.report_date reportDate, i.indicator_code indicatorCode, i.indicator_name indicatorName,
                    rp.report_code reportCode, rp.report_name reportName';

        return Db::name('t_biochemical_results')->alias('r')
            ->join('t_biochemical_indicator i', 'r.indicator_code = i.indicator_code')
            ->join('t_biochemical_report rp', 'i.report_code = rp.report_code')
            ->where($where)
            ->field($field)
            ->order('r.create_time desc, i.indicator_code')
            ->select();
    }

    public function selectLastBiochemicalWithType($consumerId = 0, $deliveryId = 0, $type)
    {
        if (!$consumerId || !$type) return [];

        $where = [
            'r.consumer_id' => $consumerId,
            'r.delivery_id' => $deliveryId,
            'r.is_delete' => 0,
            'r.op_status' => 0,
            'i.is_delete' => 0,
            'i.op_status' => 0,
            'rp.is_delete' => 0,
            'rp.op_status' => 0,
            'rp.report_code' => $type
        ];

        return Db::name('t_biochemical_results')->alias('r')
            ->join('t_biochemical_indicator i', 'r.indicator_code = i.indicator_code')
            ->join('t_biochemical_report rp', 'i.report_code = rp.report_code')
            ->where($where)
            ->field('user_result_value value, value_unit unit, report_date reportDate, report_time reportTime')
            ->order('r.report_date DESC, r.report_time DESC')
            ->find();
    }

}