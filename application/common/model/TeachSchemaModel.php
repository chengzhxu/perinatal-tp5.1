<?php

namespace app\common\model;

use app\common\logic\redis\RedisManager;
use app\utils\Constant;
use think\Db;
use think\Model;

class TeachSchemaModel extends Model
{
    protected $table = 't_pregnant_teach_schema';

    public function fetchSchemaList(array $where = [], $field = '*')
    {
        $where['is_delete'] = 0;
        $where['status']    = 1;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('sort desc, id desc')
            ->select();
    }


    /**
     * 获取医院菜单下的 schema
     */
    public function fetchSchemaByHospitalCategory($hospitalId = 0, $categoryId = 0)
    {
//        if ( !$hospitalId) return [];

        $field = "id schemaId, title, cover, `desc`, label, period_type periodType, period_val periodVal, frequency, `group`, 
                       `count`, gap_time gapTime";
        $sql   = "select " . $field . " from {$this->table} where is_delete = 0 and status = 1 
                    and (hospital_id = 0 or hospital_id = $hospitalId)";

        if ($hospitalId) {
            $redis       = RedisManager::getRedisConn();
            $redisKey    = sprintf(Constant::PREGNANT_TEACH_CATEGORY_HOSPITAL_CHILDREN, $hospitalId, $categoryId);
            $childrenIds = $redis->get($redisKey);
            if ($childrenIds) {
                $childrenIds .= ",{$categoryId}";
                $sql         .= " and category_id in (" . $childrenIds . ")";
            } else {
                $sql .= " and category_id = {$categoryId}";
            }
        } else {
            $sql .= " and category_id = {$categoryId}";
        }

        $sql .= " order by sort desc, id desc";

        return $this->query($sql);
    }

    public function findSchema($schemaID = 0, $field = '*')
    {
        if ( !$schemaID) return [];

        $where = [
            'id'        => $schemaID,
            'status'    => 1,
            'is_delete' => 0
        ];

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->find();
    }
}