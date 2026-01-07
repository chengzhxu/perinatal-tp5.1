<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachCategoryModel extends Model
{
    protected $table = 't_pregnant_teach_category';

    public function fetchCategoryList(array $where = [], $field = '*')
    {
        $where['is_delete'] = 0;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('sort desc, id')
            ->select();
    }

    /**
     * 获取医院的菜单
     */
    public function fetchCategoryByHospital($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $sql = "select cate.id, cate.title, cate.parent_id parentId from {$this->table} cate 
                inner join t_pregnant_teach_category_hospital ch on ch.category_id = cate.id 
                where cate.is_delete = 0 and ch.is_delete = 0 and ch.hospital_id = {$hospitalId} 
                order by ch.sort desc, cate.sort desc ";

        return $this->query($sql);
    }


    public function getDefaultChildCate($categoryIdArr, $field = '')
    {
        if (!$categoryIdArr) return [];

        $where = [
            ['c.is_delete', '=', 0],
        ];
        if (is_array($categoryIdArr)) {
            $where[] = ['c.parent_id', 'in', $categoryIdArr];
        } else if (is_numeric($categoryIdArr)) {
            $where[] = ['c.parent_id', '=', $categoryIdArr];
        }
        if ( !$field) $field = "c.id categoryId, c.title, c.short_desc shortDesc, c.introduce, c.parent_id parentId";

        return Db::name($this->table)->alias('c')
            ->where($where)
            ->field($field)
            ->order('c.sort desc')
            ->select();
    }

    public function findCateInfo($cateId){
        if(!$cateId) return [];

        $where = [
            'c.id' => $cateId,
            'c.is_delete' => 0
        ];
        $field = "c.title, c.short_desc shortDesc, c.introduce, d.head_img doctorHeadImg, d.name doctorName, 
                d.title doctorTitle, d.department doctorDepartment, d.hospital_name doctorHospitalName, d.tags doctorTags";

        return Db::name($this->table)->alias('c')
            ->join('t_pregnant_teach_category_doctor d', 'd.id = c.doctor_id', 'left')
            ->where($where)
            ->field($field)
            ->order('c.sort desc')
            ->find();
    }
}