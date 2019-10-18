<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 15:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;

/**
 * Class ConsumerVisitModel
 *
 * @package app\consumer\model
 *
 * @property string $appointment_date
 * @property string $remark
 *
 */
class ConsumerVisitModel extends Model
{
    // 随访记录表
    protected $table = 't_consumer_visit';


    public function doctor()
    {
        return $this->belongsTo(WxDoctorInfoModel::class, 'create_by');
    }
}