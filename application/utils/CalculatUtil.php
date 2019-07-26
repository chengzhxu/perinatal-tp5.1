<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    CalculatUtil.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/25 17:20
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\utils;


/**
 * Class CalculatUtil
 *
 * @datetime    2019/7/25 17:20
 * @description : 计算util
 * @package     app\utils
 */
class CalculatUtil
{

    /**
     * 方法描述 ：体重曲线的计算
     *　计算四十的曲线数据
     *  BMI = 体重kg/身高m2
     * @param $pregnancyweight
     * @param $pregnancyheight
     * @author   rule
     * @datetime 2019/7/25 17:34
     *
     */
    public function curve($pregnancyweight, $pregnancyheight) {
           $result[''] = 0;
           $BMI = $pregnancyweight / ($pregnancyheight * $pregnancyheight);

    }
}