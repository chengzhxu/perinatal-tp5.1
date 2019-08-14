<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerPregnancyWeightModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/1 17:11
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;


use think\Db;
use think\Model;

class ConsumerPregnancyWeightModel extends Model
{
    //绑定表
    protected $table = 't_consumer_pregnancy_weight';
    //绑定主键
    protected $pk = 'id';
    //设置自动写入时间戳的字段类型
    protected $autoWriteTimestamp = 'datetime';
    //设置类型自动转换
    protected $type = [
        'input_time'  => 'datetime',
        'delete_time' => 'datetime',
    ];

    // 模型初始化
    protected static function init()
    {
        //TODO:初始化内容
    }

}