<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/14 16:43
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class AutoPushModel
{

    public function saveAutoPushInfo($relOutpatient, $userType, $visitId, $tempId, $addDay, $groupLabel = NULL)
    {
        Db::query("
        
        INSERT INTO t_wx_pushnoticebatch(target_id, user_type, visit_id, push_time, temp_id, group_label) 
        SELECT 
           DISTINCT
           consumerInfo.id,
           $userType,
           $visitId,
           DATE_ADD(consumerInfo.`last_menstrual`, INTERVAL $addDay DAY),
           '$tempId',
           '$groupLabel'
           
        FROM
          `t_attention` attention 
          JOIN `t_wx_consumer_info` consumerInfo ON attention.`attention_user` = consumerInfo.`id`
        
        WHERE attention.`attention_source` = $relOutpatient
          AND attention.`source_type` = 3
          AND attention.`is_delete` = 0 
          AND datediff(now(), consumerInfo.`last_menstrual`) < $addDay 
       ");
    }

}