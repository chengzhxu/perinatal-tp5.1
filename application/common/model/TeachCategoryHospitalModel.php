<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachCategoryHospitalModel extends Model
{
    protected $table = 't_pregnant_teach_category_hospital';

    public function getHospitalBaseCate($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $where = [
            'ch.hospital_id' => $hospitalId,
            'ch.is_delete'   => 0,
            'c.parent_id'    => 0,
            'c.is_delete'    => 0
        ];
        $field = "c.id categoryId, c.title, c.short_desc shortDesc, c.introduce";

        return Db::name($this->table)->alias('ch')
            ->join('t_pregnant_teach_category c', 'c.id = ch.category_id')
            ->where($where)
            ->field($field)
            ->order('ch.sort desc, c.sort desc')
            ->select();
    }

    public function getHospitalChildCate($hospitalId, $categoryIdArr, $field = '')
    {
        if ( !$hospitalId || !$categoryIdArr) return [];

        $where = [
            ['ch.hospital_id', '=', $hospitalId],
            ['ch.is_delete', '=', 0],
            ['c.is_delete', '=', 0],
        ];
        if (is_array($categoryIdArr)) {
            $where[] = ['c.parent_id', 'in', $categoryIdArr];
        } else if (is_numeric($categoryIdArr)) {
            $where[] = ['c.parent_id', '=', $categoryIdArr];
        }
        if ( !$field) $field = "c.id categoryId, c.title, c.short_desc shortDesc, c.introduce, c.parent_id parentId";

        return Db::name($this->table)->alias('ch')
            ->join('t_pregnant_teach_category c', 'c.id = ch.category_id')
            ->join('t_pregnant_teach_category_doctor d', 'd.id = c.doctor_id', 'left')
            ->where($where)
            ->field($field)
            ->order('ch.sort desc, c.sort desc')
            ->select();
    }
}