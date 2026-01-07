<?php

namespace app\consumer\command;

use app\admin\model\HospitalModel;
use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\utils\Constant;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class WechatUserTag extends Command
{
    const PROGRESS_STRING = "####################";
    const PROGRESS_FRESH = 0.1;
    private $last_fresh = 0;

    protected function configure()
    {
        // 指令配置
        $this->setName('init:wechat:user:tag')
            ->setDescription("初始化微信用户标签");
    }

    /**
     * 执行脚本
     */
    protected function execute(Input $input, Output $output)
    {
        try {
            $model     = new Weixin();
            $config    = $model->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0], '*');
            $wechatObj = new WechatUtilNew($config);

            $hospitalSql = "select * from t_hospital where is_delete = 0 ";
            $hospitalRes = $model->queryBySql($hospitalSql);

            $start_time = microtime(TRUE);
            $max        = count($hospitalRes);
            $counter    = 0;
            foreach ($hospitalRes as $h) {
                $userSql = "select userInfo.openid 
                    from t_wx_consumer_info consumerInfo 
                    inner join t_wx_user_info userInfo on userInfo.id = consumerInfo.user_id and userInfo.is_delete = 0 and userInfo.user_type = 1 and userInfo.subscribe_status = 1
                    left join (
                             select attention_user, attention_source from (
                            SELECT attention_user, attention_source FROM t_attention
                            where user_type = 2 and is_delete = 0 and source_type = 3 
                            order by attention_time desc 
                            limit 999999
                            )A
                            group by A.attention_user
                            ) attention on consumerInfo.id = attention.attention_user 
                    inner join t_hospital_outpatient hospitalOutpatient on hospitalOutpatient.id = attention.attention_source 
                    inner join t_hospital hospital on hospitalOutpatient.hospital_id = hospital.id 
                    inner join t_outpatient outpatient on outpatient.id = hospitalOutpatient.outpatient_id 
                    where  hospital.id = " . $h['id'] . " group by userInfo.openid order by consumerInfo.id desc ";
                $userRes = $model->queryBySql($userSql);

                if ($h['version_type'] == HospitalModel::VERSION_TYPE_PAY) {            //付费标签
                    $tagId = $wechatObj->createTag(Constant::HOSPITAL_PAY_TAG_NAME, Constant::HOSPITAL_PAY_TAG_KEY);
                } else {                                                                //免费标签
                    $tagId = $wechatObj->createTag(Constant::HOSPITAL_UN_PAY_TAG_NAME, Constant::HOSPITAL_UN_PAY_TAG_KEY);
                }
                $openidList = [];
                foreach ($userRes as $key => $row) {
                    $openidList[] = $row['openid'];
                    if ($key % 30 === 0 && $key != 0) {
                        $res = $wechatObj->batchTagging($openidList, $tagId);
                        if ( !$res) {
                            foreach ($openidList as $openid) {
                                $wechatObj->batchTagging([$openid], $tagId);
                            }
                        }

                        $openidList = [];
                    }
                }
                if ($openidList) {
                    $res = $wechatObj->batchTagging($openidList, $tagId);
                    if ( !$res) {
                        foreach ($openidList as $openid) {
                            $wechatObj->batchTagging([$openid], $tagId);
                        }
                    }
                }

                $counter++;
                $this->printProgress($counter, $max, microtime(TRUE) - $start_time);
            }

            echo PHP_EOL;
            $output->writeln('操作成功');
        } catch (\Exception $e) {
            print_r($e);
            exit();
        }
    }

    private function printProgress($current, $max, $elapse)
    {
        if ($elapse - $this->last_fresh < self::PROGRESS_FRESH && $current != 1 && $current != $max) {
            return;
        }
        $this->last_fresh = $elapse;
        $percent          = intval($current / $max * 100);
        $estimate         = intval($elapse / $current * ($max - $current));
        $estimate         = gmdate("i:s", $estimate);
        $progress_string  = str_pad(substr(self::PROGRESS_STRING, 0, intval($percent * strlen(self::PROGRESS_STRING) / 100)), strlen(self::PROGRESS_STRING), ".");
        echo "$percent%  [$current / $max] [$estimate] [$progress_string] \r";
    }
}