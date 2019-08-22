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
use app\doctor\repo\AnswerLogRepo;
use app\common\service\EvaluationService as base;
use think\Collection;

class EvaluationService extends base
{

    /**
     * 更新答案
     *
     * @author   Dylan
     * @datetime 2019-08-14 16:07
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $doctorId
     * @param $questions
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function updateAnswers(WxConsumerInfoModel $consumer, $doctorId, $questions)
    {

        $consumerId = $consumer->id;

        $collection = \think\Collection::make($questions);
        $questions = $collection->column('answer', 'questionCode');
        $questionCodes = $collection->column('questionCode');

        $answers = AnswerModel::where('consumer_id', $consumer->id)
            ->where('is_delete', 0)
            ->select();

        /* @var AnswerModel $answerModel */
        // 更新 删除
        foreach ($answers as $answerModel) {
            $answerOld = $answerModel->answer;
            $questionCode = $answerModel->question_code;

            if (in_array($answerModel->question_code, $questionCodes)) {
                if ($questions[$answerModel->question_code] === $answerModel->answer) continue;
                $answerModel->answer = $questions[$answerModel->question_code];
                // 更新
                $answerModel->save() && $this->addAnswerLog($doctorId, $consumerId, $questionCode, '', $answerOld);
            } else {
                // 删除
                $answerModel->delete() && $this->addAnswerLog($doctorId, $consumerId, $questionCode, '', $answerOld);
            }
        }

        // 新增
        $oldQuestionCodes = $answers->column('question_code');
        $diffQuestionCodes = \think\Collection::make($questionCodes)->diff($oldQuestionCodes);
        $diffQuestionCodes = $diffQuestionCodes->toArray();
        
        foreach ($diffQuestionCodes as $questionCode) {
            $answerModel = new AnswerModel;
            $answerModel->consumer_id = $consumerId;
            $answerModel->question_code = $questionCode;
            $answerModel->answer = $questions[$questionCode];
            $answerModel->save() && $this->addAnswerLog($doctorId, $consumerId, $questionCode, $questions[$questionCode], '');
        }

    }

    /**
     * 问题答案日志
     *
     * @author   Dylan
     * @datetime 2019-08-22 17:12
     *
     * @param $doctorId
     * @param $consumerId
     * @param $questionCode
     * @param $answer
     * @param $answerOld
     */
    public function addAnswerLog($doctorId, $consumerId, $questionCode, $answer, $answerOld)
    {
        $log = [
            'doctor_id' => $doctorId,
            'consumer_id' => $consumerId,
            'question_code' => $questionCode,
            'answer' => $answer,
            'answer_old' => $answerOld
        ];

        AnswerLogRepo::addLog($log);
    }



}