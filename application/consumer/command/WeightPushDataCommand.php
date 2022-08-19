<?php

namespace app\consumer\command;

use app\common\model\WxConsumerInfoModel;
use app\common\model\WxPushnoticebatchModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\ConsumerWeightRepo;
use app\common\repo\WxPushnoticebatchRepo;
use app\common\service\PushService;
use app\consumer\repo\WxConsumerInfoRepo;
use think\Db;
use think\facade\Log;

ini_set('memory_limit', '8192M');
class WeightPushDataCommand
{
    /*protected function configure()
    {
        // 指令配置
        $this->setName('consumer:weightPushData')
            ->setDescription("获取体重记录数据 新的孕周第1天10点 新的孕周第3天10点 新的孕周第6天10点");

        // 设置参数

    }*/

    /**
     * 执行脚本
     *
     * @author   Dylan
     * @datetime 2019-08-20 22:22
     *
     * @param  Input   $input
     * @param  Output  $output
     * @return int|void|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function execute()
    {
        set_time_limit(0);
        $currentDate = date('Y-m-d');

        $orderBy = ['id' => 'ASC'];
        $orderByTime = ['create_time' => 'DESC'];
        $limit = 100;
        $lastMenstrualTime = time() - 274 * 24 * 60 * 60;

        $pushService = new PushService();

        $startConsumerId = 0;
        $startCreateTime = date('Y-m-d H:i:s');
        // 记录下个孕周第1天 第3天 第6天
        while(true) {
            Log::record('[ '.date('Y-m-d H:i:s')." ][ ".__METHOD__." ]" . "startCreateTime:" . $startCreateTime,'log');

            $where = [];
//            $where[] = ['id', '>', $startConsumerId];

            $where[] = ['create_time', '<', $startCreateTime];
            $where[] = ['is_close', '=', 0];
            $where[] = ['register_status', '=', 1];
            $where[] = ['last_menstrual', '>', date('Y-m-d', $lastMenstrualTime)];

//            $where[] = ['id', '=', $startConsumerId];

            $consumers = WxConsumerInfoRepo::getConsumers($where, $orderByTime, $limit);

            if ($consumers->isEmpty()) break;

            /* @var WxConsumerInfoModel $consumer */
            foreach($consumers as $consumer) {
                Log::record('[ '.date('Y-m-d H:i:s')." ][ ".__METHOD__." ]" . "consumer:" . json_encode($consumer),'log');
                // echo $consumer->id . PHP_EOL;
                $pushService->addWeightTemplate($consumer);
            }

//            $startConsumerId = $consumer->id;
            $startCreateTime = $consumer->create_time;

            // TODO  数据库断开重连
            // Db::connect([], true);

            if(ob_get_level() > 0) ob_flush();
            flush();

            sleep(1);
        }

        // $output->writeln('push consumer success');

        /*echo PHP_EOL;
        echo PHP_EOL;
        echo PHP_EOL;*/

        $startTemplateId = 0;
        // 如果今天已经记了体重，那就不要推送了
        while(true) {
            $where = [];
            $where[] = ['id', '>', $startTemplateId];
            $where[]  = ['user_type', '=', WxUserInfoModel::USER_TYPE_CONSUMER];
            $templates = WxPushnoticebatchRepo::getTodayWeightPushNoticeBatch($where, $orderBy, $limit);
            if ($templates->isEmpty()) return;
            $consumers = [];
            $betweenDates = [];
            /* @var WxPushnoticebatchModel $template  */
            foreach ($templates as $template) {
                $targetId = $template->target_id;
                // $output->writeln('template id=' . $template->id );
                // $output->writeln('template consumerId=' . $targetId);
                /* @var WxConsumerInfoModel $consumer */
                if (isset($consumers[$targetId])) {
                    $consumer = $consumers[$targetId];
                } else {
                    $consumer = WxConsumerInfoRepo::getConsumerBy($targetId);
                }

                $consumers[$targetId] = $consumer;
                if (is_null($consumer)) continue;

                // $output->writeln('===template' . PHP_EOL . PHP_EOL . PHP_EOL);

                if (isset($betweenDates[$targetId])) {
                    list($startWeekDate, $endWeekDate) = $betweenDates[$targetId];
                } else {
                    list($startWeekDate, $endWeekDate) = $betweenDates[$targetId] = $this->getBetweenDate($consumer->last_menstrual, $currentDate);
                }

                // 只处理推送日期在（当前孕周）
                if ($template->push_time >= $endWeekDate) continue;

                $where = [];
                $where[] = ['record_date', '>=', $startWeekDate];
                $where[] = ['record_date', '<', $endWeekDate];
                $consumerWeight = ConsumerWeightRepo::getConsumerWeight($targetId, $where);
//                var_dump($consumerWeight);
                if (is_null($consumerWeight)) continue;

                $template->op_status = 1;
                $template->save();
                // $output->writeln('template id=' . $template->id . ', success');
            }

            $startTemplateId = $template->id;

            // TODO  数据库断开重连
            // Db::connect([], true);
        }

        // $output->writeln('push template success');

        return;
    }

    /**
     * 获取当天所在孕周区别
     *
     * @author   Dylan
     * @datetime 2019/12/19 20:24
     *
     * @param $lastMenstrual
     * @param $date
     * @return array
     */
    private function getBetweenDate($lastMenstrual, $date)
    {
        // 1.根据日期，计算是那一次孕周
        $startDate = date_create($lastMenstrual);
        $endDate = date_create($date);
        $days = date_diff($endDate, $startDate)->days;
        // 末次生理期=孕1周的第一天

        // 计算孕周
        if ($days % 7 === 0) {
            $gestationAge = $days/7;
        } else {
            $gestationAge = intval(floor($days/7));
        }

        $prevDays = $gestationAge * 7;
        $nextDays = ($gestationAge + 1) * 7;

        $startWeekDate = date("Y-m-d", strtotime("+".$prevDays." days", strtotime($lastMenstrual)));
        $endWeekDate = date("Y-m-d", strtotime("+".$nextDays." days", strtotime($lastMenstrual)));

        return [$startWeekDate, $endWeekDate];
    }
}
