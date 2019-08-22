<?php

namespace app\consumer\command;

use app\common\model\WxConsumerInfoModel;
use app\common\model\WxPushnoticebatchModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\ConsumerWeightRepo;
use app\common\repo\WxPushnoticebatchRepo;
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

        $pushService = new PushService();

        $startConsumerId = 0;
        // 记录下个孕周第1天 第3天 第6天
        while(true) {
            $where = [];
            $where[] = ['id', '>', $startConsumerId];

            $consumers = WxConsumerInfoRepo::getConsumers($where, $orderBy, $limit);

            if ($consumers->isEmpty()) break;

            /* @var WxConsumerInfoModel $consumer */
            foreach($consumers as $consumer) {
                echo $consumer->id . PHP_EOL;
                $pushService->addWeightTemplate($consumer);
            }

            $startConsumerId = $consumer->id;

            // TODO  数据库断开重连
        }

        $output->writeln('push consumer success');

        echo PHP_EOL;
        echo PHP_EOL;
        echo PHP_EOL;

        $startTemplateId = 0;
        // 如果今天已经记了体重，那就不要推送了
        while(true) {
            $where = [];
            $where[] = ['id', '>', $startTemplateId];
            $where[]  = ['user_type', '=', WxUserInfoModel::USER_TYPE_CONSUMER];
            $templates = WxPushnoticebatchRepo::getTodayWeightPushNoticeBatch($where, $orderBy, $limit);

            if ($templates->isEmpty()) break;

            /* @var WxPushnoticebatchModel $template  */
            foreach ($templates as $template) {
                echo $template->id . PHP_EOL;
                $consumerWeight = ConsumerWeightRepo::getConsumerWeight($template->target_id, ['record_date' => $template->push_time]);
                if (is_null($consumerWeight)) continue;

                $template->op_status = 1;
                $template->save();
            }

            $startTemplateId = $template->id;

            // TODO  数据库断开重连
        }

        $output->writeln('push template success');

        return;
    }
}
