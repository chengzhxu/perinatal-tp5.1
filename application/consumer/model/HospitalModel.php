<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HospitalModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 16:20
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\model;


use think\Model;

class HospitalModel extends Model
{
    // 医院表
    protected $table = 't_hospital';


    public function wxDoctorInfos()
    {
        return $this->hasMany(WxDoctorInfoModel::class,'hospital_id');
    }
}