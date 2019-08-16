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

class EvaluationService
{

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
     * @param $consumerId
     * @param $questions
     * @param $bmi
     * @return string
     */
    public function getGroupLabel($consumerId, $questions, $bmi)
    {
        $groupItem = 'low_risk_group';
        foreach ($questions as $question) {
            if ($question['questionCode'] == 11) {
                $groupItem = 'disease_group';
                break;
            }

            if ($groupItem === 'disease_group') {
                break;
            }

            if (in_array($question['questionCode'], [19, 31, 12, 13, 24])) {
                $groupItem = 'high_risk_group';
            }
        }

        if ($groupItem == 'low_risk_group') {
            if ($bmi > 28) {
                $groupItem = 'high_risk_group';
            }
        }

        return $groupItem;
    }

}