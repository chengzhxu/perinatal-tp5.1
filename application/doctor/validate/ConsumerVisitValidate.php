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
class ConsumerVisitValidate  extends Validate
{

    protected $rule = [
        'consumerId' => 'require|number',
        'date' => 'require|dateFormat:Y-m-d',
        'remark' => 'require',
        'doctorId' => 'require|number'
    ];

    protected $message = [
        'consumer_id.require' => '消费者id必填',
        'consumer_id.number' => '消费者id为数字',
        'consumer_id.float' => '消费者id为小数',
        'consumer_id.boolean' => '消费者id为布尔',
        'consumer_id.email' => '消费者id为邮箱格式',
        'consumer_id.accepted' => '消费者id为是和否',
        'consumer_id.date' => '消费者id为日期',
        'consumer_id.alpha' => '消费者id为字母',
        'consumer_id.array' => '消费者id为数组',
        'consumer_id.alphaNum' => '消费者id为字母数字',
        'consumer_id.alphaDash' => '消费者id为字母数字下划线等',
        'consumer_id.activeUrl' => '消费者id为域名/IP',
        'consumer_id.url' => '消费者id为URL',
        'consumer_id.phone' => '消费者id为手机号格式',
        'consumer_id.shen' => '消费者id为身份证格式',
        'date.require' => '预约时间必填',
        'date.date' => '预约时间为日期',
        'remark.require' => '备注必填',
        'create_by.require' => '创建人id，医生id必填',
        'create_by.number' => '创建人id，医生id为数字',
    ];

    /**
     * @var array 场景校验
     */
    protected $scene = [
        'addVisit'   =>  ['remark', 'consumerId', 'doctorId','date'],
        'edit'  =>  ['remark'],
        'delete' => ['id', 'doctorId']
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