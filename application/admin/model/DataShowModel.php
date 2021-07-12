<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/14 13:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\admin\model;


use think\Db;

class DataShowModel
{

    public function getDataShow($map, $page, $pageSize, $order = '')
    {
        return Db::name('v_weichan_yingyang')
            ->where($map)
            ->order($order)
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function getDatePoor($where)
    {
        return Db::name('t_log_data_record')
            ->where($where)
            ->select();
    }

    public function getHospitalInfo()
    {
        return Db::table('t_hospital_outpatient')
            ->alias('hospitalOutpatient')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id')
            ->where(
                [
                    'hospitalOutpatient.is_delete' => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'hospital.op_status' => 0,
                    'hospital.is_delete' => 0,
                    'outpatient.op_status' => 0,
                    'outpatient.is_delete' => 0,
                ]
            )
            ->field('hospitalOutpatient.id hospitalOutpatientId, case hospital.hospital_type when 0 then "未知" when 1 then "总基地" when 2 then "省级基地" when 3 then "首批项目单位" end as hospitalType, hospital.name hospitalName, hospital.province province')
            ->select();
    }
}