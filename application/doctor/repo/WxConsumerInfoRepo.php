<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxConsumerInfoRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:44
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\repo;


use app\common\model\WxConsumerInfoModel;

class WxConsumerInfoRepo
{

    /**
     *  获取孕妇信息
     *
     * @author   Dylan
     * @datetime 2019-08-12 19:31
     *
     * @param int $consumerId
     * @return array|string|WxConsumerInfoModel
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getConsumerBy($consumerId)
    {
        $consumer = WxConsumerInfoModel::where('id', '=', $consumerId)
            ->field("age, registration_number, birth_date, gestational_week, profession, last_menstrual, due_date, educational_level,
            now_weight, height, pregnancy_weight, bmi, born_weight")
            ->where('is_delete', '=', 0)
            ->find();

        return $consumer;
    }

    /**
     * 更新孕妇基础信息
     *
     * @author   Dylan
     * @datetime 2019-08-14 15:42
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $baseInfo
     * @return bool
     */
    public static function updateBaseInfo(WxConsumerInfoModel $consumer, $baseInfo)
    {
        return $consumer->allowField(true)->save($baseInfo);
    }
}