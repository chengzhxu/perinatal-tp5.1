<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AnswerLogRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:55
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\repo;


use app\common\model\AnswerLogModel;

class AnswerLogRepo
{

    /**
     * 获取消费者的答案
     *
     * @author   Dylan
     * @datetime 2019-08-14 15:11
     * @param $data
     * @return AnswerLogModel
     */
    public static function addLog($data)
    {
        return AnswerLogModel::create($data);
    }
}