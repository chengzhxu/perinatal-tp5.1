<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxConsumerInfoModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/31 15:00
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;


use app\utils\CalculatUtil;
use think\Db;
use think\Model;

class WxConsumerInfoModel extends Model
{

    //绑定表
    protected $table = 't_wx_consumer_info';


    /**
     * 方法描述 : 消费者测评信息
     *
     * @param $consumerId
     * @return array|false|\PDOStatement|string|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/31 15:23
     *
     */
    public function question($consumerId) {
       $res =  Db::name("t_wx_consumer_info")
            -> field("registration_number registrationNumber,birth_date birthDate,gestational_week gestationalWeek,last_menstrual lastMenstrual,
	           height height,pregnancy_weight pregnancyWeight,now_weight nowWeight,born_weight bornWeight,educational_level educationalLevel")
            ->limit(1)
            -> find($consumerId);

        return $res;
    }

    /**
     * 方法描述 : 更新妈妈健康测评信息
     *
     * @param $data
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/7/31 15:24
     */
    public function updateConsumer($data) {
           $res = Db::name("t_wx_consumer_info")
               ->update();

           return $res;
    }

}