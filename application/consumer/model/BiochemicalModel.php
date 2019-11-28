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


use think\Db;

class BiochemicalModel
{

    /**
     * 方法描述 查询生化指标信息
     *
     * @author   zhd
     * @date     2019-10-21 16:53:30
     * @name  time
     * @param $data
     * @return array|\PDOStatement|string|\think\Collection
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
     * @author   zhd
     * @date     2019-10-21 16:53:30
     * @param $data
     * @param $page
     * @param $pageSize
     * @name  time
     * @return array|\PDOStatement|string|\think\Collection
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
  report.report_code reportCode,
  results.id'
            )
            ->order('results.report_date desc,results.id desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    /**
     * 方法描述 count生化指标列表
     *
     * @author   zhd
     * @date     2019-10-21 16:53:30
     * @param $data
     * @param $page
     * @param $pageSize
     * @name  time
     * @return array|\PDOStatement|string|\think\Collection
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
     * @author   zhd
     * @date     2019-10-26 17:52:30
     * @param
     * @name time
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

}