<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    PushService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-20 20:49
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\service;


use app\common\model\WxConsumerInfoModel;
use app\common\model\WxPushnoticebatchModel;
use app\common\repo\ConsumerWeightRepo;
use app\common\repo\WxConsumerInfoRepo;
use app\common\repo\WxPushnoticebatchRepo;

class PushService
{

    /**
     * // 计算新的孕周第1天
     * // 计算新的孕周第3天
     * // 计算新的孕周第6天
     *
     * @author   Dylan
     * @datetime 2019-08-20 22:52
     *
     * @param  WxConsumerInfoModel  $consumer
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function addWeight(WxConsumerInfoModel $consumer)
    {
        $lastMenstrual = $consumer->last_menstrual;
        
        $startDate = date_create($lastMenstrual);
        $endDate = date_create(date('Y-m-d'));
        $days = date_diff($endDate, $startDate)->days + 1;

        $day = $days % 7;
        $week = ($days - $day) / 7 + 1;
        $addDays = $week * 7;

        $dateArr = [];
        $new1Timestamp = strtotime("+".$addDays." days", strtotime($lastMenstrual));
        $dateArr[] = date('Y-m-d', $new1Timestamp);

        $new3Timestamp = strtotime("+".($addDays + 2)." days", strtotime($lastMenstrual));
        $dateArr[] = date('Y-m-d', $new3Timestamp);

        $new3Timestamp = strtotime("+".($addDays + 6)." days", strtotime($lastMenstrual));
        $dateArr[] = date('Y-m-d', $new3Timestamp);

        $lastWeightDate = strtotime("+".($addDays + 6)." days", strtotime($lastMenstrual));

        $consumerId = $consumer->id;

       foreach ($dateArr as $value) {
           WxPushnoticebatchRepo::addConsumerWeightTemplate($consumerId, $value, $lastWeightDate);
       }

    }

    /**
     * 更新
     *
     * @author   Dylan
     * @datetime 2019-08-22 11:06
     *
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function updateTodayConsumerWeightDates()
    {
        $templates = WxPushnoticebatchRepo::getTodayWeightTemplates();




        /* @var WxPushnoticebatchModel $template  */
        foreach ($templates as $template) {

            $consumer = ConsumerWeightRepo::getConsumerWeight($template->target_id);

            $template->op_status = 1;
            $template->save();
         }


        return $templates;
    }

}