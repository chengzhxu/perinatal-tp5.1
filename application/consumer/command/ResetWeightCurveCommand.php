<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ResetWeightCurveCommand.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2020/4/7 14:39
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\command;


use app\common\model\WxConsumerInfoModel;
use app\common\service\WeightService;
use app\consumer\repo\WxConsumerInfoRepo;
use app\utils\CalculatUtil;
use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;

class ResetWeightCurveCommand extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('consumer:resetWeightCurve')
            ->addOption('consumer_id', null, Option::VALUE_REQUIRED, '参数consumer_id')
            ->setDescription("重置消费者异常的体重曲线， 会删除该用户的历史体重曲线，其他不受影响");
    }

    /**
     * 执行脚本
     *
     * @author   Dylan
     * @datetime 2019/9/19 17:27
     *
     * @param  Input  $input
     * @param  Output  $output
     * @return int|void|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    protected function execute(Input $input, Output $output)
    {
        $consumerId = $input->getOption('consumer_id');

        if (empty($consumerId)) {
            $output->writeln('缺少参数consumer_id');
            return;
        }

        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer)) {
            $output->writeln('consumer_id=' . $consumerId . '不存在');
            return;
        }

        $bmi = CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);
        $bmi = round($bmi, 2);
        $weightService = new WeightService();

        // 删除记录
        $weightService->delCurve($consumer);
        // 重置体重为默认值 weight_midline_limit weight_upper_limit weight_low_limit
        $weightService->resetCurve($consumer, $bmi, false);
        // 根据用户记录的体重，重置体重曲线
        $weightService->resetWeight($consumer);

        $output->writeln('consumer_id=' . $consumerId . ', 重置体重曲线成功');
    }
}