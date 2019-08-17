<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:20
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\service;


use app\common\model\AnswerModel;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\ConsumerIllnessRepo;
use app\common\repo\LogGroupRepo;

class EvaluationService
{

    private $userType = null;

    public function init($userType)
    {
        $this->userType = $userType;

        return $this;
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
        foreach ($data as $item) {
            $list[] = [
                'consumer_id'   => $consumerId,
                'question_code' => $item['questionCode'],
                'answer'        => $item['answer'],
            ];
        }

        $model = new AnswerModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;

    }


    /**
     * 获得孕妇端疾病标签
     *
     * @author   Dylan
     * @datetime 2019-08-16 17:08
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $questionList
     * @param $bmi
     * @param $age
     * @return array
     */
    public function getGroupLabel(WxConsumerInfoModel $consumer, $questionList, $bmi, $age)
    {
// 11 糖尿病

// $bmi >= 28
// $age >= 35
// 19 多囊卵巢综合症PCOS 1
// 31 妊娠糖尿病  1
// 28 是否有巨大儿分娩（大于4kg或8斤） 1
// 41 请选择此次妊娠胎数 >1

// 12 高血压
// 13 高血脂症

        $groupItem = WxConsumerInfoModel::LOW_RISK_GROUP;

        $questions = [];
        foreach ($questionList as $question) {
            $questions[$question['questionCode']] = $question['answer'];
        }

        $illnesses = [];
        if (isset($questions[11]) && $questions[11] == 1) {

            $groupItem = WxConsumerInfoModel::DISEASE_GROUP;

        } else if ($bmi >=28 || $age >= 35
            || (isset($questions[19]) && $questions[19] == 1)
            || (isset($questions[31]) && $questions[31] == 1)
            || (isset($questions[28]) && $questions[28] == 1)
            || (isset($questions[41]) && $questions[41] >  1) ) {

            $groupItem = WxConsumerInfoModel::HIGH_RISK_GROUP;

        } else if ((isset($questions[12]) && $questions[12] == 1)
            || (isset($questions[13]) && $questions[13] == 1)) {

            $groupItem = WxConsumerInfoModel::OTHER_RISK_GROUP;

        }

        (isset($questions[11]) && $questions[11] == 1) && $illnesses[] = 'diabetes';

        $bmi >= 28 && $illnesses[] = 'fat';
        $age >= 35 && $illnesses[] = 'advanced_age';
        (isset($questions[19]) && $questions[19] == 1) && $illnesses[] = 'polycystic_ovary_syndrome';
        (isset($questions[31]) && $questions[31] == 1) && $illnesses[] = 'history_gdm';
        (isset($questions[28]) && $questions[28] == 1) && $illnesses[] = 'giant_birth_history';
        (isset($questions[41]) && $questions[41] >  1) && $illnesses[] = 'multiplets';

        (isset($questions[12]) && $questions[12] == 1) && $illnesses[] = 'high_blood_pressure';
        (isset($questions[13]) && $questions[13] == 1) && $illnesses[] = 'hyperlipidemia';

        if ($this->userType === WxUserInfoModel::USER_TYPE_DOCTOR) { // 医生修改添加日志
            LogGroupRepo::addLogGroup($consumer->id, $groupItem, $consumer->group_label);
        }

        return [$groupItem, $illnesses];
    }


    /**
     * 疾病标签
     *
     * @author   Dylan
     * @datetime 2019-08-17 17:13
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param  array  $illnesses
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function doIllness(WxConsumerInfoModel $consumer, $illnesses = [])
    {
        ConsumerIllnessRepo::deleteIllness($consumer->id);

        ConsumerIllnessRepo::addIllness($consumer->id, $illnesses);
    }

}