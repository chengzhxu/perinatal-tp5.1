<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    LogGroupModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-17 17:25
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;

/**
 * Class LogGroupModel
 *
 * @package app\common\model
 *
 * @property int $consumer_id
 * @property int $create_by
 * @property string $group_label
 * @property string $original_group_label
 * @property int $is_group_change
 */
class LogGroupModel extends Model
{

    // 转组记录表
    protected $table = 't_log_group';
}