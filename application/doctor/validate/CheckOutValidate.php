<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 16:36
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\validate;


use think\Validate;

/**
 * Class ConsumerVisitValidate
 *
 * @datetime    2019/7/29 16:36
 * @description : 医生添加随访记录
 * @package     app\doctor\validate
 */
class CheckOutValidate  extends Validate
{

    protected $rule = [
        'noncestr' => 'require',
        'timestramp' => 'require|number',
        'sign' => 'require'
    ];

    protected $message = [
        'noncestr.require' => '签名已失效',
        'sign.require' => '签名已失效',
        'timestramp.number' => '签名已失效',
    ];

    /**
     * @var array 场景校验
     */
    protected $scene = [
        'checkSign'   =>  ['noncestr', 'timestramp', 'sign']
    ];

    /**
     * 自动验证日期格式
     * @param $date
     * @return bool
     */
    protected function checkDateFormat($date)
    {
        // 首先是验证日期的一般格式
        if (preg_match("/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/", $date, $parts)) {
            if (checkdate( $parts[2], $parts[3], $parts[1])) {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }
}