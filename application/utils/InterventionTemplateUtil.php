<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/9 19:27
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


use app\common\model\Weixin;

/**
 * 干预模板util
 * Class InterventionTemplateUtil
 *
 * @package app\utils
 */
class InterventionTemplateUtil
{
    use Send;
    /**
     * 方法描述 计算干预模板值
     *
     * @author   zhd
     * @date     2019-08-09 20:40:30
     * @param    * @param $daily 算出的热卡值
     * @name  time
     * @return array|null
     */
    public static function calculateTempValue($daily) {
        $weixin = new Weixin();
        $temp = $weixin->queryDataDict('intervention_template', 1, 99);
        $data = $temp->toArray();
        $tempList = $data['data'];
        $i = 0;

        if (!empty($tempList)) {
            if ($daily <= $tempList[0]['item_value']) {
                return $tempList[0];
            }
            if ($daily >= $tempList[count($tempList) -1]['item_value']) {
                return $tempList[count($tempList) -1];
            }
        }

        if (!empty($tempList)) {
            while ($i <= count($tempList) - 1) {
                if ($tempList[$i]['item_value'] <= $daily  && $daily <= $tempList[$i + 1]['item_value']) {
                    return [$tempList[$i],$tempList[$i + 1]];
                } else {
                    $i++;
                }
            }
        } else {
            return null;
        }
    }

}