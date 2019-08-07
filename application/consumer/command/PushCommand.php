<?php

namespace app\consumer\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;

class PushCommand extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('consumer:push');
        // 设置参数

    }

    protected function execute(Input $input, Output $output)
    {
        // 指令输出
        $output->writeln('app\consumer\command\push');
    }
}
