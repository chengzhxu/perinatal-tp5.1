<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxDoctorInfoModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 16:19
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\model;


use think\Model;


/**
 * Class WxDoctorInfoModel
 *
 * @property int $hospital_id
 * @property string $real_name
 * @property string $department
 * @property string $user_id
 *
 * @method Model whereIsDelete($operator, $value = null)
 *
 * @package app\consumer\model
 */
class WxDoctorInfoModel extends Model
{
    // 医生表
    protected $table = 't_wx_doctor_info';

    public function hospital()
    {
        return $this->belongsTo(HospitalModel::class, 'hospital_id');
    }
}