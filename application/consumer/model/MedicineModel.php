<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/12 10:57
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;


use think\Db;

class MedicineModel
{

    public function getEndDate($consumerId, $startDate)
    {

        return Db::name('t_medicine_plan')
            ->where(
                [
                    ['consumer_id', '=', $consumerId],
                    ['is_end', '=', 1],
                    ['is_delete', '=', 0],
                    ['start_date', '<=', $startDate],
                    ['end_date', '>=', $startDate],
                ]
            )
            ->field('max(end_date) as endDate')
            ->find();

    }

    public function queryMedicineRecord($consumerId, $date)
    {
        return Db::name('t_medicine_user_record')
            ->alias('medicineUserRecord')
            ->join('t_medicine_record medicineRecord', 'medicineRecord.id = medicineUserRecord.record_id')
            ->field('DATE_FORMAT(medicineRecord.use_time, "%h:%i") useTime, 
            medicineRecord.medicine_name medicineName, 
            case when right(medicineRecord.medicine_value, 1) != 0 then medicineRecord.medicine_value else round(medicineRecord.medicine_value) end as medicineValue, 
            medicineRecord.medicine_unit medicineUnit,
            medicineUserRecord.is_use isUse,
            medicineUserRecord.record_date recordDate
            ')
            ->where(
                [
                    'medicineUserRecord.consumer_id' => $consumerId,
                    'medicineUserRecord.is_delete' => 0,
                    'medicineUserRecord.record_date' => $date,
                    'medicineRecord.is_delete' => 0,
                ]
            )
            ->select();
    }

    public function getMedicinePlanList($consumerId)
    {
        return Db::name('t_medicine_plan')
            ->alias('plan')
            ->join('t_medicine_record record', 'plan.id = record.plan_id')
            ->where(
                [
                    'plan.consumer_id' => $consumerId,
                    'plan.is_delete' => 0,
                    'record.is_delete' => 0,
                ]
            )
            ->group('plan.id')
            ->order('plan.id desc')
            ->field('
            GROUP_CONCAT(record.medicine_name SEPARATOR \'、\') medicineName, 
          GROUP_CONCAT(DATE_FORMAT(record.use_time, "%h:%i") SEPARATOR \'、\') useTime,
          plan.start_date startDate,
          plan.end_date endDate,
          plan.is_end isEnd,
          plan.id
            ')
            ->select();
    }

    public function selectMedicineList($consumerId, $map, $page, $pageSize)
    {

        return Db::name('t_medicine_list')
            ->alias('medicineList')
            ->join('t_log_choose_medicine chooseMedicine', 'medicineList.id = chooseMedicine.medicine_id and chooseMedicine.is_delete = 0 and chooseMedicine.consumer_id = ' . $consumerId, 'left')
            ->where(
                [
                    'medicineList.is_delete' => 0,
                ]
            )
            ->where($map)
            ->whereRaw("medicineList.consumer_id = {$consumerId} OR medicineList.consumer_id IS NULL")
            ->field('DISTINCT medicineList.id medicineId, medicineList.consumer_id consumerId, medicineList.medicine_name medicineName, if(medicineList.consumer_id is null, 0, 1) as isCustom')
            ->order('medicineList.consumer_id DESC, chooseMedicine.choose_count DESC, medicineList.id ASC ')
            ->paginate($pageSize, false, ['page' => $page]);
    }


}