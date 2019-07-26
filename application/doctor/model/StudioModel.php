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
     * @param $str
     * @param $page
     * @param $pageSize
     * @return \think\Paginator
     */
    public function selectMotherListForDoctor($where,$str,$page,$pageSize){
        $res = Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention','attention.attention_user = consumerInfo.id')
            ->where($where)
            ->where($str)
            ->field('distinct consumerInfo.id consumerId,consumerInfo.head_img_url headImgUrl,consumerInfo.mobile,consumerInfo.age,consumerInfo.real_name realName,consumerInfo.group_label groupLabel')
            ->paginate($pageSize,false,['page' => $page]);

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
     * @param $str
     * @param $page
     * @param $pageSize
     * @return \think\Paginator
     */
    public function selectMotherListForHospital($where,$str,$page,$pageSize){
        $res = Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention','attention.attention_user = consumerInfo.id')
            ->join('sys_dict_item item','item.id = consumerInfo.illness_label','left')
            ->where($where)
            ->where($str)
            ->where('NOT EXISTS (SELECT 1 FROM  t_attention s WHERE s.`attention_source` IN (SELECT id FROM `t_wx_doctor_info` WHERE hospital_id = '.$where['attention_source'].') AND s.source_type=1 AND s.attention_user=t.attention_user AND s.is_delete=0 ) ')
            ->field('distinct consumerInfo.id consumerId,consumerInfo.head_img_url headImgUrl,consumerInfo.mobile,consumerInfo.age,consumerInfo.real_name realName,item.item_value illnessLabel')
            ->paginate($pageSize,false,['page' => $page]);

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
     * @param $doctorId
     * @param $type
     * @return mixed
     */
    public function countGroupNum($doctorId,$type){
        return Db::name('config')->query('
SELECT 
  DISTINCT 
  item.`item_value` groupName, 
  item.`id`, 
  COUNT(1) AS num, 
  consumerInfo.id
FROM 
  `t_attention` attention 
  LEFT JOIN `t_wx_consumer_info` consumerInfo ON consumerInfo.`id` = attention.`attention_user` 
  LEFT JOIN `sys_dict_item` item ON item.`id` = consumerInfo.`group_label` 
WHERE  attention.`attention_source` = ? 
    AND attention.`is_delete` = 0 
    AND item.`is_delete` = 0 
    AND consumerInfo.`register_status` = 1 
    AND attention.source_type = ?
GROUP BY consumerInfo.`group_label` ',[$doctorId,$type]);
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-24 10:48:30
     * @param    * @param $consumerId
     * @name  time
     * @param $consumerId
     * @return mixed
     */
    public function selectConsumerInfo($consumerId){
       return Db::name('config')->query("
SELECT 
  consumerInfo.`real_name`  realName, 
  INSERT(consumerInfo.mobile,4,4,'****') mobile, 
  item.`item_value` illnessLabel, 
  consumerInfo.birth_date birthDate, 
  consumerInfo.registration_number registrationNumber,
  consumerInfo.last_menstrual lastMenstrual, 
  consumerInfo.due_date dueDate 
  
FROM 
  `t_wx_consumer_info` consumerInfo 
  LEFT JOIN `sys_dict_item` item ON consumerInfo.`illness_label` = item.`id` 
WHERE  item.`is_delete` = 0 
   AND consumerInfo.`id` = ? ",[$consumerId]);
    }

    public function selectScanHospital($attentionSource,$sourceType,$userType){
        return Db::name('config')->query('
SELECT 
  attention_user 
FROM 
  t_attention 
WHERE attention_source = ?  
  AND source_type = ?  
  AND user_type = ?  
  AND is_delete = 0  ',[$attentionSource,$sourceType,$userType]);
    }

}