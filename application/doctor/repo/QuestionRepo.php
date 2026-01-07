<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AnswerRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:55
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\repo;


use app\common\model\QuestionModel;

class QuestionRepo
{

    /**
     * 获得问卷code列表
     *
     * @author   Dylan
     * @datetime 2019/9/18 17:55
     *
     * @return array
     */
    public static function getQuestionCodes()
    {
        $query = QuestionModel::where('is_delete', 0);

        $query->field(['question_code']);

        return $query->column('question_code');
    }
}