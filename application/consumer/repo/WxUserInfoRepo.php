<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxUserInfoRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 19:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;


use app\consumer\model\WxConsumerInfoModel;
use app\consumer\model\WxUserInfoModel;

class WxUserInfoRepo
{

    /**
     *  获取微信信息
     *
     * @author   Dylan
     * @datetime 2019-08-12 19:31
     *
     * @param $consumerId
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getWxUserByConsumerId($consumerId)
    {

        $consumer = WxConsumerInfoModel::where('is_delete', '=', 0)->find($consumerId);

        return $consumer ? $consumer->wxUserInfo : null;
    }

    /**
     * 获取微信信息 (消费者版)
     *
     * @author   Dylan
     * @datetime 2019-08-12 20:16
     *
     * @param $userId
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getWxUserBy($userId)
    {
        $wxUser = WxUserInfoModel::where('id', '=', $userId)
            ->where('user_type', '=',WxUserInfoModel::USER_TYPE_CONSUMER)
            ->where('is_delete', '=', 0)
            ->find();

        return $wxUser;
    }
}