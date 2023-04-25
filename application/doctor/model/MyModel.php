<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/27 16:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class MyModel
{

    public function selectUserInfo($doctorId)
    {
        return Db::name('config')->query(
            "
SELECT 
   doctorInfo.real_name realName,
   CASE doctorInfo.sex  
   WHEN 1 THEN '男' 
   WHEN 2 THEN '女' 
   ELSE '保密' END AS sex, 
   doctorInfo.mobile, 
   hospital.id hospitalId, 
   hospital.name hospitalName, 
   outpatient.outpatient_name department, 
   item.`item_value` positional, 
   userInfo.head_img_url headImgUrl, 
   doctorInfo.invite_consumer_qr_image inviteConsumerQrImage 
FROM 
  t_wx_doctor_info doctorInfo 
  JOIN `t_wx_user_info` userInfo ON userInfo.id = doctorInfo.user_id  
  JOIN `t_hospital` hospital ON doctorInfo.hospital_id = hospital.id 
  LEFT JOIN `t_sys_dict_item` item ON item.`item_key` = doctorInfo.positional_id 
  LEFT JOIN t_outpatient outpatient ON outpatient.id = doctorInfo.department_id 
WHERE doctorInfo.is_delete = 0 
  AND hospital.is_delete = 0 
  AND userInfo.is_delete = 0 
  AND userInfo.user_type = 0 
  AND doctorInfo.id = ? ",
            [$doctorId]
        );
    }

}