<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxConsumerInfoRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 19:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\consumer\model\WxConsumerInfoModel;

class WxConsumerInfoRepo
{

    /**
     *  获取孕妇信息
     *
     * @author   Dylan
     * @datetime 2019-08-12 19:31
     *
     * @param int $consumerId
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getConsumerBy($consumerId)
    {
        $consumer = WxConsumerInfoModel::where('id', '=', $consumerId)
            ->where('is_delete', '=', 0)
            ->find();

        return $consumer;
    }
}