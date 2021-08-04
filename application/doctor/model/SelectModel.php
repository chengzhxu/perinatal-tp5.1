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

class SelectModel
{

    public function selectDepartment($data)
    {
        return Db::name('t_hospital')
            ->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospital.id = hospitalOutpatient.hospital_id')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id')
            ->where(
                [
                    'hospital.id'                  => $data['hospitalId'],
                    'hospital.is_delete'           => 0,
                    'hospitalOutpatient.is_delete' => 0,
                    'outpatient.is_delete'         => 0,
                    'outpatient.op_status'         => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'hospital.op_status'           => 0,
                ]
            )
            ->field('outpatient.`id` outpatientId, outpatient.`outpatient_name` outpatientName')
            ->paginate($data['pageSize'], false, ['page' => $data['page']]);
    }

    public function selectProvince()
    {

        return Db::table('t_hospital')
            ->where(
                [
                    'op_status' => 0,
                    'is_delete' => 0
                ]
            )
            ->group('province')
            ->field('province')
            ->select();
    }

    public function selectCity($province)
    {

        return Db::table('t_hospital')
            ->where(
                [
                    'op_status' => 0,
                    'is_delete' => 0,
                    'province' => $province
                ]
            )
            ->group('city')
            ->field('city')
            ->select();
    }

    public function getCity($city)
    {
        return Db::table('t_hospital')
            ->where(
                [
                    ['city', 'like', '%' . $city . '%'],
                    ['is_delete', '=', 0],
                    ['op_status', '=', 0],
                ]
            )
            ->group('city')
            ->field('city')
            ->select();
    }
}