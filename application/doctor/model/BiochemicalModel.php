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

namespace app\doctor\model;

use think\Db;

class BiochemicalModel
{

    /**
     * 方法描述 count 正在就诊人数
     *
     * @param $outpatientId
     * @name  time
     * @param $hospitalId
     * @return array|null|\PDOStatement|string|\think\Model
     * @author   zhd
     * @date     2019-10-23 16:16:30
     */
    public function countTreatmentIngNum($hospitalId, $outpatientId, $symbol)
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.`user_type` = 2')
            ->where("attention.attention_source = (SELECT id FROM t_hospital_outpatient WHERE hospital_id = $hospitalId AND outpatient_id = $outpatientId AND is_delete = 0 AND op_status = 0 )  ")
            ->where(
                [
                    'attention.source_type' => 3,
                    'attention.is_delete' => 0,
                ]
            )
            ->where("TIMESTAMPDIFF(WEEK,consumerInfo.`last_menstrual`,DATE_FORMAT(NOW(),'%Y-%m-%d')) $symbol 40")
            ->field('COUNT(DISTINCT
  consumerInfo.`real_name` ,
  consumerInfo.id) countNum')
            ->find();
    }

    /**
     * 方法描述 查询生化指标信息(pc端)
     *
     * @param $data
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-10-21 16:53:30
     * @name  time
     */
    public function selectBiochemicalIndicator($data)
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
                      indicator.indicator_code indicatorCode,indicator.reference_value referenceValue,
                      indicator.target_unit targetUnit,indicator.high_standard highStandard,
                      indicator.low_standard lowStandard, report_name reportName,
                      indicator.indicator_name indicatorName, report.report_code reportCode'
            )
            ->order('results.report_date desc, results.report_time desc, results.create_time desc, indicator.indicator_code')
            ->select();
    }
}