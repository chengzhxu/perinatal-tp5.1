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
 * @description : weixin校验
 * @package     app\doctor\validate
 */
class WxBaseInterFaceValidate extends Validate
{

    protected $rule = [
        'url'      => 'require',
        'userType' => 'require',
    ];

    protected $message = [
        'url.require'      => '签名已失效',
        'userType.require' => '用户类型必传',
    ];

    /**
     * @var array 场景校验
     */
    protected $scene = [
        'checkSign' => ['url', 'userType'],
    ];
}