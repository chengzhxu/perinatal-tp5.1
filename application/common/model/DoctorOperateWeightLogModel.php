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

namespace app\common\model;

use think\Model;

/**
 * Class DoctorOperateWeightLogModel
 *
 * @property int $id
 * @property int $consumer_id
 * @property int $doctor_id
 * @property int $record_id
 * @property float $weight
 * @property float $old_weight
 * @property string $create_time
 *
 * @package app\consumer\model
 */
class DoctorOperateWeightLogModel extends Model
{

    // 孕妇体重记录表
    protected $table = 't_log_weight_doctor_operate';
}