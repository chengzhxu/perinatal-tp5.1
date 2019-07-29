<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/23 14:35
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class StudioModel
{
    /**
     * 方法描述 查询妈妈列表 for doctor
     *
     * @author   zhd
     * @date     2019-07-23 18:01:30
     * @param    * @param $where
     * @param $str
     * @param $page
     * @param $pageSize
     * @name  time
     * @param $where
     * @return \think\Paginator
     */
    public function selectMotherListForDoctor($where, $str, $page, $pageSize)
    {
        $res = Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id')
            ->where($where)
            ->where($str)
            ->field(
                'distinct consumerInfo.id consumerId,consumerInfo.head_img_url headImgUrl,consumerInfo.mobile,consumerInfo.age,consumerInfo.real_name realName,consumerInfo.group_label groupLabel'
            )
            ->paginate($pageSize, false, ['page' => $page]);

        return $res;
    }

    /**
     * 方法描述 查询妈妈列表 for hospital
     *
     * @author   zhd
     * @date     2019-07-23 18:01:30
     * @param    * @param $where
     * @param $str
     * @param $page
     * @param $pageSize
     * @name  time
     * @param $where
     * @return \think\Paginator
     */
    public function selectMotherListForHospital($where, $str, $page, $pageSize)
    {
        $res = Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id')
            ->join('sys_dict_item item', 'item.id = consumerInfo.illness_label', 'left')
            ->where($where)
            ->where($str)
            ->where(
                'NOT EXISTS (SELECT 1 FROM  t_attention s WHERE s.`attention_source` IN (SELECT id FROM `t_wx_doctor_info` WHERE hospital_id = '
                .$where['attention_source']
                .') AND s.source_type=1 AND s.attention_user=t.attention_user AND s.is_delete=0 ) '
            )
            ->field(
                'distinct consumerInfo.id consumerId,consumerInfo.head_img_url headImgUrl,consumerInfo.mobile,consumerInfo.age,consumerInfo.real_name realName,item.item_value illnessLabel'
            )
            ->paginate($pageSize, false, ['page' => $page]);

        return $res;
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-23 18:01:30
     * @param    * @param $doctorId
     * @param $type
     * @name  time
     * @param $doctorId 医生id
     * @param $type     关注来源类型(0:自搜索; 1:医院; 2：医生；)
     * @return mixed
     */
    public function countGroupNumForDoctor($doctorId, $type)
    {
        return Db::name('config')->query(
            '
SELECT  
  item.`item_value` groupName, 
  item.`id` itemId, 
  COUNT(1) AS num 
FROM 
  `t_wx_consumer_info` consumerInfo 
  LEFT JOIN `sys_dict_item` item ON item.`id` = consumerInfo.`group_label` 
  LEFT JOIN (SELECT DISTINCT `attention_user` FROM t_attention WHERE `attention_source` = ? AND `source_type` = ? AND `is_delete` = 0 AND user_type = 2) attention ON attention.attention_user = consumerInfo.id 
WHERE  item.`is_delete` = 0 
    AND consumerInfo.`register_status` = 1 
    AND consumerInfo.`is_delete` = 0 
GROUP BY consumerInfo.`group_label` ',
            [$doctorId, $type]
        );
    }

    /**
     * 方法描述 count 医院新的病例的人数
     *
     * @author   zhd
     * @date     2019-07-23 18:01:30
     * @param    * @param $doctorId
     * @param $type
     * @name  time
     * @param $doctorId   医生id
     * @param $type       关注来源类型(0:自搜索; 1:医院; 2：医生；)
     * @param $hospitalId 医院id
     * @return mixed
     */
    public function countGroupNumForHospital($doctorId, $type, $hospitalId)
    {
        return Db::name('config')->query(
            '
SELECT  
  item.`item_value` groupName, 
  item.`id` itemId, 
  COUNT(1) AS num
FROM 
  `t_wx_consumer_info` consumerInfo 
  JOIN `t_consumer_evaluation` evaluation ON evaluation.`consumer_id` = consumerInfo.`id`
  LEFT JOIN `sys_dict_item` item ON item.`id` = consumerInfo.`group_label` 
  LEFT JOIN (SELECT 
		DISTINCT 
		t.`attention_user` 
	     FROM t_attention t
	     WHERE t.`attention_source` = ? 
	           AND t.`source_type` = ? 
	           AND t.`is_delete` = 0 
	           AND t.user_type = 2
	           AND NOT EXISTS (SELECT 1 FROM  t_attention s WHERE s.`attention_source` IN (SELECT id FROM `t_wx_doctor_info` WHERE hospital_id = ?) AND s.source_type=1 AND s.attention_user=t.attention_user AND s.is_delete=0 )) attention ON attention.attention_user = consumerInfo.id
WHERE  item.`is_delete` = 0 
    AND consumerInfo.`register_status` = 1 
    AND consumerInfo.`is_delete` = 0 
    AND evaluation.`appraisal` IS NOT NULL
GROUP BY consumerInfo.`group_label`  ',
            [$doctorId, $type, $hospitalId]
        );
    }

    /**
     * 方法描述 查询消费者信息
     *
     * @author   zhd
     * @date     2019-07-24 10:48:30
     * @param    * @param $consumerId
     * @name  time
     * @param $consumerId 消费者id
     * @return mixed
     */
    public function selectConsumerInfo($consumerId)
    {
        return Db::name('config')->query(
            "
SELECT 
  consumerInfo.id consumerInfoId,
  consumerInfo.`real_name`  realName, 
  INSERT(consumerInfo.mobile,4,4,'****') mobile, 
  item.`item_value` illnessLabel, 
  item1.item_value groupLabel, 
  consumerInfo.birth_date birthDate, 
  consumerInfo.registration_number registrationNumber,
  consumerInfo.last_menstrual lastMenstrual, 
  consumerInfo.due_date dueDate 
  
FROM 
  `t_wx_consumer_info` consumerInfo 
  LEFT JOIN `sys_dict_item` item ON consumerInfo.`illness_label` = item.`id` 
  LEFT JOIN `sys_dict_item` item1 ON consumerInfo.`group_label` = item1.`id` 
WHERE  item.`is_delete` = 0 
   AND consumerInfo.`id` = ? ",
            [$consumerId]
        );
    }

}