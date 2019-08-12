<?php

namespace app\consumer\model;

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
 *
 * @property int $gestational_week
 * @property int $last_menstrual
 * @property int $height
 * @property int $pregnancy_weight
 * @property int $now_weight
 * @property string $group_label
 * @property int $fetus_number
 *
 * @method static Model whereIsDelete($operator, $value = null)
 */
class WxConsumerInfoModel extends Model
{
    // 孕妇表
    protected $table = 't_wx_consumer_info';

    // 模型初始化
    protected static function init()
    {
        //TODO:初始化内容
    }
}
