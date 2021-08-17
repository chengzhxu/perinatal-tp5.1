<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/13 11:01
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;

class DoctorOperationService
{

    public static function doctorOperation($consumerId, $doctorId, $pregnancyState, $instructType, $instructDate, $remake, $consumerState, $relOutpatientId)
    {

        $weiXin = new Weixin();
        $weiXin->insertCommon('t_doctor_operation_record',
            [
                'consumer_id' => $consumerId,
                'pregnancy_state' => $pregnancyState,
                'doctor_id' => $doctorId,
                'instruct_type' => $instructType,
                'instruct_date' => $instructDate,
                'remark' => $remake,
                'consumer_state' => $consumerState,
                'rel_outpatient_id' => $relOutpatientId,
            ]
        );
    }

}