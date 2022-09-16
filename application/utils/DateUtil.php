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
     * @param $startTime : 日期类型
     * @param $endTime : 日期类型
     * @return \DateInterval|false
     * @author   rule
     * @datetime 2019/8/3 18:26
     *
     */
    public static function dateDiff($startTime, $endTime)
    {

        return date_diff($startTime, $endTime);
    }

    public static function oldThirdDate()
    {

        return date("Y-m-d H:i:s", strtotime("-3 day"));
    }

    /**
     * 方法描述 : 字符串时间
     * for example $startTime :  "2019-08-07"
     *             $endTime   :  "2018-08-07"
     *             $startTime - $endTime
     *
     * @param $startTime : 日期类型
     * @param $endTime : 日期类型
     * @return \DateInterval|false
     * @author   rule
     * @datetime 2019/8/3 18:26
     *
     */
    public static function strDateDiff($startTime, $endTime)
    {
        $date1 = date_create($startTime);
        $date2 = date_create($endTime);
        if ($date1 < $date2) {

            return -date_diff($date1, $date2)->days;
        }

        return date_diff($date1, $date2)->days;
    }

    /**
     * 方法描述 ：
     *  '2018-10-1 +1 day'
     * @param $date
     * @param $num
     * @return false|string
     * @author   rule
     * @datetime 2019/8/9 14:48
     *
     */
    public static function dateBefore($date, $num)
    {
        $dateStr = sprintf("%s -%d day", $date, $num);

        return date('Y-m-d', strtotime($dateStr));
    }


    /**
     * 计算时分相差多少分钟
     * @parem $startTime    09:05
     * @parem $endTime      22:34
     *
     * @return diffMinutes
     */
    public static function calculateTimeDiffMinutes($startTime = '', $endTIme = '')
    {
        $startTimeArr = explode(':', $startTime);
        $endTimeArr   = explode(':', $endTIme);

        if (count($startTimeArr) != 2 || count($endTimeArr) != 2) return -1;

        $diff1 = (intval($endTimeArr[0]) - intval($startTimeArr[0])) * 60;
        $diff2 = intval($endTimeArr[1]) - intval($startTimeArr[1]);

        return $diff1 + $diff2;
    }

    /**
     * 根据年和周数获取对应的日期
     */
    public static function getWeekDate($year, $weeknum, $format)
    {
        if(!$format) $format = 'Y-m-d';
        $firstdayofyear = mktime(0, 0, 0, 1, 1, $year);
        $firstweekday   = date('N', $firstdayofyear);
        $firstweenum    = date('W', $firstdayofyear);
        if ($firstweenum == 1) {
            $day       = (1 - ($firstweekday - 1)) + 7 * ($weeknum - 1);
            $startdate = date($format, mktime(0, 0, 0, 1, $day, $year));
            $enddate   = date($format, mktime(0, 0, 0, 1, $day + 6, $year));
        } else {
            $day       = (9 - $firstweekday) + 7 * ($weeknum - 1);
            $startdate = date($format, mktime(0, 0, 0, 1, $day, $year));
            $enddate   = date($format, mktime(0, 0, 0, 1, $day + 6, $year));
        }

        return [$startdate, $enddate];
    }

    /**
     * 获取毫秒级别的时间戳
     */
    public static function getMsecTime()
    {
        list($msec, $sec) = explode(' ', microtime());
        $msectime = (float)sprintf('%.0f', (floatval($msec) + floatval($sec)) * 1000);

        return $msectime;
    }
}