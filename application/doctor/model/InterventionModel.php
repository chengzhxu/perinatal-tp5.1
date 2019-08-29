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
                'real_name realName,profession,birth_date birthDate,last_menstrual lastMenstrual,height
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
            ->field('giList.food_type foodType,giList.food_name foodName,replace(giList.gi_value,".00","") giValue')
            ->select();
    }

    public function selectFoodList($where, $page = 1, $pageSize = 15)
    {
        return Db::name('t_food_nutritional')
            ->where('is_delete', '=', '0')
            ->where($where)
            ->field('replace(fd_name," ","") fdName,
                           round(edible,0) weight,
                           round(energy_kcal,2) energyKcal,
                           image_url  AS img,
                            id')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function queryDataDict($queryType, $sort = 'asc')
    {
        $subSql = Db::connect('db_conf1')
            ->name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('dn.code', $queryType)
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->order('sort', $sort)
            ->field('di.item_value,di.item_value1,di.item_value2')
            ->select();
        return $subSql;
    }

    public function queryDict($queryType, $queryKey, $sort = 'asc')
    {
        $subSql = Db::connect('db_conf1')
            ->name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('dn.code', $queryType)
            ->where('di.item_key', $queryKey)
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->order('sort', $sort)
            ->field('di.item_value,di.item_value1,di.item_value2')
            ->find();
        
        return $subSql;
    }
}