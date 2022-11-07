<?php

namespace app\common\model;

use think\Db;

class PregnantWeightAdviceModel
{
    protected $table = 't_pregnant_weight_advice';

    public function fetchRow($week, $type, $field = '*')
    {
        if ( !$week || !$type) return [];

        if ($week > 41) $week = 41;
        if ($type < 1 || $type > 3) $type = 1;

        $where = [
            'weeks' => $week,
            'type'  => $type
        ];

        return Db::name($this->table)->where($where)->field($field)->find();
    }
}