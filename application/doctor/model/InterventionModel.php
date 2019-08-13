<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/9 13:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class InterventionModel
{
    /**
     * 方法描述 查询妈妈相关信息
     *
     * @author   zhd
     * @date     2019-08-11 15:31:30
     * @param    $consumerId 妈妈id
     * @name     time
     * @return array|null|\PDOStatement|string|\think\Model
     */
    public function selectConsumerInfo($consumerId)
    {

        return Db::name('t_wx_consumer_info')
            ->where('id', '=', $consumerId)
            ->field(
                'real_name realName,age,profession,last_menstrual lastMenstrual,height
            ,pregnancy_weight pregnancyWeight,now_weight nowWeight,group_label groupLabel,
            (now_weight - pregnancy_weight) as weightDifference,is_evaluation isEvaluation'
            )
            ->find();
    }

    /**
     * 方法描述 查询gi列表
     *
     * @author   zhd
     * @date     2019-08-11 15:31:30
     * @param $data
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectGiList($data)
    {
        return Db::name('t_gi_list')
            ->alias('giList')
            ->where($data)
            ->field('giList.food_type foodType,giList.food_name foodName,giList.gi_value giValue')
            ->select();
    }

    public function selectFoodList($foodType, $foodName = '', $page = 1, $pageSize = 15)
    {
        return Db::name('t_food_nutritional')
            ->where('is_delete', '=', '0')
            ->where('fd_name', 'like', '%'.$foodName.'%')
            ->field('replace(fd_name," ","") fdName,
                           replace(water,".00","") weight,
                           replace(energy_kcal,".00","") energyKcal,
                           ("http://120.79.29.193:8886/group1/M00/00/00/fwAAAVtoMWmAEhkSAAGNsLQwpslkj2.png") AS img,
                            id')
            ->paginate($pageSize, false, ['page' => $page]);
    }
}