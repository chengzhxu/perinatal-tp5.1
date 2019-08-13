<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AttentionRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-13 17:51
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\consumer\model\AttentionModel;
use app\consumer\model\HospitalModel;
use app\consumer\model\WxDoctorInfoModel;
use app\consumer\model\WxUserInfoModel;

class AttentionRepo
{

    /**
     * 获得医生医院信息
     *
     * @author   Dylan
     * @datetime 2019-08-13 19:19
     *
     * @param $consumerId
     * @return null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getRegisterDoctorInfo($consumerId)
    {

        $attention = AttentionModel::where('attention_user', $consumerId)
            ->field(['source_type', 'attention_source'])
            ->where('is_delete', '=', 0)
            ->where('user_type', '=', AttentionModel::USER_TYPE_CONSUMER)
            ->order('attention_time', 'DESC')
            ->find();

        if (empty($attention)) return null;

        $data = [
            'avatar' => '',
            'hospital' => '',
            'doctor' => ''
        ];

         if ($attention['source_type'] == AttentionModel::SOURCE_TYPE_HOSPITAL) {
             $hospitalId = $attention['attention_source'];
             $hospital = HospitalModel::where('id', '=', $hospitalId)
                 ->where('is_delete', '=', 0)
                 ->value('name');

             $data['hospital'] = $hospital ?: '';

         } else if ($attention['source_type'] == AttentionModel::SOURCE_TYPE_DOCTOR) {
             $doctorId = $attention['attention_source'];
             /* @var WxDoctorInfoModel $doctor */
             $doctor = WxDoctorInfoModel::where('id', '=', $doctorId)
                 ->with('hospital')
                 ->where('is_delete', '=', 0)
                 ->find();

             if (!empty($doctor)) {
                 $userId = $doctor->user_id;
                 $avatar = WxUserInfoModel::where('id', '=', $userId)->value('head_img_url');
                 $data['avatar'] = $avatar ?: '';
                 $data['doctor'] = $doctor->real_name;
                 $data['department'] = $doctor->department;
                 $data['hospital'] = !is_null($doctor->hospital) ? $doctor->hospital->name : '';
             }
         }

        return $data;
    }
}