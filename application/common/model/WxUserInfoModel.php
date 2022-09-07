<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    TWxUserInfoModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-01 19:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;

use think\Model;
use think\Db;

/**
 * Class TWxUserInfoModel
 *
 * @property string $openid
 * @property string $unionid
 *
 * @package app\consumer\model
 */
class WxUserInfoModel extends Model
{
    // 微信用户表
    protected $table = 't_wx_user_info';

    const USER_TYPE_DOCTOR = 0;
    const USER_TYPE_CONSUMER = 1;

    public function wxConsumerInfo()
    {
        return $this->hasOne(WxConsumerInfoModel::class);
    }

    public function item($filter, $field = '*')
    {
        return Db::table($this->table)->where($filter)->field($field)->find();
    }

    public function updateItem($where, $set){
        if(!$where || !$set) return FALSE;

        return Db::table($this->table)->where($where)->update($set);
    }

}