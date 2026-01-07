<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HospitalOutpatientModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-10-08 16:40
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;
use think\Db;

class HospitalOutpatientModel extends Model
{
    // 医院门诊关联表
    protected $table = 't_hospital_outpatient';


    public function wxDoctorInfos()
    {
        return $this->hasMany(WxDoctorInfoModel::class,'hospital_id');
    }

    public function outpatients()
    {
        return $this->hasMany(OutpatientModel::class,'outpatient_id');
    }

    public function item($filter, $field = '*')
    {
        return Db::table($this->table)->where($filter)->field($field)->find();
    }


    //获取门诊所属医院
    public function findOutpatient($relOutpatientId = 0, $field = ['*'])
    {
        if ( !$relOutpatientId) return [];

        $where = [
            'hospitalOutpatient.id'        => $relOutpatientId,
            'hospitalOutpatient.is_delete' => 0,
            'outpatient.is_delete'         => 0,
            'hospital.is_delete'           => 0
        ];

        return Db::name('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id')
            ->where($where)
            ->field($field)
            ->find();
    }

}