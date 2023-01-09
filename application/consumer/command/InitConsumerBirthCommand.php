<?php

namespace app\consumer\command;

use app\common\logic\redis\RedisManager;
use app\common\model\Weixin;
use app\consumer\service\BirthService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class InitConsumerBirthCommand extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('init:consumer:birth')
            ->setDescription("初始化用户胎次信息");
    }

    /**
     * 执行脚本
     */
    protected function execute(Input $input, Output $output)
    {
        $consumerId = 0;

        $model         = new Weixin();
        $birthService  = new BirthService();
        $consumerTable = 't_wx_consumer_info';
        $limit         = 300;

        //REDIS记录上次更新位置，增量更新
        $redis    = RedisManager::getRedisConn();
        $redisKey = 'consumer:init:birth:index';
        $redis->set($redisKey, 0);
        $gapId = $redis->get($redisKey) ? $redis->get($redisKey) : 0;

        $isMore        = TRUE;
        $consumerField = 'id, last_menstrual, pregnancy_state';
        while ($isMore) {
            $sql = "select {$consumerField} from {$consumerTable} where is_delete = 0 ";
            if ($consumerId) {
                $sql .= " and id = {$consumerId} ";
            } else {
                $sql .= " and id > {$gapId} order by id limit {$limit} ";
            }
            $consumerArr = $model->queryBySql($sql);

            foreach ($consumerArr as $row) {
                $res = $birthService->initConsumerBirth($row['id'], $row['pregnancy_state'], $row['last_menstrual'], $model);

                if ($res && !$consumerId) $redis->set($redisKey, $row['id']);
                $output->writeln('current consumerId = ' . $row['id']);
            }
            sleep(3);
            if (count($consumerArr) < $limit) $isMore = FALSE;
        }

        $output->writeln('用户胎次初始化成功');
    }
}