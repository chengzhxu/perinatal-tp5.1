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

use app\utils\Constant;
use think\Db;

class StudioModel
{
    // 本人
    /**
     * 方法描述 查询妈妈列表 for doctor
     *
     * @param    * @param $where
     * @param $str
     * @param $page
     * @param $pageSize
     * @name  time
     * @param $where
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-07-23 18:01:30
     */
    public function selectMotherListForDoctor($where, $base, $str, $page = 1, $pageSize = 15)
    {
        $where['source_type'] = 2;
        $where['user_type'] = 2;
        $where['is_delete'] = 0;

        $sql = Db::name('config')
            ->name('t_attention')
            ->where($where)
            ->field('DISTINCT attention_user')
            ->buildSql();

        $res = Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id 
                and illness.is_delete = 0 and illness.op_status = 0',
                'left'
            )
            ->join(
                't_sys_dict_item item',
                'item.item_key = illness.illness_label and item.is_delete = 0
            and item.item_value1 = consumerInfo.group_label ',
                'left'
            )
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->where($str)
            ->where($base)
            ->where('consumerInfo.register_status = 1')
            ->where('consumerInfo.id in (' . $sql . ')')
            ->where('consumerInfo.is_evaluation', '=', '1')
            ->field(
                'distinct consumerInfo.id consumerId,userInfo.head_img_url headImgUrl,INSERT ( consumerInfo.mobile, 4, 4, "****" ) mobile,consumerInfo.birth_date birthDate,consumerInfo.real_name realName,(SELECT GROUP_CONCAT(itemill.item_value) FROM t_consumer_illness ill LEFT JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key WHERE ill.op_status = 0 and consumer_id = consumerInfo.id AND itemill.item_value1 = consumerInfo.`group_label`) illnessLabel '
            )
            ->order('consumerInfo.id desc')
            ->group(
                'consumerInfo.id ,userInfo.head_img_url,consumerInfo.mobile,consumerInfo.real_name'
            )
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $res;
    }

    /**
     * 方法描述 查询妈妈列表 for hospital
     *
     * @param    * @param $where
     * @param $str
     * @param $page
     * @param $pageSize
     * @name  time
     * @param $where
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-07-23 18:01:30
     */
    public function selectMotherListForHospital($where, $base, $str, $page = 1, $pageSize = 15)
    {
        $where['attention.source_type'] = 1;
        $where['attention.user_type'] = 2;
        $where['attention.is_delete'] = 0;

        $res = Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id 
                    and illness.is_delete = 0 and illness.op_status = 0',
                'left'
            )
            ->join('t_wx_user_info userInfo', 'userInfo.`id` = consumerInfo.`user_id`')
            ->join(
                't_sys_dict_item item',
                'item.`id` = illness.`illness_label` 
            and item.item_value1 = consumerInfo.group_label and illness.is_delete = 0',
                'left '
            )
            ->join('t_attention attention', 'consumerInfo.id = attention.attention_user')
            ->where($where)
            ->where($str)
            ->where($base)
            ->where('consumerInfo.is_evaluation', '=', '1')
            ->where('consumerInfo.register_status', '=', '1')
            ->where(
                'NOT EXISTS (SELECT 1 FROM  t_attention s WHERE s.`attention_source` IN (SELECT id FROM `t_wx_doctor_info` WHERE hospital_id = '
                . $where['attention.attention_source']
                . ') AND s.source_type=2 AND s.attention_user=attention.attention_user AND s.is_delete=0 ) '
            )
            ->field(
                'DISTINCT consumerInfo.id consumerId,INSERT(consumerInfo.mobile,4,4,"****") mobile, consumerInfo.birth_date birthDate,consumerInfo.real_name realName,userInfo.`head_img_url` headImgUrl,(SELECT GROUP_CONCAT(itemill.item_value) FROM t_consumer_illness ill LEFT JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key WHERE ill.op_status = 0 and consumer_id = consumerInfo.id AND itemill.item_value1 = consumerInfo.`group_label`) illnessLabel '
            )
            ->order('consumerInfo.id desc')
            ->group('consumerInfo.id')
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $res;
    }

    /**
     * 方法描述
     *
     * @param    * @param $data
     * @param $str
     * @name  time
     * @param $data
     * @param $str
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-08-03 17:50:30
     */
    public function selectMotherListNational($data, $str, $isNull, $page = 1, $pageSize = 15)
    {
        $where = [
            'consumerInfo.is_delete' => 0,
            'userInfo.is_delete' => 0,
            'consumerInfo.is_evaluation' => 1,
            'consumerInfo.register_status' => 1,
        ];

        return Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id and illness.is_delete = 0 and illness.op_status = 0',
                'left'
            )
            ->join('t_wx_user_info userInfo', 'userInfo.`id` = consumerInfo.`user_id`')
            ->join(
                't_sys_dict_item item',
                'item.`item_key` = illness.`illness_label` and item.is_delete = 0 
            and item.item_value1 = consumerInfo.group_label',
                'left '
            )
            ->where($where)
            ->where($data)
            ->where($str)
            ->where($isNull)
            ->field(
                'DISTINCT consumerInfo.id consumerId,INSERT(consumerInfo.mobile,4,4,"****") mobile, 
                consumerInfo.birth_date birthDate,consumerInfo.real_name realName,userInfo.`head_img_url` headImgUrl,
                (SELECT GROUP_CONCAT(itemill.item_value) FROM t_consumer_illness ill LEFT JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key WHERE ill.op_status = 0 and consumer_id = consumerInfo.id AND itemill.item_value1 = consumerInfo.`group_label`) illnessLabel'
            )
            ->order('consumerInfo.id desc')
            ->group(
                '`consumerInfo`.`id` ,userInfo.head_img_url,consumerInfo.mobile,consumerInfo.real_name'
            )
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    /**
     * 方法描述
     *
     * @param    * @param $hospitalId
     * @param     $isNull
     * @param int $page
     * @param int $pageSize
     * @name      tim
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-08-03 18:21:30
     */
    public function selectMotherListHospital($hospitalId, $base, $str, $isNull, $page = 1, $pageSize = 15)
    {
        $where = [
            'consumerInfo.is_delete' => 0,
            'userInfo.is_delete' => 0,
            'consumerInfo.is_evaluation' => 1, //TODO
            'consumerInfo.register_status' => 1,
        ];

        return Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id  
                    AND `illness`.`is_delete` = 0 and illness.op_status = 0',
                'left'
            )
            ->join('t_wx_user_info userInfo', 'userInfo.`id` = consumerInfo.`user_id`')
            ->join(
                't_sys_dict_item item',
                'item.`item_key` = illness.`illness_label` AND `item`.`is_delete` = 0 
            and item.item_value1 = consumerInfo.group_label ',
                'left '
            )
            ->where($where)
            ->where(
                "consumerInfo.id IN (SELECT DISTINCT attention_user FROM t_attention WHERE attention_source IN (SELECT id FROM t_wx_doctor_info WHERE hospital_id = $hospitalId AND is_delete = 0) AND `is_delete` = '0'  AND source_type = 2 AND user_type = 2)"
            )
            ->where($isNull)
            ->where($str)
            ->where($base)
            ->field(
                'DISTINCT consumerInfo.id consumerId,INSERT(consumerInfo.mobile,4,4,"****") mobile, 
                consumerInfo.birth_date birthDate,consumerInfo.real_name realName,userInfo.`head_img_url` headImgUrl,
                GROUP_CONCAT( DISTINCT item.item_value SEPARATOR ",")  illnessLabel,  (SELECT GROUP_CONCAT(itemill.item_value) FROM t_consumer_illness ill LEFT JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key WHERE ill.op_status = 0 and consumer_id = consumerInfo.id AND itemill.item_value1 = consumerInfo.`group_label`) illnessLabel 
'
            )
            ->order('consumerInfo.id desc')
            ->group(
                '`consumerInfo`.`id` ,userInfo.head_img_url,consumerInfo.mobile,consumerInfo.real_name'
            )
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    /**
     * 方法描述
     *
     * @param    * @param $doctorId
     * @param $type
     * @name  time
     * @param $doctorId 医生id
     * @param $type     关注来源类型(0:自搜索; 1:医院; 2：医生；)
     * @return mixed
     * @author   zhd
     * @date     2019-07-23 18:01:30
     */
    public function countGroupNumForDoctor($doctorId, $type)
    {
        return Db::name('config')->query(
            '
SELECT  
  item.`item_key` item_key, 
  item.`id` itemId, 
  COUNT(1) AS num 
FROM 
  `t_wx_consumer_info` consumerInfo 
  LEFT JOIN `t_sys_dict_item` item ON item.`id` = consumerInfo.`group_label` 
  LEFT JOIN (SELECT DISTINCT `attention_user` FROM t_attention WHERE `attention_source` = ? AND `source_type` = ? AND `is_delete` = 0 AND user_type = 2) attention ON attention.attention_user = consumerInfo.id 
WHERE  item.`is_delete` = 0 
    AND consumerInfo.`register_status` = 1 
    AND consumerInfo.`is_delete` = 0 
GROUP BY consumerInfo.`group_label` ',
            [$doctorId, $type]
        );
    }

    /**
     * 方法描述 count 分组数量 for 主任 项目负责人 新的病例
     *
     * @param $doctorId   医生id
     * @param $type       关注来源类型(0:自搜索; 1:医院; 2：医生；)
     * @param $hospitalId 医院id
     * @return mixed
     * @author   zhd
     * @date     2019-07-23 18:01:30
     */
    public function countGroupNumForHospital($hospitalId)
    {
        $where = [
            'consumerInfo.is_delete' => 0,
        ];

        return Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'consumerInfo.id = attention.attention_user AND `attention`.`is_delete` = 0 and attention.`user_type` = 2 AND `attention`.`source_type` = 1 AND `attention`.`attention_source` ='
                . $hospitalId
            )
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id and userInfo.is_delete = 0')
            ->where($where)
            ->where(
                "NOT EXISTS (SELECT 1 FROM  t_attention s WHERE s.`attention_source` IN 
            (SELECT id FROM `t_wx_doctor_info` WHERE hospital_id = $hospitalId) AND s.source_type = 2 AND 
            s.`user_type` = 2 AND s.attention_user=attention.attention_user AND s.is_delete=0 )"
            )
            ->where('consumerInfo.is_evaluation = 1')
            ->where('consumerInfo.register_status = 1')
            ->field(
                'consumerInfo.`group_label` item_key,COUNT(DISTINCT attention.`attention_user`,attention.`user_type`) num'
            )
            ->group('consumerInfo.group_label')
            ->select();
    }

    /**
     * 方法描述 count 分组数量 for 主任 项目负责人 我的病例
     *
     * @param $hospitalId 医院id
     * @author   zhd
     * @date     2019-08-05 22:52:30
     * @name  time
     */
    public function countGroupNumMyNum($hospitalId)
    {
        $where = [
            'attention.is_delete' => 0,
            'attention.source_type' => 2,
            'attention.user_type' => 2,
        ];

        return Db::name('config')
            ->name('t_attention')
            ->alias('attention')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.id = attention.attention_user')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->where($where)
            ->where("attention.attention_source IN (SELECT id FROM t_wx_doctor_info WHERE hospital_id = $hospitalId)")
            ->where('consumerInfo.is_evaluation = 1')
            ->where('consumerInfo.register_status = 1')
            ->field(
                'consumerInfo.group_label item_key,count(distinct attention.`attention_user`,attention.`user_type`) num'
            )
            ->group('consumerInfo.group_label')
            ->select();
    }

    /**
     * 方法描述 count全国的妈妈人数 按组分类
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-05 17:18:30
     */
    public function countGroupNumForNational($str)
    {
        return Db::name('config')
            ->name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id and userInfo.is_delete = 0')
            ->where($str)
            ->where('consumerInfo.is_delete = 0')
            ->where('consumerInfo.is_evaluation = 1')
            ->where('consumerInfo.register_status = 1')
            ->field('consumerInfo.group_label as item_key,count(1) as num')
            ->group('consumerInfo.group_label')
            ->select();
    }

    /**
     * 方法描述 count医生本人的妈妈数 按组分类
     *
     * @param    * @param $doctorId
     * @name  time
     * @param $doctorId
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-08-06 11:23:30
     */
    public function countGroupNumDoctor($doctorId)
    {
        $array = [
            'attention.attention_source' => $doctorId,
            'attention.source_type' => 2,
            'attention.user_type' => 2,
            'attention.is_delete' => 0,
        ];

        return Db::name('config')
            ->name('t_attention')
            ->alias('attention')
            ->join(
                't_wx_consumer_info consumerInfo',
                'consumerInfo.id = attention.attention_user 
                    and consumerInfo.is_evaluation = 1 and consumerInfo.register_status = 1'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id and userInfo.is_delete = 0'
            )
            ->where($array)
            ->field(
                'consumerInfo.group_label as item_key,count(DISTINCT attention.attention_user,attention.user_type) as num'
            )
            ->group('consumerInfo.group_label')
            ->select();
    }

    /**
     * 方法描述 查询消费者信息
     *
     * @param    * @param $consumerId
     * @name  time
     * @param $consumerId 消费者id
     * @return mixed
     * @author   zhd
     * @date     2019-07-24 10:48:30
     */
    public function selectConsumerInfo($consumerId, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('config')->query(
            "
SELECT 
  consumerInfo.id consumerInfoId,
  consumerInfo.`real_name`  realName, 
  INSERT(consumerInfo.mobile,4,4,'****') mobile, 
  GROUP_CONCAT(item.`item_value`) illnessLabel, 
  item1.item_value groupLabel, 
  consumerInfo.group_label groupLabelString, 
  consumerInfo.is_evaluation isEvaluation, 
  consumerInfo.birth_date birthDate, 
  consumerInfo.births births, 
  consumerInfo.registration_number registrationNumber,
  consumerInfo.last_menstrual lastMenstrual, 
  consumerInfo.due_date dueDate, 
  userInfo.head_img_url headImgUrl, 
  ifnull(warning.weight_warning, 0) weightWarning,
  consumerInfo.educational_level educationalLevel,
  consumerInfo.height height,
  consumerInfo.pregnancy_weight pregnancyWeight,
  consumerInfo.born_weight bornWeightInx,
  case consumerInfo.born_weight when 0 then '未知' when 1 then '2.5kg以下' when 2 then '2.5kg到4kg' when 3 then '4kg以上' end as bornWeight,
  consumerInfo.profession,
  consumerInfo.pregnancy_state pregnancyState 
  
FROM 
  `t_wx_consumer_info` consumerInfo 
  LEFT JOIN `t_sys_dict_item` item1 ON consumerInfo.`group_label` = item1.`item_key` AND item1.is_delete = 0 
  LEFT JOIN t_consumer_illness illness ON illness.consumer_id = consumerInfo.id AND illness.is_delete = 0 AND illness.op_status = 0 AND delivery_id = {$birthId} 
  LEFT JOIN `t_sys_dict_item` item ON illness.`illness_label` = item.`item_key` AND item.is_delete = 0 AND item.item_value1 = consumerInfo.group_label 
  join t_wx_user_info userInfo on userInfo.id = consumerInfo.user_id 
  LEFT JOIN t_consumer_warning warning ON warning.consumer_id = consumerInfo.id AND warning.is_delete = 0 AND warning.op_status = 0 
WHERE  userInfo.is_delete = 0 
   AND consumerInfo.`id` = ? 
   and consumerInfo.register_status = 1 
   and consumerInfo.perfect_status = 1 
GROUP BY consumerInfo.id,consumerInfo.`real_name`,consumerInfo.mobile,item1.item_value,consumerInfo.birth_date,consumerInfo.registration_number,
 consumerInfo.last_menstrual,consumerInfo.due_date,userInfo.head_img_url,warning.weight_warning  ",
            [$consumerId]
        );
    }

    /**
     * 方法描述 查询妈妈是否扫过医院医生的二维码
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-06 14:49:30
     */
    public function countConsumerScan($hospitalId, $consumerId)
    {
        $array = [
            'source_type' => 2,
            'user_type' => 2,
            'attention_user' => $consumerId,
            'is_delete' => 0,
        ];

        return Db::name('config')
            ->name('t_attention')
            ->where("attention_source IN (SELECT id FROM `t_wx_doctor_info` WHERE hospital_id = $hospitalId)")
            ->where($array)
            ->count();
    }

    public function selectMotherList($data, $where, $copy)
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id AND illness.is_delete = 0 AND illness.op_status = 0',
                'left'
            )
            ->join(
                '(SELECT ill.consumer_id,itemill.item_value1,GROUP_CONCAT(itemill.item_value) AS illnessLabel FROM t_consumer_illness ill  
JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key  
WHERE ill.op_status = 0 and ill.is_delete = 0
GROUP BY ill.consumer_id,itemill.item_value1) consumerIllness',
                'consumerInfo.id =consumerIllness.consumer_id AND consumerInfo.`group_label` =consumerIllness.item_value1 ',
                'left'
            )
            ->join('t_sys_dict_item item', 'item.item_key = consumerInfo.group_label and item.is_delete = 0', 'left')
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0', 'left')
            ->where(
                "( (attention.`source_type` = 3  AND attention.`attention_source` = (select id from t_hospital_outpatient where hospital_id = "
                . $data['hospitalId'] . " and outpatient_id = " . $data['departmentId']
                . " and is_delete = 0 and op_status = 0 ) ))"
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    // 'consumerInfo.is_evaluation'   => 1,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                ]
            )
            ->where($where)
            ->where($copy)
            ->group('consumerInfo.id')
            ->order('weightWarning desc, consumerInfo.reg_time desc')
            ->field(
                'DISTINCT consumerInfo.id consumerId,
                            consumerInfo.registration_number registrationNumber,
	                        userInfo.head_img_url headImgUrl,
	                        INSERT (consumerInfo.mobile, 4, 4, "****") mobile,
	                        consumerInfo.birth_date birthDate,
	                        consumerInfo.real_name realName,
	                        consumerIllness.illnessLabel,
	                         consumerInfo.create_time,
	                         consumerInfo.last_menstrual lastMenstrual,
	                         item.item_value groupLabelString,
	                         DATE_FORMAT(consumerInfo.reg_time, "%Y-%m-%d") regTime,
	                         IFNULL(warning.weight_warning, 0) weightWarning,
	                         if(IFNULL(warning.weight_warning, 0) = 0, "", "增重异常") weightWarningString'
            )
            ->paginate($data['pageSize'], FALSE, ['page' => $data['page']]);
    }

    public function countMotherListAll($data, $where, $copy)
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id AND illness.is_delete = 0 AND illness.op_status = 0',
                'left'
            )
            ->join(
                '(SELECT ill.consumer_id,itemill.item_value1,GROUP_CONCAT(itemill.item_value) AS illnessLabel FROM t_consumer_illness ill  
JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key  
WHERE ill.op_status = 0 and ill.is_delete = 0
GROUP BY ill.consumer_id,itemill.item_value1) consumerIllness',
                'consumerInfo.id =consumerIllness.consumer_id AND consumerInfo.`group_label` =consumerIllness.item_value1 ',
                'left'
            )
            ->join('t_sys_dict_item item', 'item.item_key = consumerInfo.group_label and item.is_delete = 0', 'left')
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0', 'left')
            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0 AND warningPush.`gestational_week` = TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d"))', 'left')
            ->where(
                "( (attention.`source_type` = 3  AND attention.`attention_source` = (select id from t_hospital_outpatient where hospital_id = "
                . $data['hospitalId'] . " and outpatient_id = " . $data['departmentId']
                . " and is_delete = 0 and op_status = 0 ) ))"
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                ]
            )
            ->where($where)
            ->where($copy)
            ->field(
                'count(DISTINCT consumerInfo.id) num'
            )
            ->select();
    }

    public function selectPatientListAdmin($data, $where, $copy, $raw = ' 1 = 1 ', $hospitalId)
    {
        $field = "DISTINCT consumerInfo.id consumerId,
                userInfo.head_img_url headImgUrl,
                INSERT (consumerInfo.mobile, 4, 4, '****') mobile,
                consumerInfo.real_name realName,
                consumerInfo.height height, 
                consumerInfo.pregnancy_weight pregnancyWeight,
                consumerInfo.now_weight nowWeight,
                consumerInfo.last_menstrual lastMenstrual,
                consumerInfo.is_evaluation isEvaluation,
                consumerInfo.group_label groupLabel,
                consumerInfo.pregnancy_state pregnancyState, 
                GROUP_CONCAT(DISTINCT tags.name ) tagsName,
                GROUP_CONCAT(DISTINCT clinical.clinical_tag) clinicalList,
                consumerInfo.registration_number registrationNumber,
                consumerInfo.birth_date birthDate,
                consumerInfo.create_time, 
                consumerInfo.reg_time regTime,
                consumerInfo.is_audit isAudit,
                consumerInfo.audit_time auditTime,
                consumerInfo.is_vip isVip,
                IF(warning.weight_warning = 0 or warning.weight_warning is null, if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 0, 1), if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 2, 1)) weightWarning,
                IF ( weight.id IS NULL, '未记录', IF ( pweight.id IS NULL, '当前孕周未记录', IF ( warning.weight_warning = 0  OR warning.weight_warning IS NULL, IF (( warningPush.is_push = 0 OR warningPush.is_push IS NULL ), '合理', '增重异常已处理' ), IF (( warningPush.is_push = 0 OR warningPush.is_push IS NULL ), '增重异常未处理', '增重异常已处理' )))) weightWarningString ";

        $presql = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join(
                '( SELECT id, consumer_id, is_born, pregnancy_date, delivery_time FROM t_delivery_result WHERE is_delete = 0 AND is_born = 0 GROUP BY consumer_id ORDER BY id DESC ) `delivery`',
                '`delivery`.consumer_id = consumerInfo.id',
                'left'
            )
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0 AND IF(delivery.is_born=0,`warning`.delivery_id = `delivery`.id,`warning`.delivery_id = 0) ', 'left')
            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0 
                AND IF(delivery.is_born=0,`warningPush`.delivery_id = `delivery`.id,`warningPush`.delivery_id = 0) 
                AND TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d")) = warningPush.gestational_week', 'left')
            ->join('t_consumer_weight weight', 'weight.consumer_id=consumerInfo.id AND weight.is_delete=0 AND IF(delivery.is_born=0,`weight`.delivery_id = `delivery`.id,`weight`.delivery_id = 0) ', 'left')
            ->join('t_consumer_pregnancy_weight pweight', "pweight.consumer_id=consumerInfo.id AND pweight.is_delete=0 AND pweight.weight_change IS NOT NULL AND IF(delivery.is_born=0,`pweight`.delivery_id = `delivery`.id,`pweight`.delivery_id = 0) AND pweight.gestation_age = TIMESTAMPDIFF( WEEK, consumerInfo.last_menstrual, DATE_FORMAT( DATE_ADD( NOW(), INTERVAL 1 DAY ), '%Y-%m-%d' ))", 'left')
            ->join('t_consumer_tags consumer_tag', 'consumer_tag.consumer_id = consumerInfo.id ', 'left')
            ->join('t_common_tags tags', 'tags.id = consumer_tag.tag_id ', 'left')
            ->join('t_clinical_diagnose clinical', 'clinical.consumer_id=consumerInfo.id AND clinical.is_delete=0 AND IF(delivery.is_born=0,`clinical`.delivery_id = `delivery`.id,`clinical`.delivery_id = 0) ', 'left');

        if ($data['bloodSugarStatus'] != '') {
            //从未记录
            $presql = $presql->join('t_user_record_result bloodRes', "bloodRes.consumer_id=consumerInfo.id AND IF(delivery.is_born=0,`bloodRes`.delivery_id = `delivery`.id,`bloodRes`.delivery_id = 0) AND bloodRes.is_delete=0 AND bloodRes.record_type in ('1001', '1002', '1003', '1004', '1005', '1006', '1007', '1008', '1009', '1010', '1011') AND bloodRes.record_value is not NULL", 'left')
                ->join('t_glucometer_bind gbind', "gbind.consumer_id=consumerInfo.id AND gbind.record_time IS NOT NULL AND IF(delivery.is_born is NULL,1 = 1, IF(delivery.is_born = 0, gbind.record_time>=delivery.pregnancy_date,gbind.record_time>=delivery.delivery_time))", 'left')
                ->join('t_cgm_fingertip_record fingertip', "fingertip.consumer_id=consumerInfo.id AND fingertip.is_delete=0 AND IF(delivery.is_born is NULL,1 = 1, IF(delivery.is_born = 0, fingertip.record_time>=delivery.pregnancy_date,fingertip.record_time>=delivery.delivery_time))", 'left');
        }
//        else if ($data['bloodSugarStatus'] == 2) {
//            //本周未记录
//            $presql = $presql->join('t_user_record_result bloodRes', "bloodRes.consumer_id=consumerInfo.id AND IF(delivery.is_born=0,`bloodRes`.delivery_id = `delivery`.id,`bloodRes`.delivery_id = 0) AND bloodRes.is_delete=0 AND bloodRes.record_type in ('1001', '1002', '1003', '1004', '1005', '1006', '1007', '1008', '1009', '1010', '1011') AND bloodRes.record_value is not NULL AND bloodRes.record_date >= DATE_ADD(delivery.pregnancy_date,INTERVAL TIMESTAMPDIFF(WEEK, delivery.pregnancy_date, NOW())*7 DAY) ", 'left')
//                ->join('t_glucometer_bind gbind', "gbind.consumer_id=consumerInfo.id AND gbind.record_time IS NOT NULL AND AND gbind.record_time>=DATE_ADD(delivery.pregnancy_date,INTERVAL TIMESTAMPDIFF(WEEK, delivery.pregnancy_date, NOW())*7 DAY) ", 'left')
//                ->join('t_cgm_fingertip_record fingertip', "fingertip.consumer_id=consumerInfo.id AND fingertip.is_delete=0 AND AND fingertip.record_time >= DATE_ADD(delivery.pregnancy_date,INTERVAL TIMESTAMPDIFF(WEEK, delivery.pregnancy_date, NOW())*7 DAY) ", 'left');
//        }

        if ($data['screeningType'] == 1) {
            $presql = $presql->join('t_ffq_questionnaire_result res', 'res.consumer_id = consumerInfo.id AND `res`.delivery_id = `delivery`.id  and res.is_delete = 0 ', 'left');
        }
        if ($data['screeningType'] == 2) {
            $presql = $presql->join('t_log_evaluation_reject reject', 'reject.consumer_id = consumerInfo.id and reject.is_delete = 0 and reject.op_status = 0 and reject.type = 1', 'left');
        }
        if ($data['screeningType'] == 3) {
            $presql = $presql->join('t_risk_screening_result riskScreening', 'riskScreening.consumer_id = consumerInfo.id and riskScreening.is_delete = 0', 'left');
        }
//        if ($data['isVip'] != '') {
//            $presql = $presql->join('t_consumer_pay_log pays', "pays.consumer_id = consumerInfo.id AND pays.hospital_id = '{$hospitalId}' AND pays.service_time >= NOW() ", 'left');
//        }

        return $presql
            ->where(
                "( (attention.`source_type` = 3  AND attention.`attention_source` = {$data['relOutpatientId']}))"
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                ]
            )
            ->where($where)
            ->where($copy)
            ->where($raw)
            ->group('consumerInfo.id')
            ->order('consumerInfo.id desc')
            ->field($field)
            ->paginate($data['pageSize'], FALSE, ['page' => $data['page']]);
    }

    public function countPatientListAdmin($data, $where, $copy, $raw = ' 1 = 1 ', $hospitalId)
    {
        $presql = Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join(
                '( SELECT id, consumer_id, is_born, pregnancy_date, delivery_time FROM t_delivery_result WHERE is_delete = 0 AND is_born = 0 GROUP BY consumer_id ORDER BY id DESC ) `delivery`',
                '`delivery`.consumer_id = consumerInfo.id',
                'left'
            )
            ->join('t_consumer_weight weight', 'weight.consumer_id=consumerInfo.id AND weight.is_delete=0 AND IF(delivery.is_born=0,`weight`.delivery_id = `delivery`.id,`weight`.delivery_id = 0) ', 'left')
            ->join('t_consumer_pregnancy_weight pweight', "pweight.consumer_id=consumerInfo.id AND pweight.is_delete=0 AND pweight.weight_change IS NOT NULL AND IF(delivery.is_born=0,`pweight`.delivery_id = `delivery`.id,`pweight`.delivery_id = 0) AND pweight.gestation_age = TIMESTAMPDIFF( WEEK, consumerInfo.last_menstrual, DATE_FORMAT( DATE_ADD( NOW(), INTERVAL 1 DAY ), '%Y-%m-%d' ))", 'left')
            ->join('t_consumer_tags consumer_tag', 'consumer_tag.consumer_id = consumerInfo.id ', 'left')
            ->join('t_common_tags tags', 'tags.id = consumer_tag.tag_id ', 'left');

        if ($data['bloodSugarStatus'] != '') {
            //从未记录
            $presql = $presql->join('t_user_record_result bloodRes', "bloodRes.consumer_id=consumerInfo.id AND IF(delivery.is_born=0,`bloodRes`.delivery_id = `delivery`.id,`bloodRes`.delivery_id = 0) AND bloodRes.is_delete=0 AND bloodRes.record_type in ('1001', '1002', '1003', '1004', '1005', '1006', '1007', '1008', '1009', '1010', '1011') AND bloodRes.record_value is not NULL", 'left')
                ->join('t_glucometer_bind gbind', "gbind.consumer_id=consumerInfo.id AND gbind.record_time IS NOT NULL AND IF(delivery.is_born is NULL,1 = 1, IF(delivery.is_born = 0, gbind.record_time>=delivery.pregnancy_date,gbind.record_time>=delivery.delivery_time))", 'left')
                ->join('t_cgm_fingertip_record fingertip', "fingertip.consumer_id=consumerInfo.id AND fingertip.is_delete=0 AND IF(delivery.is_born is NULL,1 = 1, IF(delivery.is_born = 0, fingertip.record_time>=delivery.pregnancy_date,fingertip.record_time>=delivery.delivery_time))", 'left');
        }
//        else if ($data['bloodSugarStatus'] == 2) {
//            //本周未记录
//            $presql = $presql->join('t_user_record_result bloodRes', "bloodRes.consumer_id=consumerInfo.id AND IF(delivery.is_born=0,`bloodRes`.delivery_id = `delivery`.id,`bloodRes`.delivery_id = 0) AND bloodRes.is_delete=0 AND bloodRes.record_type in ('1001', '1002', '1003', '1004', '1005', '1006', '1007', '1008', '1009', '1010', '1011') AND bloodRes.record_value is not NULL AND bloodRes.record_date >= DATE_ADD(delivery.pregnancy_date,INTERVAL TIMESTAMPDIFF(WEEK, delivery.pregnancy_date, NOW())*7 DAY) ", 'left')
//                ->join('t_glucometer_bind gbind', "gbind.consumer_id=consumerInfo.id AND gbind.record_time IS NOT NULL AND AND gbind.record_time>=DATE_ADD(delivery.pregnancy_date,INTERVAL TIMESTAMPDIFF(WEEK, delivery.pregnancy_date, NOW())*7 DAY) ", 'left')
//                ->join('t_cgm_fingertip_record fingertip', "fingertip.consumer_id=consumerInfo.id AND fingertip.is_delete=0 AND AND fingertip.record_time >= DATE_ADD(delivery.pregnancy_date,INTERVAL TIMESTAMPDIFF(WEEK, delivery.pregnancy_date, NOW())*7 DAY) ", 'left');
//        }
        if ($data['screeningType'] == 1) {
            $presql = $presql->join('t_ffq_questionnaire_result res', 'res.consumer_id = consumerInfo.id AND `res`.delivery_id = `delivery`.id  and res.is_delete = 0 ', 'left');
        }
        if ($data['screeningType'] == 2) {
            $presql = $presql->join('t_log_evaluation_reject reject', 'reject.consumer_id = consumerInfo.id and reject.is_delete = 0 and reject.op_status = 0 and reject.type = 1', 'left');
        }
        if ($data['screeningType'] == 3) {
            $presql = $presql->join('t_risk_screening_result riskScreening', 'riskScreening.consumer_id = consumerInfo.id and riskScreening.is_delete = 0', 'left');
        }

        return $presql
            ->where(
                "( (attention.`source_type` = 3  AND attention.`attention_source` = {$data['relOutpatientId']}))"
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                ]
            )
            ->where($where)
            ->where($copy)
            ->where($raw)
            ->field('count(DISTINCT consumerInfo.id) total')
            ->select();
    }

    public function selectMotherListAdmin($data, $where, $copy, $raw = ' 1 = 1 ', $isMobile = 0)
    {
        $field = "DISTINCT consumerInfo.id consumerId,
                userInfo.head_img_url headImgUrl,
                INSERT (consumerInfo.mobile, 4, 4, '****') mobile,
                consumerInfo.real_name realName,
                consumerInfo.height height, 
                consumerInfo.pregnancy_weight pregnancyWeight,
                consumerInfo.now_weight nowWeight,
                 consumerInfo.last_menstrual lastMenstrual,
                 consumerInfo.is_evaluation isEvaluation,
                 consumerInfo.group_label groupLabel,
                 max(res.id) ffqId,
                 consumerInfo.pregnancy_state pregnancyState, GROUP_CONCAT(DISTINCT tags.name ) tagsName";
        if (!$isMobile) {
            $field .= ", consumerInfo.registration_number registrationNumber,
                consumerInfo.birth_date birthDate,
                consumerInfo.create_time, 
                consumerInfo.reg_time regTime,
                consumerInfo.is_audit isAudit,
                 consumerInfo.audit_time auditTime,
                 IF(warning.weight_warning = 0 or warning.weight_warning is null, if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 0, 1), if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), 2, 1)) weightWarning,
                 IF(warning.weight_warning = 0 or warning.weight_warning is null, if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), '合理', '增重异常已处理'), if((warningPush.is_push = 0 OR warningPush.is_push IS NULL), '增重异常未处理', '增重异常已处理')) weightWarningString";
        }

        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join(
                '( SELECT id, consumer_id FROM t_delivery_result WHERE is_delete = 0 GROUP BY consumer_id ORDER BY is_born ASC, delivery_time DESC, pregnancy_date DESC, id DESC ) `delivery`',
                '`delivery`.consumer_id = consumerInfo.id',
                'left'
            )
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id AND illness.is_delete = 0 AND illness.op_status = 0',
                'left'
            )
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0
                AND  `warning`.delivery_id = `delivery`.id ', 'left')
            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0 
                AND  `warning`.delivery_id = `delivery`.id 
                AND TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d")) = warningPush.gestational_week', 'left')
            ->join('t_log_evaluation_reject reject', 'reject.consumer_id = consumerInfo.id and reject.is_delete = 0 and reject.op_status = 0 and reject.type = 1', 'left')
            ->join('t_risk_screening_result riskScreening', 'riskScreening.consumer_id = consumerInfo.id and riskScreening.is_delete = 0', 'left')
            ->join('t_consumer_tags consumer_tag', 'consumer_tag.consumer_id = consumerInfo.id ', 'left')
            ->join('t_common_tags tags', 'tags.id = consumer_tag.tag_id ', 'left')
            ->join('t_ffq_questionnaire_result res', 'res.consumer_id = consumerInfo.id and res.is_delete = 0
                AND  res.delivery_id = `delivery`.id ', 'left')
            ->where(
                "( (attention.`source_type` = 3  AND attention.`attention_source` = {$data['relOutpatientId']}))"
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                ]
            )
            ->where($where)
            ->where($copy)
            ->where($raw)
            // ->whereRaw('TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),\'%Y-%m-%d\')) <= 42')
            ->group('consumerInfo.id')
            ->order('consumerInfo.reg_time desc')
            ->field($field)
            ->paginate($data['pageSize'], FALSE, ['page' => $data['page']]);
    }

    public function countMotherListAdmin($data, $where, $copy, $raw = ' 1 = 1 ')
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->join(
                '( SELECT id, consumer_id FROM t_delivery_result WHERE is_delete = 0 GROUP BY consumer_id ORDER BY is_born ASC, delivery_time DESC, pregnancy_date DESC, id DESC ) `delivery`',
                '`delivery`.consumer_id = consumerInfo.id',
                'left'
            )
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id AND illness.is_delete = 0 AND illness.op_status = 0',
                'left'
            )
            ->join('t_consumer_warning warning', 'warning.consumer_id = consumerInfo.id and warning.is_delete = 0 and warning.op_status = 0 
                AND  `warning`.delivery_id = `delivery`.id ', 'left')
            ->join('t_log_warning_push warningPush', 'warningPush.consumer_id = consumerInfo.id AND warningPush.is_delete = 0 
                AND  `warning`.delivery_id = `delivery`.id 
                AND TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),"%Y-%m-%d")) = warningPush.gestational_week', 'left')
            ->join('t_ffq_questionnaire_result res', 'res.consumer_id = consumerInfo.id and res.is_delete = 0
                AND  res.delivery_id = `delivery`.id ', 'left')
            ->join('t_log_evaluation_reject reject', 'reject.consumer_id = consumerInfo.id and reject.is_delete = 0 and reject.op_status = 0 and reject.type = 1 ', 'left')
            ->join('t_risk_screening_result riskScreening', 'riskScreening.consumer_id = consumerInfo.id and riskScreening.is_delete = 0', 'left')
            ->join('t_consumer_tags consumer_tag', 'consumer_tag.consumer_id = consumerInfo.id ', 'left')
            ->join('t_common_tags tags', 'tags.id = consumer_tag.tag_id ', 'left')
            ->where(
                "( (attention.`source_type` = 3  AND attention.`attention_source` = {$data['relOutpatientId']}))"
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'consumerInfo.perfect_status' => 1,
                ]
            )
            ->where($where)
            ->where($copy)
            ->where($raw)
            // ->whereRaw('TIMESTAMPDIFF(WEEK,consumerInfo.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),\'%Y-%m-%d\')) <= 42')
            ->field('count(DISTINCT consumerInfo.id) total')
            ->select();
    }

    public function getVisitNumByConsumers($consumerIdArr = NULL)
    {
        if (!$consumerIdArr) return [];

        $where = [
            ['consumer_id', 'in', $consumerIdArr],
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
        ];
        $res = Db::name('t_consumer_visit')->where($where)->field('consumer_id, count(1) count')->group('consumer_id')->select();

        $result = [];
        foreach ($res as $r) {
            $result[$r['consumer_id']] = $r['count'];
        }

        return $result;
    }

    public function getVisitSignNumByConsumers($consumerIdArr = NULL)
    {
        if (!$consumerIdArr) return [];

        $where = [
            ['consumer_id', 'in', $consumerIdArr],
            ['is_delete', '=', 0],
        ];
        $res = Db::name('t_consumer_visit_record')->where($where)->field('consumer_id, count(1) count')->group('consumer_id')->select();

        $result = [];
        foreach ($res as $r) {
            $result[$r['consumer_id']] = $r['count'];
        }

        return $result;
    }

    public function getScreeningNumByConsumers($consumerIdArr = NULL)
    {
        if (!$consumerIdArr) return [];

        $where = [
            ['consumer_id', 'in', $consumerIdArr],
            ['is_delete', '=', 0],
        ];
        $res = Db::name('t_ffq_questionnaire_result')->where($where)->field('consumer_id, count(1) count')->group('consumer_id')->select();

        $result = [];
        foreach ($res as $r) {
            $result[$r['consumer_id']] = $r['count'];
        }

        return $result;
    }

    public function countMotherList($relOutpatientId)
    {

        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join(
                't_attention attention',
                'attention.`attention_user` = consumerInfo.`id` AND attention.`user_type` = 2'
            )
            ->join(
                't_wx_user_info userInfo',
                'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0'
            )
            ->where(
                [
                    'attention.is_delete' => 0,
                    // 'consumerInfo.is_evaluation'   => 1,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.source_type' => 3,
                    'attention.attention_source' => $relOutpatientId,
                ]
            )
            ->field(
                'consumerInfo.group_label as item_key,count(DISTINCT attention.attention_user, attention.user_type) as num'
            )
            ->group('consumerInfo.group_label')
            ->select();

    }

    /**
     * 方法描述  查询初诊列表
     *
     * @param $outpatientId
     * @param $page
     * @param $pageSize
     * @param $hospitalId
     * @param $where
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-10-20 12:00:0
     */
    public function selectBothManagement($row, $where, $page, $pageSize)
    {

        $now = date('Y-m-d', time());

        return Db::name('t_consumer_report_analyze')
            ->alias('reportAnalyze')
            ->join('t_wx_consumer_info consumerInfo', 'reportAnalyze.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.`user_type` = 2')
            ->join('t_consumer_report_record record', 'consumerInfo.`pregnancy_state` = record.pregnancy_state AND reportAnalyze.report_date = record.first_record and record.consumer_id = reportAnalyze.consumer_id')
            ->where(
                [
                    'attention.source_type' => 3,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.is_delete' => 0,
                    'reportAnalyze.report_date' => $now,
                    'reportAnalyze.is_delete' => 0,
                    'record.is_delete' => 0,
                    'reportAnalyze.is_have' => 0,
                ]
            )
            ->where($row)
            ->where($where)
            ->field(
                'consumerInfo.registration_number registrationNumber,
                       consumerInfo.real_name realName,
                       consumerInfo.id consumerId,
                       consumerInfo.birth_date birthDate,
                       consumerInfo.pregnancy_state pregnancyState,
                       consumerInfo.last_menstrual lastMenstrual,
                       GROUP_CONCAT(DISTINCT reportAnalyze.report_name) reportNameConcat,
                       record.create_time createTime'
            )
            ->group('consumerInfo.id')
            ->order('record.first_record asc, reportAnalyze.id asc')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function countBoth($row, $where)
    {

        $now = date('Y-m-d', time());

        return Db::name('t_consumer_report_analyze')
            ->alias('reportAnalyze')
            ->join('t_wx_consumer_info consumerInfo', 'reportAnalyze.consumer_id = consumerInfo.id')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.`user_type` = 2')
            ->join('t_consumer_report_record record', 'consumerInfo.`pregnancy_state` = record.pregnancy_state AND reportAnalyze.report_date = record.first_record and record.consumer_id = reportAnalyze.consumer_id')
            ->where(
                [
                    'attention.source_type' => 3,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.is_delete' => 0,
                    'reportAnalyze.report_date' => $now,
                    'reportAnalyze.is_delete' => 0,
                    'record.is_delete' => 0,
                    'reportAnalyze.is_have' => 0,
                ]
            )
            ->where($row)
            ->where($where)
            ->field(
                'count(distinct consumerInfo.id) num'
            )
            ->select();
    }

    /**
     * 方法描述  统计初诊列表
     *
     * @param $outpatientId
     * @param $page
     * @param $pageSize
     * @param $hospitalId
     * @return \think\Paginator
     * @author   zhd
     * @date     2019-10-20 12:00:0
     */
    public function countBothManagement($hospitalId, $outpatientId, $where, $row)
    {

        $pregnant = Constant::PREGNANCY_STATE;

        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.`user_type` = 2')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id')
            ->join("(select intervention.consumer_id from t_log_intervention intervention join t_wx_doctor_info doctorInfo on intervention.doctor_id = doctorInfo.id and doctorInfo.hospital_id = $hospitalId and doctorInfo.department_id = $outpatientId and intervention.pregnancy_state = '{$pregnant['1']}') interventions", 'consumerInfo.id = interventions.consumer_id', 'left')
            ->join(
                't_consumer_illness illness',
                'illness.consumer_id = consumerInfo.id AND illness.is_delete = 0 AND illness.op_status = 0',
                'left'
            )
            ->join(
                '(SELECT ill.consumer_id,itemill.item_value1,GROUP_CONCAT(itemill.item_value) AS illnessLabel FROM t_consumer_illness ill  
JOIN t_sys_dict_item itemill ON ill.illness_label = itemill.item_key  
WHERE ill.op_status = 0 
GROUP BY ill.consumer_id,itemill.item_value1) consumerIllness',
                'consumerInfo.id =consumerIllness.consumer_id AND consumerInfo.`group_label` =consumerIllness.item_value1',
                'left'
            )
            ->join('t_log_evaluation_reject reject', 'reject.consumer_id = consumerInfo.id and reject.is_delete = 0 and reject.op_status = 0 and reject.type = 1', 'left')
            ->where(
                [
                    'attention.source_type' => 3,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.is_delete' => 0,
                    'attention.is_delete' => 0,
                ]
            )
            ->whereRaw('((consumerInfo.is_evaluation = 1) or (consumerInfo.is_evaluation = 0 and reject.id is not null))')
            ->where($where)
            ->where($row)
            ->where("interventions.consumer_id is null")
            ->field(
                'count(DISTINCT consumerInfo.id,
	                        userInfo.head_img_url,
	                        consumerInfo.mobile,
	                        consumerInfo.birth_date,
	                        consumerInfo.real_name,
	                         consumerInfo.create_time) count'
            )
            ->find();
    }

    /**
     * 方法描述  查询某门诊下妈妈分组信息
     *
     * @param $hospitalId
     * @param $outpatientId
     * @return array|\PDOStatement|string|\think\Collection
     * @author   zhd
     * @date     2019-10-20 14:36:30
     * @name  time
     */
    public function selectGroupManagement($hospitalId, $outpatientId)
    {
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id AND attention.user_type = 2')
            ->join('t_wx_user_info userInfo', 'userInfo.id = consumerInfo.user_id AND userInfo.user_type = 1 AND userInfo.is_delete = 0')
            ->where(
                [
                    'attention.source_type' => 3,
                    'attention.is_delete' => 0,
//                    'consumerInfo.is_evaluation'   => 1,
                    'consumerInfo.register_status' => 1,
                    'consumerInfo.perfect_status' => 1,
                    'consumerInfo.is_delete' => 0,
                ]
            )
            ->where(
                'attention.`attention_source` = (SELECT id FROM t_hospital_outpatient WHERE hospital_id = ' . $hospitalId
                . ' AND outpatient_id = ' . $outpatientId . ' AND is_delete = 0 AND op_status = 0 ) '
            )
            ->field('count(distinct consumerInfo.id, consumerInfo.group_label) countNum, consumerInfo.group_label groupLabel')
            ->group('consumerInfo.group_label')
            ->select();
    }

    /**
     * 方法描述 查看是否是某个门诊的初诊管理
     *
     * @param $hospitalId
     * @param $departmentId
     * @param $consumerId
     * @name  time
     * @return float|string
     * @author   zhd
     * @date     2020-1-14 11:17:30
     */
    public function countIsBothManagement($hospitalId, $departmentId, $consumerId, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_log_intervention')
            ->alias('intervention')
            ->join('t_wx_doctor_info doctorInfo', 'intervention.doctor_id = doctorInfo.id')
            ->where(
                [
                    'doctorInfo.hospital_id' => $hospitalId,
                    'doctorInfo.department_id' => $departmentId,
                    'intervention.consumer_id' => $consumerId,
                    'intervention.delivery_id' => $birthId,
                    'intervention.pregnancy_state' => Constant::PREGNANCY_STATE[1],
                    'doctorInfo.is_delete' => 0,
                    'intervention.is_delete' => 0,
                    'intervention.op_status' => 0,
                ]
            )
            ->count();
    }

    public function getScreeningReportList($consumerId, $prefix, $where, $page, $pageSize, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::name('t_ffq_questionnaire_result')
            ->alias('result')
            ->join('t_wx_consumer_info consumerInfo', 'result.consumer_id = consumerInfo.id and result.is_delete = 0')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = result.saver and result.is_delete = 0', 'left')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0', 'left')
            ->field("consumerInfo.real_name realName, outpatient.outpatient_name outpatientName, doctorInfo.real_name doctorRealName, result.create_time recordDate,
            result.is_save isSave, result.is_send isSend, result.is_print isPrint, result.id resultId, '{$prefix}' recordName, operation_token operationToken, edition_record editionRecord")
            ->where(
                [
                    'consumerInfo.id' => $consumerId,
                    'result.delivery_id' => $birthId
                ]
            )
            ->where($where)
            ->order('result.id desc')
            ->paginate($pageSize, FALSE, ['page' => $page]);
    }

    public function countUseHealthCenter($consumerId)
    {

        return Db::table('t_attention')
            ->alias('attention')
            ->join('t_hospital_outpatient hospitalOutpatient', 'attention.`attention_source` = hospitalOutpatient.`id`')
            ->join('t_hospital hospital', 'hospital.`id` = hospitalOutpatient.`hospital_id`')
            ->where(
                [
                    'attention.is_delete' => 0,
                    'hospitalOutpatient.is_delete' => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'hospital.is_delete' => 0,
                    'hospital.op_status' => 0,
                    'hospital.is_use_center' => 1,
                    'attention.source_type' => 3,
                    'attention.user_type' => 2,
                    'attention.attention_user' => $consumerId,
                ]
            )
            ->field('hospitalOutpatient.id relOutpatientId')
            ->select();
    }

    public function countInterventionNum($consumerId, $hospitalId, $outpatientId, $pregnancyState, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_log_intervention')
            ->alias('intervention')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = intervention.doctor_id')
            ->where(
                [
                    'intervention.consumer_id' => $consumerId,
                    'doctorInfo.hospital_id' => $hospitalId,
                    'doctorInfo.department_id' => $outpatientId,
                    'intervention.is_delete' => 0,
                    'intervention.op_status' => 0,
                    'intervention.delivery_id' => $birthId,
                    'intervention.pregnancy_state' => $pregnancyState
                ]
            )
            ->count();
    }

    public function illnessList($idList)
    {
        $data = Db::table('t_consumer_illness')
            ->alias('illness')
            ->join('t_sys_dict_item item', 'illness.illness_label = item.item_key')
            ->join('t_sys_dict_new dn', 'item.dict_id = dn.id and dn.code = "illness_label" ')
            ->where(
                [
                    'illness.op_status' => 0,
                    'illness.is_delete' => 0,
                    'item.is_delete' => 0,
                    'item.op_status' => 0,
                    'dn.is_delete' => 0,
                    'dn.op_status' => 0,
                ]
            )
            ->whereIn('illness.consumer_id', $idList)
            ->group('illness.consumer_id, item.item_value1')
            ->field('illness.consumer_id, item.item_value1, GROUP_CONCAT(item.item_value) AS illnessLabel ')
            ->select();

        $result = [];
        if (!empty($data)) {
            foreach ($data as $item => $value) {
                $result[$value['consumer_id']][$value['item_value1']] = $value['illnessLabel'];
            }
        }

        return $result;
    }
}