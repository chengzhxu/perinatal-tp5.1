<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/27 16:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;
use think\Model;

class DataModel extends Model
{

    /**
     * 查询导出映射关系
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectExportMapper($where)
    {

        return Db::name('t_data_export_mapper')
            ->where($where)
            ->order('sort asc')
            ->field('indicator_code indicatorCode,column_name columnName, column_mapper columnMapper')
            ->select();
    }


    /**
     * 查询用户信息for用户信息导出
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectUserInfoForExport($where)
    {

        return Db::name('t_attention')
            ->alias('attention')
            ->join('t_wx_consumer_info consumerInfo', 'consumerInfo.`id` = attention.`attention_user` AND attention.user_type = 2')
            ->join('t_sys_dict_item item', 'item.`item_key` = consumerInfo.`group_label`')
            ->where($where)
            ->field("DISTINCT
  consumerInfo.`id`,
  consumerInfo.registration_number registrationNumber,
  consumerInfo.`real_name` realName, 
  DATE_FORMAT(consumerInfo.`reg_time`, '%Y-%m-%d') regTime,
  item.`item_value` groupLabel,
  consumerInfo.`birth_date` birthDate,
  consumerInfo.last_menstrual lastMenstrual")
            ->select();
    }

    /**
     * 查询批量用户的血糖记录信息
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     */
    public function selectBloodSugarList($userList)
    {

        return Db::name('t_user_indicator')
            ->alias('indicator')
            ->join('t_user_record_result result', 'indicator.indicator_code = result.record_type')
            ->where(
                [
                    ['indicator.is_delete', '=', 0],
                    ['indicator.op_status', '=', 0],
                    ['result.is_delete', '=', 0],
                    ['result.op_status', '=', 0],
                    ['result.consumer_id', 'in', $userList]
                ]
            )
            ->order('result.record_date desc')
            ->field('result.consumer_id consumerId, result.record_date recordDate, case when right(result.record_value, 1) != 0 then result.record_value else round(result.record_value) end as recordValue, result.record_type recordType')
            ->select();
    }
}