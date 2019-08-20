<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/15 14:35
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;

/**
 * Class RemarkUtil
 *
 * @package app\utils
 */
class RemarkUtil
{
    /**
     * 方法描述 获取remark值
     *
     * @author   zhd
     * @date     2019-08-15 14:54:30
     * @param    * @param $key
     * @param $key
     * @return mixed
     */
    public static function remark($key)
    {

        $array = [
            'getDoctorUserInfo'      => '医生个人中心',
            'updatePassword'         => '医生修改密码',
            'register'               => '医生注册',
            'queryInterventionInfo'  => '查询干预指导页信息',
            'insertInterventionInfo' => '生成干预指导报告',
            'selectFoodExchange'     => '查询食物交换表',
            'selectHospital'         => '查询医院列表',
            'selectDictItem'         => '查询字典',
            'jsSdk'                  => '获取微信JsSdk',
            'motherList'             => '查询工作室用户列表',
            'countGroupNum'          => '查询工作室筛选条件',
            'selectConsumerInfo'     => '医生查询用户病例',
            'confirmDiagnosis'       => '医生确认就诊',
            'approve'                => '医生认证',
            'updateGroupLabel'       => '医生转组',
            'insertFoodExchange'     => '记录食物交换log'
        ];

        return $array[$key];
    }

}