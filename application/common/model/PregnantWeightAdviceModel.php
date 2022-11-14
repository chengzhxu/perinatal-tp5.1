<?php

namespace app\common\model;

use think\Db;

class PregnantWeightAdviceModel
{
    protected $table = 't_pregnant_weight_advice';

    protected $beforeTable = 't_pregnancy_weight_advice';

    /**
     * 孕期建议
     */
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

    /**
     * 孕前建议
     */
    public function fetchBeforeRow($bmi, $field = '*')
    {
        if ( !$bmi) $bmi = 20;
        if ($bmi > 999) $bmi = 999;

        $where = [
            ['min_bmi', '<=', $bmi],
            ['max_bmi', '>', $bmi]
        ];

        return Db::table($this->beforeTable)->where($where)->field($field)->find();
    }

}