<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/3 14:32
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class JobModel
{

    /**
     * 方法描述 查询体重预警人群所在的门诊和出现的次数
     *
     * @author   zhd
     * @date     2020-06-03 15:31:30
     * @name     time
     * @return array|null|\PDOStatement|string|\think\Model
     */
    public function selectWeightWarningList()
    {

        return Db::query('
SELECT source.attention_source, COUNT(*) as countNum FROM ( 
SELECT DISTINCT 
  attention.`attention_source`,
  warning.`consumer_id` 
FROM 
  t_consumer_warning warning  
  JOIN t_attention attention ON attention.attention_user = warning.consumer_id AND attention.user_type = 2 AND attention.source_type = 3 
  JOIN t_hospital_outpatient hospitalOutpatient ON hospitalOutpatient.id = attention.attention_source AND hospitalOutpatient.is_delete = 0 AND hospitalOutpatient.op_status = 0
  
WHERE warning.`weight_warning` = 1 
) source
GROUP BY source.attention_source ');
    }


    /**
     * 方法描述 查询门诊里的医生
     *
     * @author   zhd
     * @date     2020-06-03 15:31:30
     * @param
     * @name time
     */
    public function selectOutpatientDoctor($outpatientList)
    {

        return Db::name('t_hospital_outpatient')
            ->alias('hospitalOutpatient')
            ->join('t_wx_doctor_info doctorInfo', 'hospitalOutpatient.hospital_id = doctorInfo.hospital_id AND hospitalOutpatient.outpatient_id = doctorInfo.department_id AND doctorInfo.`verify_status` = 3')
            ->join('t_wx_user_info userInfo', 'userInfo.id = doctorInfo.user_id AND userInfo.user_type = 0 AND userInfo.is_delete = 0')
            ->where([['hospitalOutpatient.id', 'in', $outpatientList]])
            ->field('userInfo.openid, hospitalOutpatient.id')
            ->select();
    }
}