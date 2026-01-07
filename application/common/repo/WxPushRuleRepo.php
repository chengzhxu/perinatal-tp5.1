<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxPushRuleRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-23 14:42
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\repo;


use app\common\model\WxPushRuleModel;

class WxPushRuleRepo
{

    /**
     * 获得孕妇端测评的推送话术
     *
     * @author   Dylan
     * @datetime 2019-08-23 14:47
     *
     * @return mixed|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getEvaluationResultTitle($pushType)
    {

        $model =  WxPushRuleModel::where('wechat_code', 2)
            ->where('push_type', $pushType)
            ->where('wechat_event', 0)
            ->where('is_close', 0)
            ->where('is_delete', 0)
            ->find();

        return !is_null($model) ? $model->push_content : '';
    }
}