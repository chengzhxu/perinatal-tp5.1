<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerWeightModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-10 15:12
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\model;


use think\db\Query;
use think\Model;

/**
 * Class ConsumerWeightModel
 *
 * @property int $id
 * @property int $consumer_id
 * @property string $weight
 * @property string $record_date
 * @property string $record_remark
 * @property int $is_delete
 *
 *
 * @method static Model whereIsDelete($operator, $value = null)
 *
 * @package app\consumer\model
 */
class ConsumerWeightModel extends Model
{

    // 孕妇体重记录表
    protected $table = 't_consumer_weight';
}