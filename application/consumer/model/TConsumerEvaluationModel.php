<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    TConsumerEvaluationModel.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 17:29
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\model;


use think\Model;

/**
 * Class TConsumerEvaluation
 *
 * @package app\consumer\model
 *
 * @property int $consumer_id
 * @property string $appraisal
 * @property string $create_time
 * @property string $update_time
 * @property int $is_delete
 * @property string delete_time
 * @property string operate_remark
 */
class TConsumerEvaluationModel extends Model
{
    // 消费者测评表
    protected $table = 't_consumer_evaluation';

    // 设置json类型字段
    protected $json = ['appraisal'];

    // 模型初始化
    protected static function init()
    {
        //TODO:初始化内容
    }
}