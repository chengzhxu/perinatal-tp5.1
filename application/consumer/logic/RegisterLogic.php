<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    RegisterLogic.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 19:08
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\logic;


use app\consumer\model\TConsumerEvaluationModel;
use app\consumer\model\TConsumerPregnancyWeightModel;
use app\consumer\model\TAnswerModel;
use app\consumer\model\TWxConsumerInfoModel;
use app\consumer\model\TWxUserInfoModel;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\DbException;

class RegisterLogic
{

    /**
     * 初始化孕期体重表
     *
     * @author   Dylan
     * @datetime 2019-07-31 20:33
     *
     * @param $consumerId
     * @param $weights
     * @return bool
     */
    public function initConsumerPregnancyWeight($consumerId, array $weights)
    {
        if (empty($consumerId)) {
            return false;
        }

        if (empty($weights)) {
            return false;
        }

        $list = [];
        foreach($weights as &$weight) {
            $list[] = [
                'consumer_id' => $consumerId,
                'pregnancy_weight' => 0,
                'gestation_age' => $weight['week'],
                'weight_low_limit' => $weight['lowestweight'],
                'weight_upper_limit' => $weight['highestweight'],
            ];
        }

        unset($weights);

        $model = new TConsumerPregnancyWeightModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;
    }


    /**
     * 插入答案
     *
     * @author   Dylan
     * @datetime 2019-08-03 18:05
     * @param  int  $consumerId
     * @param  array  $data
     * @return bool
     */
    public function answer($consumerId, $data)
    {
        if (empty($consumerId)) return false;

        if (empty($data)) return false;

        $list = [];
        $datetime = date("Y-m-d H:i:s");
        foreach ($data as $item) {
            $list[] = [
                'consumer_id' => $consumerId,
                'question_code' => $item['code'],
                'answer' => $item['value'],
                'create_time' => $datetime,

            ];
        }

        $model = new TAnswerModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;

    }



    /**
     * 是否注册过
     *
     * @author   Dylan
     * @datetime 2019-08-01 19:45
     *
     * @param $openid
     * @return float|string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getConsumerBy($openid)
    {
        $userId = TWxUserInfoModel::where('openid', '=', $openid)
            ->where('subscribe_status', '=', 1)
            ->where('user_type', '=', 1) // 0医生 1孕妇
            ->value('id');

        if (empty($userId)) {
            return false;
        }

        /* @var TWxConsumerInfoModel $consumer */
        $consumer = TWxConsumerInfoModel::where('user_id', $userId)->find();

        if (is_null($consumer)) return false;

        return $consumer;
    }



}
