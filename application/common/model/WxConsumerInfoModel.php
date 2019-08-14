<?php

namespace app\common\model;

use think\Model;


/**
 * Class TWxConsumerInfoModel
 *
 * @package app\app\model\consumer\model
 *
 * @property int $id
 * @property string $mobile
 * @property string $real_name
 * @property string $registration_number
 * @property string $reg_time
 * @property int $register_status
 *
 * @property string $birth_date
 * @property string $educational_level
 *
 * @property int $gestational_week
 * @property int $last_menstrual
 * @property int $height
 * @property int $pregnancy_weight
 * @property int $now_weight
 * @property int $born_weight
 * @property string $group_label
 * @property int $is_evaluation
 * @property int $fetus_number
 *
 * @method static Model whereIsDelete($operator, $value = null)
 */
class WxConsumerInfoModel extends Model
{

    // 孕妇表
    protected $table = 't_wx_consumer_info';

    const GROUP_LABELS = [
        'disease_group'    => '疾病组',
        'high_risk_group'  => '高危组',
        'other_risk_group' => '其他疾病组',
        'low_risk_group'   => '低危组',
    ];


    public function wxUserInfo()
    {
        return $this->belongsTo(WxUserInfoModel::class, 'user_id');
    }

}
