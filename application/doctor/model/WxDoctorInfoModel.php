<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxDoctorInfoModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/5 19:23
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;



use think\Model;

/**
 * Class WxDoctorInfoModel
 *
 * @datetime    2019/8/5 19:23
 * @description : 医生端模型
 * @package     app\doctor\model
 * @property  string $real_name
 * @property string $department
 * @property string $vocation
 * @property string $mobile
 * @property int $verify_status
 * @property string $invite_consumer_qr_image
 * @property int $use_status
 * @property int $user_id
 * @property date $birth_date
 * @property int $positional_id
 * @property int $hospital_id
 */
class WxDoctorInfoModel extends Model
{

    protected $table = "t_wx_doctor_info";
}