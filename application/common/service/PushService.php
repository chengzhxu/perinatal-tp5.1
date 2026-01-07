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
use app\common\model\WxUserInfoModel;
use app\common\repo\WxPushnoticebatchRepo;
use app\common\repo\WxPushRuleRepo;

class PushService
{

    /**
     * 操作
     *
     * @author   Dylan
     * @datetime 2019-08-22 20:00
     *
     * @param  WxConsumerInfoModel  $consumer
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function clearWeightTemplate(WxConsumerInfoModel $consumer)
    {
        $where = [];
        $where[] = ['target_id', '=',$consumer->id];
        $where[] = ['user_type', '=', WxUserInfoModel::USER_TYPE_CONSUMER];
        $where[] = ['push_time', '>=', date('Y-m-d')];
        $where[] = ['op_status', '=', 0];

        $templates = WxPushnoticebatchRepo::getWeightPushNoticeBatchList($where);

        /* @var WxPushnoticebatchModel $template */
        foreach ($templates as $template) {
            $template->op_status = 1;
            $template->save();
        }
    }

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
    public function addWeightTemplate(WxConsumerInfoModel $consumer)
    {
        $lastMenstrual = $consumer->last_menstrual;
//        $lastMenstrual = '2019-12-02';
        $consumerId = $consumer->id;

        $startDate = date_create($lastMenstrual);
        $endDate = date_create(date('Y-m-d'));
        $days = date_diff($endDate, $startDate)->days + 1;

        if ($days > 273) return;

        $day = $days % 7;
        $week = ($days - $day) / 7; // 判断是在孕几周
        $day > 0 && $week++;
        $addDays = $week * 7;

        $dateArr = [];
        $new1Timestamp = strtotime("+".($addDays)." days", strtotime($lastMenstrual));
        $dateArr[] = date('Y-m-d', $new1Timestamp);

        $new3Timestamp = strtotime("+".($addDays + 2)." days", strtotime($lastMenstrual));
        $dateArr[] = date('Y-m-d', $new3Timestamp);

        $new3Timestamp = strtotime("+".($addDays + 5)." days", strtotime($lastMenstrual));
        $dateArr[] = date('Y-m-d', $new3Timestamp);

        $weightLastTime = date('Y-m-d', strtotime("+".($addDays + 6)." days", strtotime($lastMenstrual)));

        foreach ($dateArr as $value) {
            WxPushnoticebatchRepo::addConsumerWeightTemplate($consumerId, $value, $weightLastTime);
        }

    }

    /**
     *  获得测评推送话术
     *
     * @author   Dylan
     * @datetime 2019-08-23 14:48
     *
     * @return mixed|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getEvaluationResultPushTitle($pushType)
    {
          return  WxPushRuleRepo::getEvaluationResultTitle($pushType);
    }


}