<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/10/21 15:23
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


class SequenceUtil
{

    /**
     * 方法描述 构建时间序列
     *
     * @author   zhd
     * @date 2020-10-21 15:26:30
     * @param
     * @name time
     */
    public static function timeSequence($startDate, $endDate, $value)
    {

        $result = [];
        while ($endDate != $startDate) {

            $result[$endDate] = $value;

            $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
        }

        $result[$startDate] = $value;

        krsort($result);

        return $result;
    }

}