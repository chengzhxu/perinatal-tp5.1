<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerPregnancyWeightModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 20:19
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Db;
use think\Model;

/**
 * Class ConsumerPregnancyWeightModel
 *
 * @package app\consumer\model
 */
class PregnantWeightReferenceModel extends Model
{

    // 孕期体重表
    protected $table = 't_pregnant_weight_reference';


    public function fetchRowByWeeksBMI(int $weeks, $bmi = 0)
    {
        if ( !$weeks) return [];
        if ($weeks > 41) $weeks = 41;
        if ($weeks == 0) $weeks = 1;
        if ($bmi > 999) $bmi = 999;

        $where = [
            ['weeks', '=', $weeks],
            ['min_bmi', '<=', $bmi],
            ['max_bmi', '>', $bmi]
        ];

        return Db::table($this->table)->where($where)->find();
    }

}