<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/24 17:08
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;


use think\Db;
use think\Model;

/**
 * Class EvaluationModel
 *
 * @datetime    2019/7/24 17:08
 * @description : 消费者测评Model
 * @package     app\v1\model
 */
class EvaluationModel extends Model
{

    protected $name = 't_consumer_evaluation';


    public function getAuditNum($relOutpatient, $start, $end)
    {

        return Db::table('t_attention')
            ->alias('attention')
            ->join('t_wx_consumer_info consumerInfo', 'attention.attention_user = consumerInfo.id')
            ->where(
                [
                    ['attention.attention_source', '=', $relOutpatient],
                    ['attention.source_type', '=', 3],
                    ['attention.is_delete', '=', 0],
                    ['consumerInfo.is_audit', '=', 1],
                    ['consumerInfo.audit_time', '>=', $start],
                    ['consumerInfo.audit_time', '<=', $end],
                ]
            )
            ->field('count(distinct consumerInfo.id) num')
            ->find();
    }
}