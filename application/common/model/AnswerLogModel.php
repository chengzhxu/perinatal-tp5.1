<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AnswerModelLog.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-03 18:10
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;

/**
 * Class AnswerModel
 *
 * @package app\consumer\model
 *
 * @property string $question_code
 * @property string $answer
 *
 */
class AnswerLogModel extends Model
{
    // 测评答案日志表
    protected $table = 't_answer_log';
}