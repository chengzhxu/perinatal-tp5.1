<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/11/19 11:02
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\abstracts;


use app\common\interfaces\IWarningInterface;
use app\common\model\Weixin;

abstract class AbstractWarning implements IWarningInterface
{

    public $weiXin;

    public function __construct()
    {
        $this->weiXin = new Weixin();
    }

    public function warning()
    {
    }

    public function dispose()
    {
    }

    /**
     * @param $personType //pregnancy 是妊娠期  non-pregnancy非妊娠期
     */
    public function bloodWarning($type, $value, $personType)
    {
        if (empty($value)) return '';
        $values = config($personType === 'pregnancy' ? 'bloodsugar.value' : 'bloodsugar.non_value');
        if (isset($values[$type])) {
            $values = $values[$type];
        } else {
            return '';
        }

        foreach ($values as $i => $v) {
            if ($i == 'low' && $value < $v) return $i;
            if ($i == 'warning' && $value <= $v && $value >= $values['low']) return $i;
            if ($i == 'high' && $value >= $v) return $i;
        }

        return '';
    }
}