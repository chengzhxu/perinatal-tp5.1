<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerIllnessModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-17 16:55
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;

/**
 * Class ConsumerIllnessModel
 *
 * @package app\common\model
 *
 * @property int $consumer_id;
 * @property string $illness_label;
 * @property int $op_status;
 */
class ConsumerIllnessModel extends Model
{

    // 疾病标签表
    protected $table = 't_consumer_illness';
}