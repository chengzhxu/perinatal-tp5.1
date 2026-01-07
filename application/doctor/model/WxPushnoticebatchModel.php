<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxPushnoticebatchModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/3 17:51
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;


use think\Model;

/**
 * Class WxPushnoticebatchModel
 *
 * @package app\doctor\model
 *
 * @property int $id
 * @property int $target_id
 * @property int $user_type
 * @property int $visit_id
 * @property date $push_time
 * @property int $temp_id
 * @property string $operate_remark
 */
class WxPushnoticebatchModel extends Model
{

    // 消费者测评表
    protected $table = 't_wx_pushnoticebatch';


}