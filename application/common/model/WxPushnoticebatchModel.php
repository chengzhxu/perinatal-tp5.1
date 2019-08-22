<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxPushnoticebatchModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-20 22:41
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;

/**
 * Class WxPushnoticebatchModel
 *
 * @package app\common\model
 *
 * @property int $target_id
 * @property int $user_type
 * @property int $temp_id
 * @property string $push_time
 * @property string $last_weight_date
 * @property int $op_status
 */
class WxPushnoticebatchModel extends Model
{

    // 推送信息表
    protected  $table = 't_wx_pushnoticebatch';
}