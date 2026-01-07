<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    MidlineCommand.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019/9/19 17:24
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
use think\console\Output;
use think\Db;

class MidlineCommand extends Command
{

    protected function configure()
    {
        // 指令配置
        $this->setName('consumer:midline')
            ->setDescription("新增中线曲线， 对老用户进行补充更新");
    }

    /**
     * 执行脚本
     *
     * @param Input $input
     * @param Output $output
     * @return int|void|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   Dylan
     * @datetime 2019/9/19 17:27
     *
     */
    protected function execute(Input $input, Output $output)
    {
        $orderBy = ['id' => 'ASC'];
        $limit   = 100;

        $weightService = new WeightService();

        $startConsumerId = 0;
        while (TRUE) {
            $where   = [];
            $where[] = ['id', '>', $startConsumerId];
            $where[] = ['register_status', '=', 1];
            $where[] = ['is_evaluation', '=', 1];

            $consumers = WxConsumerInfoRepo::getConsumers($where, $orderBy, $limit);

            if ($consumers->isEmpty()) break;

            /* @var WxConsumerInfoModel $consumer */
            foreach ($consumers as $consumer) {
                $consumerId = $consumer->id;

                $consumerPregnancyWeight = $weightService->lastCurveWeight($consumerId);
//                if ($consumerPregnancyWeight && !empty($consumerPregnancyWeight['midlineLimit']) && $consumerPregnancyWeight['midlineLimit'] != '0.00') {
//                    $output->writeln('consumer_id=' . $consumerId . ',msg=midline exist');
//                    continue;
//                }
                $isUpdate = FALSE;
                if ($consumerPregnancyWeight) {
                    $isUpdate = TRUE;
                }

                if (empty($consumer->height) || empty($consumer->pregnancy_weight)) {
                    $output->writeln('consumer_id=' . $consumerId . ',msg=height or pregnancy_weight =0.00');
                    continue;
                }

                $output->writeln('consumer_id=' . $consumerId);

                $bmi = CalculatUtil::bmi($consumer->height / 100, $consumer->pregnancy_weight);
                $bmi = round($bmi, 2);
                $weightService->resetCurve($consumerId, $bmi, $isUpdate);
            }

            $startConsumerId = $consumer->id;

            // TODO  数据库断开重连
            Db::connect([], TRUE);
        }

        $output->writeln('给老用户新增"中线曲线"成功');
    }
}