<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WeightService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 17:15
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\service;


use app\utils\Constant;
use think\facade\Config;

class WeightService
{

    public function dealweightcurve($bmi, $gestationAge, $weightChange)
    {
        $resultArray = [];
        // 孕早期
        if ($gestationAge < Constant::EARLY_PREGNANCY) {
            //非肥胖
            if ($bmi < Constant::MAX_BIM) {
                //增长过多
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.overweight.key3');
                } elseif ($weightChange < Constant::WEIGHT_LIMIT) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.little.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.little.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.little.key3');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.reasonable.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.reasonable.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.reasonable.key3');
                }
            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.obese.overweight.key3');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.obese.reasonable.key1');
                }
            }
        } else {
            if ($gestationAge >= Constant::EARLY_PREGNANCY && $gestationAge < 29) {
                $str = "中";
            } else {
                $str = "晚";
            }
            // 0.44-0.58
            if ($bmi < Constant::LIMIT_BIM) {
                if ($weightChange > 0.58) {
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.overweight.key2'));
                    $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                } else {
                    if ($weightChange < 0.44) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.little.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                    } else {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                    }
                }
                //0.17-0.27
            } else {
                if ($bmi > Constant::MAX_BIM) {
                    if ($weightChange > 0.27) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.overweight.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                    } else {
                        if ($weightChange < 0.17) {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.little.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                        } else {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                        }
                    }
                    //0.35-0.50
                } else {
                    if ($bmi <= Constant::LIMIT_BIM && $bmi <= 24.9) {
                        if ($weightChange > 0.50) {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.overweight.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                        } else {
                            if ($weightChange < 0.35) {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.little.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                            } else {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                            }
                        }
                        //0.23-0.33
                    } else {
                        if (25 <= $bmi && $bmi <= 29.9) {
                            if ($weightChange > 0.50) {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.overweight.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                            } else {
                                if ($weightChange < 0.35) {
                                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.little.key2'));
                                    $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                                } else {
                                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                                    $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                                }
                            }
                        }
                    }
                }
            }
        }

        return $resultArray;
    }

}