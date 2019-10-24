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
            ->field('results.user_result_value userResultValue,
  results.value_unit valueUnit,
  results.report_date reportDate,
  indicator.indicator_code indicatorCode,
  indicator.high_standard highStandard,
  indicator.low_standard lowStandard,
  indicator.target_unit targetUnit,
  report.report_name reportName')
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
     * @name time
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
            ->field('distinct
  report.report_name reportName,
  report.report_type reportType,
  results.report_date reportDate,
  report.report_code reportCode')
            ->order('results.report_date desc')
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
     * @name time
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
            ->field('count(distinct
  report.report_name,
  report.report_type,
  results.report_date,
  report.report_code) countNum')
            ->find();
    }
}