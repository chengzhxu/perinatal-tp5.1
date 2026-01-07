<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/10 13:52
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use app\utils\Constant;
use think\Db;

class ClientModel
{

    /**
     * 方法描述
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-09-10 13::52:30
     */
    public function getManagementEd()
    {

        return Db::name('t_wx_consumer_info')
            ->where('TIMESTAMPDIFF(WEEK,last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),\'%Y-%m-%d\')) > 42')
            ->count();
    }

    /**
     * 方法描述 获取部门营养筛查人数
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-09-11 13:44:30
     */
    public function getScreeningNum($relOutpatientId)
    {

        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2')
            ->join('t_ffq_questionnaire_result result', 'result.`consumer_id` = consumerInfo.`id` AND result.`is_delete` = 0')
            ->where(
                [
                    'attention.source_type' => 3,
                    'attention.attention_source' => $relOutpatientId,
                    'attention.is_delete' => 0,
                ]
            )
            ->field('DISTINCT consumerInfo.id consumerId')
            ->select();
    }

    public function countAccurateNum($hospitalId, $outpatientId)
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_log_accurate accurate', 'consumerInfo.`id` = accurate.`consumer_id`')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.`user_type` = 2')
            ->whereRaw("attention.attention_source = (SELECT id FROM t_hospital_outpatient WHERE hospital_id = $hospitalId AND outpatient_id = $outpatientId AND is_delete = 0 AND op_status = 0 )")
            ->where(
                [
                    'attention.source_type' => 3,
                    'consumerInfo.is_delete' => 0,
                    'attention.is_delete' => 0,
                ]
            )
            ->field('
                    DISTINCT consumerInfo.`id` consumerId
            ')
            ->group("consumerInfo.`id`")
            ->select();
    }

    public function countWeightWarning($relOutpatientId)
    {
        $sub = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->join('t_attention attention', 'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2')
            ->join('t_delivery_result delivery', 'delivery.consumer_id = consumerInfo.id', 'left')
            ->where(
                [
                    'attention.attention_source' => $relOutpatientId,
                    'attention.source_type' => 3,
                    'attention.is_delete' => 0,
                    'delivery.is_delete' => 0,
                    'consumerInfo.births' => 1,
                    'consumerInfo.pregnancy_state' => Constant::PREGNANCY_STATE[1],
                ]
            )
            ->field('DISTINCT consumerInfo.id consumerId, delivery.id deliveryId ')
            ->order('delivery.is_born ASC,
		delivery.delivery_time DESC,
		delivery.pregnancy_date DESC,
		delivery.id DESC')
            ->buildSql();

        $sub2 = "(SELECT *  FROM {$sub} `t` 
        GROUP BY `t`.`consumerId` )";
        return Db::table($sub2)
            ->field('COUNT(*) total')
            ->alias('t1')
            ->join('t_consumer_warning warning', 'warning.consumer_id = t1.consumerId AND warning.delivery_id = t1.deliveryId')
            ->whereRaw('warning.is_delete = 0
	AND warning.operation_type != 1
	AND warning.weight_warning = 1
	AND warning.op_status = 0')
            ->select();
    }
}