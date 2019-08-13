<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerPregnancyWeightRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-13 14:50
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\consumer\model\ConsumerPregnancyWeightModel;

class ConsumerPregnancyWeightRepo
{

    /**
     * 获得孕妇曲线数据
     *
     * @author   Dylan
     * @datetime 2019-08-13 15:07
     *
     * @param $consumerId
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getCurve($consumerId)
    {
        return ConsumerPregnancyWeightModel::where('consumer_id', '=', $consumerId)
            ->field(['gestation_age' => 'week', 'weight_change', 'weight_low_limit', 'weight_upper_limit'])
            ->where('is_delete', '=', 0)
            ->order('gestation_age', 'ASC')
            ->select()
            ->toArray();
    }
}