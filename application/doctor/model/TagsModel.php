<?php

namespace app\doctor\model;

use think\Db;
use think\Model;

class TagsModel extends Model
{
    protected $table = 't_common_tags';
    protected $categoryTable = 't_common_tags_category';

    public function getTagList(array $where = [], $field = '*')
    {
        if (!isset($where['is_effective'])) $where['is_effective'] = 1;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('create_time desc')
            ->select();
    }

    public function getTagCategoryList()
    {
        return Db::name($this->categoryTable)
            ->alias('c')
            ->join('t_common_tags t', 't.category_id=c.id and t.is_effective = 1')
            ->field('c.id categoryId, c.name categoryName, t.id tagId, t.name tagName, t.is_private tagIsPrivate')
            ->where(['c.is_delete' => 0])
            ->order('c.sort, t.sort')
            ->select();
    }

    public function fetchRow(array $where)
    {
        if (!$where) return [];

        return Db::name($this->table)
            ->where($where)->find();
    }

    public function del(array $where)
    {
        if (!$where) return FALSE;

        return Db::name($this->table)->where($where)->delete();
    }
}