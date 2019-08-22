<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    LogGroupRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-17 17:26
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;


use app\common\model\LogGroupModel;
use app\common\model\WxConsumerInfoModel;
use think\db\Query;

class LogGroupRepo
{

    /**
     * 添加日志
     *
     * @author   Dylan
     * @datetime 2019-08-17 17:32
     *
     * @param $consumerId
     * @param $groupLabel
     * @param $originGroupLabel
     * @param  int  $createBy
     * @param $isGroupChange
     * @return bool
     */
    public static function addLogGroup($consumerId, $groupLabel, $originGroupLabel, $createBy = 0, $isGroupChange = 0)
    {
        $model = new LogGroupModel();
        $model->consumer_id = $consumerId;
        $model->group_label = $groupLabel;
        $model->original_group_label = $originGroupLabel;
        $createBy && $model->create_by = $createBy;
        $model->is_group_change = $isGroupChange ? 1 : 0;

        return $model->save();
    }

    /**
     * 获取日志
     *
     * @author   Dylan
     * @datetime 2019-08-17 17:32
     *
     * @param $consumerId
     * @param  array  $where
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getLogGroup($consumerId, $where = [])
    {
        return LogGroupModel::where('consumer_id', $consumerId)
            ->where($where)
            ->where('is_delete', 0)
            ->order(['id' => 'DESC'])
            ->find();
    }

}