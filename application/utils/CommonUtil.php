<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    CommonUtil.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/9 11:53
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\utils;

/**
 * Class CommonUtil
 *
 * @datetime    2019/8/9 11:53
 * @description :
 * @package     app\utils
 */
class CommonUtil
{

    /**
     * 方法描述 : 下划线转驼峰
     *
     * @param $str :
     * @return string|string[]|null
     * @author   rule
     * @datetime 2019/8/9 11:53
     *
     */
    static function convertUnderline1($str)
    {
        $str = preg_replace_callback(
            '/([-_]+([a-z]{1}))/i',
            function ($matches) {
                return strtoupper($matches[2]);
            },

            $str
        );

        return $str;
    }

    /**
     * 方法描述 : 驼峰转下划线
     *
     * @param $str
     * @return string
     * @author   rule
     * @datetime 2019/8/9 11:54
     *
     */
    static function humpToLine($str)
    {
        $str = str_replace("_", "", $str);
        $str = preg_replace_callback(
            '/([A-Z]{1})/',
            function ($matches) {
                return '_' . strtolower($matches[0]);
            },
            $str
        );

        return ltrim($str, "_");
    }

    /**
     * 方法描述 : 将下划线命名数组转换为驼峰式命名数组
     *
     * @param      $arr : 原数组
     * @param bool $ucfirst : 首字母大小写，false 小写，TRUE 大写
     * @return array : 原数组
     * @author   rule
     * @datetime 2019/8/9 13:31
     *
     */
    public static function camelCase($arr, $ucfirst = FALSE)
    {
        if (!is_array($arr)) {   //如果非数组原样返回
            return $arr;
        }
        $temp = [];
        $keys = '';
        foreach ($arr as $key => $value) {
            $key1 = self::convertUnderline($key, FALSE);
            $value1 = self::camelCase($value);
            $temp[$key1] = $value1;
        }

        return $temp;
    }

    /**
     * 方法描述 : 将驼峰式命名数组转换为下划线命名数组
     *
     * @param      $arr : 原数组
     * @param bool $ucfirst : 首字母大小写，false 小写，TRUE 大写
     * @return array : 原数组
     * @author   rule
     * @datetime 2019/8/9 13:31
     *
     */
    public static function camelCaseToLine($arr, $ucfirst = FALSE)
    {
        if (!is_array($arr)) {   //如果非数组原样返回
            return $arr;
        }
        $temp = [];
        $keys = '';
        foreach ($arr as $key => $value) {
            $key1 = self::humpToLine($key, FALSE);
            $value1 = self::camelCase($value);
            $temp[$key1] = $value1;
        }

        return $temp;
    }

    /**
     * 方法描述 : 将下划线命名转换为驼峰式命名
     *
     * @param      $str
     * @param bool $ucfirst
     * @return mixed|string
     * @author   rule
     * @datetime 2019/8/9 13:33
     *
     */
    public static function convertUnderline($str, $ucfirst = TRUE)
    {
        $str = ucwords(str_replace('_', ' ', $str));
        $str = str_replace(' ', '', lcfirst($str));

        return $ucfirst ? ucfirst($str) : $str;
    }

    public static function toCamelCase($str)
    {
        $array = explode('_', $str);
        $result = $array[0];
        $len = count($array);
        if ($len > 1) {
            for ($i = 1; $i < $len; $i++) {
                $result .= ucfirst($array[$i]);
            }
        }

        return $result;
    }

    public static function hideMobile($mobile)
    {
        return $mobile ? substr_replace($mobile, '****', 3, 4) : $mobile;
    }

    public static function hideFirstWord($name)
    {
        return $name ? '*' . mb_substr($name, 1) : $name;
    }

    /**
     * 浮点数比较
     * @param $f1 第一个浮点数
     * @param $f2 第二个浮点数
     * @param $precision 比较几个小数位
     * @return 0:小于 1:相等 2:大于
     */
    public static function floatcmp($f1, $f2, $precision = 2)
    {
        $e = pow(10, $precision);
        $i1 = intval(round($f1 * $e));
        $i2 = intval(round($f2 * $e));
        if ($i1 > $i2) return 2;
        if ($i1 < $i2) return 0;
        return 1;
    }
}