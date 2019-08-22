<?php

namespace app\consumer\command;

use app\common\repo\ConsumerWeightRepo;
use app\common\service\PushService;
use app\consumer\repo\WxConsumerInfoRepo;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\Db;

class WeightPushDataCommand extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('consumer:weightPushData')
            ->setDescription("获取体重记录数据 新的孕周第1天10点 新的孕周第3天10点 新的孕周第6天10点");

        // 设置参数

    }

    /**
     * 执行脚本
     *
     * @author   Dylan
     * @datetime 2019-08-20 22:22
     *
     * @param  Input  $input
     * @param  Output  $output
     * @return int|void|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    protected function execute(Input $input, Output $output)
    {

        $orderBy = ['id' => 'ASC'];
        $limit = 100;
        $startId = 0;

        $pushService = new PushService();

        while(true) {
            $where = [];
            $where[] = ['id', '>', $startId];

            $consumers = WxConsumerInfoRepo::getConsumers($where, $orderBy, $limit);

            if ($consumers->isEmpty()) break;

            foreach($consumers as $consumer) {
                echo $consumer->id . PHP_EOL;
                $pushService->addWeight($consumer);
            }

            $startId = $consumer->id;

            // TODO  断开重连
        }





        // 判断用户是否记了体重
        $pushService->updateTodayConsumerWeightDates();

        return;
    }
}
