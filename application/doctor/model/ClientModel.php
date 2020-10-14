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


use think\Db;

class ClientModel
{

    /**
     * 方法描述
     *
     * @author   zhd
     * @date 2020-09-10 13::52:30
     * @param
     * @name time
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
     * @author   zhd
     * @date 2020-09-11 13:44:30
     * @param
     * @name time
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
                ]
            )
            ->field('COUNT(DISTINCT consumerInfo.id) num')
            ->find();
    }
}