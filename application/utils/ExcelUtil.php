<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/25 10:58
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


class ExcelUtil
{

    public static function write($mapper, $data, $excel, $startRow)
    {

        // 列标
        $start = "A";
        // 添加表头信息
        if (!empty($mapper)) {
            foreach ($mapper as $i => $v) {
                $excel->getActiveSheet()->SetCellValue($start . '1', $v);
                $start++;
            }
        }

        // 添加数据集
        $sub = $startRow;
        if (!empty($data)) {
            $subStart = "A";
            foreach ($data as $item => $value) {
                foreach ($mapper as $i => $v) {
                    $vv = is_array($value[$i]) ? implode("， ", $value[$i]) : $value[$i];
                    $excel->getActiveSheet()->setCellValue($subStart . $sub, $vv, \PHPExcel_Cell_DataType::TYPE_STRING);
                    $subStart++;
                }
                $sub++;
                $subStart = "A";
            }
        }

        return $sub;
    }

    public static function writeHead($mapper, $excel)
    {

        // 列标
        $start = "A";
        // 添加表头信息
        if (!empty($mapper)) {
            foreach ($mapper as $i => $v) {
                $excel->getActiveSheet()->SetCellValue($start . '1', $v);
                $start++;
            }
        }

    }
}