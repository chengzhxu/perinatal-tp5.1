<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/6/29 13:40
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;

class ReportAnalyzeService
{



    public function handle($consumerId, $pregnancyState, $reportType, $targetId = null)
    {

        $now = date('Y-m-d', time());
        $weiXin = new Weixin();
        $first = $weiXin->queryCommonOrder('t_consumer_report_analyze', ['consumer_id' => $consumerId, 'pregnancy_state' => $pregnancyState], 'report_date reportDate', 'id');

        if (empty($first) || $first['reportDate'] == $now) {

            $weiXin->insertCommon('t_consumer_report_analyze',
                [
                    'consumer_id' => $consumerId,
                    'pregnancy_state' => $pregnancyState,
                    'report_type' => $reportType,
                    'report_date' => $now,
                    'target_id' => $targetId
                ]);
        } /*else {
            if ($first['reportDate'] == $now) {
                switch ($reportType) {
                    case 'gdm' :

                        break;

                    case 'ffq' :

                        break;

                    case 'risk' :
                        break;
                }
            }
        }*/
    }

    public function cancel($consumerId, $pregnancyState, $reportType, $targetId = null)
    {

        $weiXin = new Weixin();
        $where = [
            'consumer_id' => $consumerId,
            'pregnancy_state' => $pregnancyState,
            'report_type' => $reportType
        ];

        ($targetId != null && $where['target_id'] = $targetId);

        $weiXin->updateCommon('t_consumer_report_analyze', $where, ['is_delete' => 1]);
    }

    public function have($consumerId, $pregnancyState, $reportType, $targetId = null)
    {
        $weiXin = new Weixin();
        $where = [
            'consumer_id' => $consumerId,
            'pregnancy_state' => $pregnancyState,
            'report_type' => $reportType
        ];

        ($targetId != null && $where['target_id'] = $targetId);

        $weiXin->updateCommon('t_consumer_report_analyze', $where, ['is_have' => 1]);
    }
}