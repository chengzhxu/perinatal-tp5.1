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
}