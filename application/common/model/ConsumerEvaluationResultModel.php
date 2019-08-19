<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerEvaluationResultModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-19 16:06
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;


use think\Model;

/**
 * Class ConsumerEvaluationResultModel
 *
 * @package app\common\model
 *
 * @property int $consumer_id
 * @property string $evaluation_txt
 * @property string $evaluation_keyword
 */
class ConsumerEvaluationResultModel extends Model
{

    // 测评结果表
    protected $table = 't_consumer_evaluation_result';

    protected $json = ['evaluation_keyword'];
}