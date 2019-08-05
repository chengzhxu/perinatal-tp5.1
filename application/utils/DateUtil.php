<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    DateUtil.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/3 18:25
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\utils;


/**
 * Class DateUtil
 *
 * @datetime    2019/8/3 18:25
 * @description : 日期工具类
 * @package     app\utils
 */
class DateUtil
{

    /**
     * 方法描述 :
     *
     * @author   rule
     * @datetime 2019/8/3 18:26
     *
     */
    public static function dateDiff($date1, $date2) {

        return date_diff($date1, $date2);
    }

    public static function oldThirdDate() {

        return date("Y-m-d H:i:s", strtotime("-3 day"));
    }
}