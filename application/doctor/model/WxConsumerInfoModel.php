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
use think\Exception;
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
    public function updateConsumer($data, $consumerId) {
       $res =  Db::name('t_wx_consumer_info')
            ->where('id', $consumerId)
            ->data($data)
           // ->fetchSql(true)
            ->update();

       //echo $res;die;
           return $res;
    }

    /**
     * 方法描述 : 曲线数据删除
     *
     * @param $consumerId : 消费者id
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/7/31 17:34
     *
     */
    public function updatePregnancyWeightCurve($consumerId) {
        $res =  Db::name('t_consumer_pregnancy_weight')
            ->where('consumer_id', $consumerId)
            ->data([
                "is_delete" => 1,
                "delete_time" => date('Y-m-d H:i:s', time())
            ])
            ->update();

           return $res;
    }

    /**
     * 方法描述 : 批量插入曲线数据
     *
     * @param $data
     * @return int|string
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/31 17:37
     *
     */
    public function insertALlPregnancyWeightCurve($data) {
        $res = '';
        try {
            $res = Db::name('config')
                ->table('t_consumer_pregnancy_weight')
                -> data($data)
                ->insertAll();
        } catch (\Exception $e) {
            var_dump($e -> getMessage());
        }

       return $res;
    }

}