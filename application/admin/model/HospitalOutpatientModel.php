<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HospitalOutpatientModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/9/27 15:04
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;

use think\Model;

/**
 * Class HospitalOutpatientModel
 *
 *
 * @property  int   $id                   自增ID
 * @property  int   $hospital_id          医院id
 * @property  int   $outpatient_id        门诊id
 * @property  int   $qr_code              门诊二维码
 * @property int    $create_user_id       创建人
 * @property string $create_time          创建时间
 * @property int    $update_user_id       修改人
 * @property string $update_time          修改时间
 * @property int    $is_delete            是否删除：0否 1是删除
 * @property int    $op_status            业务操作状态（0:默认 1:删除）
 * @property string $op_update_time       业务更新时间
 * @datetime    2019/9/27 15:04
 * @author      rule
 * @description :
 * @package     app\admin\model
 */
class HospitalOutpatientModel extends Model
{
    protected $table = 't_hospital_outpatient';
}
