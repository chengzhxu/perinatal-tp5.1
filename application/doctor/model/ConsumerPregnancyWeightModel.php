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

    /**
     * 方法描述 : 体重曲线信息查询
     *
     * @param $consumerId : 妈妈id
     * @return array|false|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/1 17:23
     *
     */
    public function weightCurve($consumerId)
    {
        $res = Db::name("t_consumer_pregnancy_weight")
            ->field(
                "
            ROUND(weight_low_limit,2) lowLimit,
            ROUND(weight_upper_limit,2) weight_upper_limit,
            ROUND(ifnull(weight_change,0),2) weightChange,
            pregnancy_weight pregnancyWeight,
            gestation_age gestationAge"
            )
            ->whereRaw("is_delete = 0")
            ->where("consumer_id", $consumerId)
            ->order("gestation_age", 'asc')
            ->select();

        return $res;
    }

    /**
     * 方法描述 : 最后体重曲线数据 计算返回列表信息
     *
     * @param $consumerId : 妈妈id
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/3 11:21
     */
    public function lastCurveWight($consumerId)
    {
        $res = Db::name("t_wx_consumer_info")
            ->field("	t.bmi,round(w.weight_change, 2) weightChange,w.gestation_age gestationAge,w.id wid ")
            ->alias("t")
            ->join("t_consumer_pregnancy_weight w", "t.id = w.consumer_id ")
            ->where("w.weight_change IS NOT NULL AND w.is_delete = 0 ")
            ->where("w.consumer_id", $consumerId)
            ->order("w.id", "desc")
            ->limit(1)
            ->find();

        return $res;
    }
}