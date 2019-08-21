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

class EvaluationService extends base
{

    /**
     * 方法描述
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
        foreach ($questions as $item) {

            if (empty($item['answer'])) continue;

            /* @var AnswerModel $answerModel */
            $answerModel = AnswerModel::where('consumer_id', $consumer->id)
                ->where('question_code',  $item['questionCode'])
                ->where('is_delete', 0)
                ->find();

            if (is_null($answerModel)) {
                $answerOld = '';
                $answerModel = new AnswerModel;
                $answerModel->consumer_id = $consumer->id;
                $answerModel->question_code = $item['questionCode'];

            } else {
                if ($item['answer'] == $answerModel->answer) continue;
                $answerOld = $answerModel->answer;
            }

            $answerModel->answer = $item['answer'];

            if ($answerModel->save()) { // 更新成功后更新日志
                $log = [
                    'doctor_id' => $doctorId,
                    'consumer_id' => $consumer->id,
                    'question_code' => $item['questionCode'],
                    'answer' => $item['answer'],
                    'answer_old' => $answerOld
                ];

                AnswerLogRepo::addLog($log);
            }
        }
    }


}