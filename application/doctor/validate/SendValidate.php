<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerInfoModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/31 14:41
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\validate;

use think\Validate;

/**
 * Class LoginValidate
 *
 * @datetime    2020-1-27 11:39:30
 * @description : 数据导出校验文件
 * @package     app\common\validate
 */
class SendValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'pushEvent' => 'require',
        'pushMessage'   => 'require',
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'pushEvent' => '推送事件状态不能为空',
        'pushMessage'   => '推送消息不能为空',
        'pregnancyState' => '消息所属孕期不能为空'
    ];

    protected $scene = [
        'saveCustomMessage' => [
            'pushEvent',
            'pushMessage',
            'pregnancyState'
        ],
    ];

}