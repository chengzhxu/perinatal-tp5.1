<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/26 11:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use app\admin\model\DocInfoModel;
use app\consumer\model\BloodSugarModel;
use think\Db;

class OutpatientModel
{


    public function attendingGroup($hospitalOutpatientId)
    {
        return Db::table('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id and attention.user_type = 2')
            ->where(
                [
                    'attention.attention_source' => $hospitalOutpatientId,
                    'attention.source_type' => 3,
                    'attention.is_delete' => 0,
                ]
            )
            ->whereNotNull('consumerInfo.attending_group')
            ->field('distinct consumerInfo.attending_group attendingGroup')
            ->select();
    }

    public function doctorList($hospital, $outpatient)
    {

        $bloodSugarModel = new BloodSugarModel();
        return $bloodSugarModel->selectCommon('t_wx_doctor_info',
            [
                'hospital_id' => $hospital,
                'department_id' => $outpatient,
                'verify_status' => DocInfoModel::DOCTOR_STATUS_SUC
            ], 'id doctorId, real_name realName');
    }
}