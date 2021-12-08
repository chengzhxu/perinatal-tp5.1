<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AttentionModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-13 17:51
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;
use think\Db;

class AttentionModel extends Model
{
    // 来源流水表
    protected $table = 't_attention';


    const SOURCE_TYPE_SEARCH     = 0; // 关注来源类型-自搜索
    const SOURCE_TYPE_HOSPITAL   = 1; // 关注来源类型-医院
    const SOURCE_TYPE_DOCTOR     = 2; // 关注来源类型-医生
    const SOURCE_TYPE_OUTPATIENT = 3; // 关注来源类型-门诊


    const USER_TYPE_DOCTOR   = 1; // 关注者类型-医生
    const USER_TYPE_CONSUMER = 2; // 关注者类型-消费者


    public function item($filter, $field = '*')
    {
        return Db::table($this->table)->where($filter)->field($field)->find();
    }


}