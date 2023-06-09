<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  ScreeningStatistics.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2022/3/10 16:59
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace app\consumer\service;

use app\common\model\EvalPushTemplateModel;
use app\common\model\LogInterventionModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\service\EvaluationService;
use app\doctor\repo\WxConsumerInfoRepo;
use app\utils\Constant;

class ScreeningStatistics
{
    protected static $result = ['isReady' => 0, 'isSave' => 0, 'diyMsg' => "", "groupLabel" => "", "illnessLabel" => NULL];

    public static function gdm($consumerId, $outpatientId = 1, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        $result           = self::$result;
        $result['isSave'] = $consumer->is_evaluation == 1 ? 1 : 0;

        if ($consumer->group_label) $result['groupLabel'] = Constant::GROUP_LIST[$consumer->group_label];
        $illnessLabel = (new EvaluationService())->getIllnessLabels($consumer->id, $consumer->group_label, $birthId);
        if ($illnessLabel) $result['illnessLabel'] = array_values($illnessLabel);

        $weiXin = new Weixin();
        $item   = $weiXin->queryCommonOrder('t_log_intervention',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'source_type' => 'gdm', 'is_delete' => 0],
            '*', 'is_send desc, update_time desc');

        if ( !empty($item)) {
            $item['is_send'] == 1 && $result['isReady'] = 1;
            $msg = EvalPushTemplateModel::where(
                ['type' => 1, 'is_delete' => 0, 'is_open' => 1, 'rel_outpatient_id' => $outpatientId, 'group_label' => $item['current_group']]
            )->find();
            !empty($msg) && $result['diyMsg'] = $msg['push_text'];
        }

        return $result;
    }

    public static function ffq($consumerId, $outpatientId = 1, $birthId = '', $pregnancyState = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $result = self::$result;
        $weiXin = new Weixin();

        $where = ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'state' => 1];
        if ($pregnancyState) $where['pregnancy_state'] = $pregnancyState;
        $item = $weiXin->queryCommon('t_ffq_questionnaire_result', $where, '*');

        if ( !empty($item)) {
            $result['isSave'] = 1;
            $item['is_send'] == 1 && $result['isReady'] = 1;
            $msg = EvalPushTemplateModel::where(
                ['type' => 1, 'is_delete' => 0, 'is_open' => 1, 'rel_outpatient_id' => $outpatientId, 'group_label' => $item['current_group']]
            )->find();
            !empty($msg) && $result['diyMsg'] = $msg['push_text'];
        }

        return $result;
    }

    public static function risk($consumerId, $outpatientId = 1, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $result = self::$result;
        $weiXin = new Weixin();
        $item   = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], '*');

        if ( !empty($item)) {
            $result['isSave'] = 1;
            $item['is_send'] == 1 && $result['isReady'] = 1;
            $msg = EvalPushTemplateModel::where(
                ['type' => 1, 'is_delete' => 0, 'is_open' => 1, 'rel_outpatient_id' => $outpatientId, 'group_label' => $item['group_label']]
            )->find();
            !empty($msg) && $result['diyMsg'] = $msg['push_text'];
        }

        return $result;
    }

    public static function accurate($consumerId, $outpatientId = 1, $birthId = '', $pregnancyState = '')
    {
        return self::$result;
    }

}