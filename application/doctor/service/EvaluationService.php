<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 15:58
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\service;

use app\common\model\AnswerModel;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\LogGroupRepo;
use app\doctor\repo\AnswerLogRepo;
use app\common\service\EvaluationService as base;
use think\Collection;

class EvaluationService extends base
{

    /**
     * 如果孕妇的group_label转组
     *
     * @param $consumerId
     * @param $groupLabel
     * @param $oldGroupLabel
     * @param int $doctorId
     * @param bool $isGroupChange
     * @return bool
     * @author   Dylan
     * @datetime 2019-08-22 17:46
     *
     */
    public function changeGroupLabel($consumerId, $groupLabel, $oldGroupLabel, $doctorId = 0, $isGroupChange = FALSE)
    {
        return LogGroupRepo::addLogGroup($consumerId, $groupLabel, $oldGroupLabel, $doctorId, $isGroupChange);
    }

    /**
     * 更新答案
     *
     * @param WxConsumerInfoModel $consumer
     * @param $doctorId
     * @param $questions
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \Exception
     * @author   Dylan
     * @datetime 2019-08-14 16:07
     *
     */
    public function updateAnswers(WxConsumerInfoModel $consumer, $doctorId, $questions, $birthId = '')
    {

        $consumerId = $consumer->id;

        $collection    = \think\Collection::make($questions);
        $questions     = $collection->column('answer', 'questionCode');
        $questionCodes = $collection->column('questionCode');

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumer->id);
        $answers = AnswerModel::where('consumer_id', $consumer->id)
            ->where('delivery_id', $birthId)
            ->where('is_delete', 0)
            ->select();

        /* @var AnswerModel $answerModel */
        // 更新 删除
        foreach ($answers as $answerModel) {
            $answerOld    = $answerModel->answer;
            $questionCode = $answerModel->question_code;

            if (in_array($answerModel->question_code, $questionCodes)) {
                if ($questions[$answerModel->question_code] === $answerModel->answer) continue;
                $answerModel->answer = $questions[$answerModel->question_code];
                // 更新
                $answerModel->save() && $this->addAnswerLog($doctorId, $consumerId, $questionCode, '', $answerOld, $birthId);
            } else {
                // 删除
                $answerModel->delete() && $this->addAnswerLog($doctorId, $consumerId, $questionCode, '', $answerOld, $birthId);
            }
        }

        // 新增
        $oldQuestionCodes  = $answers->column('question_code');
        $diffQuestionCodes = \think\Collection::make($questionCodes)->diff($oldQuestionCodes);
        $diffQuestionCodes = $diffQuestionCodes->toArray();

        foreach ($diffQuestionCodes as $questionCode) {
            $answerModel                = new AnswerModel;
            $answerModel->consumer_id   = $consumerId;
            $answerModel->delivery_id   = $birthId;
            $answerModel->question_code = $questionCode;
            $answerModel->answer        = $questions[$questionCode];
            $answerModel->save() && $this->addAnswerLog($doctorId, $consumerId, $questionCode, $questions[$questionCode], '', $birthId);
        }

    }

    /**
     * 问题答案日志
     *
     * @param $doctorId
     * @param $consumerId
     * @param $questionCode
     * @param $answer
     * @param $answerOld
     * @author   Dylan
     * @datetime 2019-08-22 17:12
     *
     */
    public function addAnswerLog($doctorId, $consumerId, $questionCode, $answer, $answerOld, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $log = [
            'doctor_id'     => $doctorId,
            'consumer_id'   => $consumerId,
            'delivery_id'   => $birthId,
            'question_code' => $questionCode,
            'answer'        => $answer,
            'answer_old'    => $answerOld
        ];

        AnswerLogRepo::addLog($log);
    }


}