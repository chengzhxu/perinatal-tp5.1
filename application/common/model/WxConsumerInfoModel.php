<?php

namespace app\common\model;

use think\Db;
use think\Model;

/**
 * Class TWxConsumerInfoModel
 *
 * @package app\consumer\model
 *
 * @property int $id
 * @property string $mobile
 * @property string $real_name
 * @property int $sex
 * @property string $registration_number
 * @property string $profession
 * @property string $reg_time
 * @property int $register_status
 *
 * @property string $birth_date
 * @property string $educational_level
 * @property string $household_income
 *
 * @property int $gestational_week
 * @property int $last_menstrual
 * @property int $due_date
 * @property int $height
 * @property int $pregnancy_weight
 * @property int $now_weight
 * @property int $born_weight
 * @property string $group_label
 * @property int $is_evaluation
 * @property int $fetus_number
 * @property int $is_audit
 * @property int births
 *
 */
class WxConsumerInfoModel extends Model
{

    // 孕妇表
    protected $table = 't_wx_consumer_info';

    // 不能替换顺序！！！
    const GROUP_LABELS = [
        'low_risk_group'      => 'GDM低危组',
        'other_disease_group' => '其他疾病组',
        'high_risk_group'     => 'GDM高危组',
        'disease_group'       => '疾病组',
    ];

    const LOW_RISK_GROUP = 'low_risk_group';
    const OTHER_DISEASE_GROUP = 'other_disease_group';
    const HIGH_RISK_GROUP = 'high_risk_group';
    const DISEASE_GROUP = 'disease_group';

    const SEX_MALE = 1;
    const SEX_FEMALE = 2;


    public function wxUserInfo()
    {
        return $this->belongsTo(WxUserInfoModel::class, 'user_id');
    }

    /**
     * 方法描述
     *
     * @param $consumerId : 妈妈id
     * @return array : 返回数组
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/15 18:47
     *
     */
    public function getOpenId($consumerId)
    {
        $res = Db::name($this->table)
            ->alias("t")
            ->field("t1.openid openId, t1.nickname nickname")
            ->join("t_wx_user_info t1", "t.user_id = t1.id", "inner")
            ->where([
                "t.id" => $consumerId
            ])
            ->find();

        return $res;
    }

    public function item($filter, $field = '*')
    {
        return Db::table($this->table)->where($filter)->field($field)->find();
    }

}
