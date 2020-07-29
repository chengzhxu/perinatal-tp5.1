<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SendWxTemplateMsg.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-20 15:48
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\command;


use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\common\service\PermissionsService;
use app\doctor\model\SendModel;
use app\utils\Constant;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;


class SendWxTemplateMsg extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('doctor:sendWxTemplateMsg')
            ->addOption('userType', null, Option::VALUE_REQUIRED, '用户类型 0=医生端 1=孕妇端')
            ->setDescription('医生端 微信模板信息推送');
        // 设置参数

    }

    protected function execute(Input $input, Output $output)
    {
        trace('推送开始');

        $userType = $input->getOption('userType');


        if (!in_array($userType, [0, 1])) {
            $output->writeln('userType参数错误');
            return;
        }

        $this->send($userType);


        $output->writeln('推送成功');
    }

    private function send($userType)
    {
        $date = [
            'userType' => $userType,
        ];

        $pushTime = date('Y-m-d', time());
        $send = new SendModel();

        $count = 0;
        $startTime = time();

        if ($date['userType'] == 1) {
            $config = Weixin::getInstance()->queryCommon(
                't_wx_config',
                ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
                '*'
            );
            $weChat = new WechatUtilNew($config);
            $accessToken = $weChat->getAccessToken();
            $result = $send->selectSendConsumerList($pushTime);
            if (!empty($result)) {

                foreach ($result as $item => $value) {

                    // 检查该用户是否具有发送
                    $permissions = (new PermissionsService())->getUserPermissions(['consumerInfo.id' => $value['consumerId']]);

                    if ($value['tempId'] == Constant::VISIT_TEMPLATE) {
                        if ($permissions['visit_remind'] == 0) {
                            continue;
                        }
                        $templateMsg = json_decode($value['templateMsg'], true);
                        $templateMsg['keyword2'] =
                            str_replace('{keyword2}', $value['doctorRealName'], $templateMsg['keyword2']);
                        $templateMsg['keyword3'] =
                            str_replace('{keyword3}', $value['appointmentDate'] . ' ' .Constant::WEEK_ARRAY[date("w",strtotime($value['appointmentDate']))], $templateMsg['keyword3']);
                        $templateMsg['keyword1'] =
                            str_replace('{keyword1}', $value['remark'], $templateMsg['keyword1']);
                        $templateMsg['first'] =
                            str_replace('{first}', $value['consumerRealName'], $templateMsg['first']);
                    }

                    if ($value['tempId'] == Constant::WEIGHT_TEMPLATE) {

                        if ($permissions['track_weight_record'] == 0) {
                            continue;
                        }
                        $templateMsg = json_decode($value['templateMsg'], true);
                        $templateMsg['first'] =
                            str_replace('{first}', $value['consumerRealName'], $templateMsg['first']);
                        $templateMsg['keyword2'] =
                            str_replace('{keyword2}', $value['weightLastTime'], $templateMsg['keyword2']);
                        $templateMsg['keyword3'] =
                            str_replace('{keyword3}', $value['consumerRealName'], $templateMsg['keyword3']);
                    }

                    $param = $this->jsonTemplate($value['openid'], $templateMsg, $value['templateId']);
                    $fp = fsockopen('ssl://api.weixin.qq.com', 443, $error_code, $error_msg, 1);
                    if (!$fp) {
                        trace($fp);
                    }
                    stream_set_blocking($fp, 0);
                    $param = json_encode($param, JSON_UNESCAPED_UNICODE);
                    $http =
                        "POST /cgi-bin/message/template/send?access_token={$accessToken} HTTP/1.1\r\nHost: api.weixin.qq.com\r\nContent-type: application/x-www-form-urlencoded\r\nContent-Length: "
                        .strlen($param)."\r\nConnection:close\r\n\r\n$param\r\n\r\n";

                    fwrite($fp, $http);
                    fclose($fp);
                    $count++;
                    usleep(1000);
                }
            }

            $endTime = time();
            trace(date('Y-m-d H:i:s', time()).'：发送模板数量 = '.$count.' ；共耗时：'.($endTime - $startTime));
        }
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     ${DATE} ${TIME}
     * @param    * @param $openid
     * @param $tplId  微信模板id
     * @name  time
     * @param $openid 用户openid
     * @param $data
     * @param $url    点击跳转的url
     * @return array
     */
    private function jsonTemplate($openid, $data, $tplId)
    {
        $template = array(
            'touser'      => $openid,
            'template_id' => $tplId,
            //'url'         => $url,
            'data'        => $this->commonData($data),
        );

        return $template;
    }

    /**
     * 方法描述 重组拼数组
     *
     * @author   zhd
     * @date     2019-08-12 14:04:30
     * @param    * @param $rawDataArr
     * @name  time
     * @param $rawDataArr
     * @return array
     */
    private function commonData($rawDataArr)
    {
        $postData = [];
        foreach ($rawDataArr as $key => $value) {
            $rawDataArr[$key] = [
                $postData[$key]['value'] = $value,
                $postData[$key]['color'] = isset($rawDataArr['color']) ? $rawDataArr['color'] : '',
            ];
        }

        return $postData;
    }
}