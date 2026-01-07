<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/12 16:40
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use app\utils\Constant;
use think\Db;

class PregnancyModel
{

    public function pregnancyList($where, $str, $relOutpatientId, $page, $pageSize)
    {

        $pregnancyState = Constant::PREGNANCY_STATE[0];
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id')
            ->where(
                [
                    'attention.attention_source' => $relOutpatientId,
                    'attention.source_type' => 3,
                    'attention.is_delete' => 0,
                ]
            )
            ->field('distinct consumerInfo.id consumerId, consumerInfo.registration_number registrationNumber, 
            consumerInfo.real_name realName, consumerInfo.birth_date birthDate, consumerInfo.perfect_time perfectTime, 
            consumerInfo.height, consumerInfo.last_menstrual lastMenstrual')
            ->where($where)
            ->where($str)
            ->where(['consumerInfo.pregnancy_state' => $pregnancyState])
            ->order('consumerInfo.perfect_time desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function countPregnancyList($where, $str, $relOutpatientId)
    {

        $pregnancyState = Constant::PREGNANCY_STATE[0];
        return Db::name('t_wx_consumer_info')
            ->alias('consumerInfo')
            ->join('t_attention attention', 'attention.attention_user = consumerInfo.id')
            ->where(
                [
                    'attention.attention_source' => $relOutpatientId,
                    'attention.source_type' => 3,
                    'attention.is_delete' => 0,
                ]
            )
            ->field('distinct consumerInfo.id consumerId, consumerInfo.registration_number registrationNumber, consumerInfo.real_name realName, consumerInfo.birth_date birthDate, consumerInfo.perfect_time perfectTime')
            ->where($where)
            ->where($str)
            ->where(['consumerInfo.pregnancy_state' => $pregnancyState])
            ->order('consumerInfo.perfect_time desc')
            ->field('count(DISTINCT consumerInfo.id) total')
            ->select();
    }
}