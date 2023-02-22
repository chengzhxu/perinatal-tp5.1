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
use app\common\repo\PermissionsRepo;
use app\common\service\MessageService;
use app\consumer\service\PushControlService;
use app\doctor\model\SendModel;
use app\utils\BaseUtil;
use app\utils\Constant;
use think\facade\Log;

ini_set('memory_limit', '8192M');

class SendWxTemplateMsg
{
    /*protected function configure()
    {
        // 指令配置
        $this->setName('doctor:sendWxTemplateMsg')
            ->addOption('userType', null, Option::VALUE_REQUIRED, '用户类型 0=医生端 1=孕妇端')
            ->setDescription('医生端 微信模板信息推送');
        // 设置参数

    }*/

    protected function execute($userType)
    {
        trace('推送开始');

        // $userType = $input->getOption('userType');

        if ( !in_array($userType, [0, 1])) {
            // $output->writeln('userType参数错误');
            return;
        }

        $this->send($userType);

        // $output->writeln('推送成功');
        return;
    }

    public function send($userType)
    {
        set_time_limit(0);
        $date = [
            'userType' => $userType,
        ];

        $pushTime = date('Y-m-d', time());
        $send     = new SendModel();

        $count     = 0;
        $startTime = time();

        if ($date['userType'] == 1) {
//            $config      = Weixin::getInstance()->queryCommon(
//                't_wx_config',
//                ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
//                '*'
//            );
//            $weChat      = new WechatUtilNew($config);
//            $accessToken = $weChat->getAccessToken();
            $result = $send->selectSendConsumerList($pushTime);
            if ( !empty($result)) {

                $idList = [];
                foreach ($result as $item => $value) {
                    if ( !in_array($value['consumerId'], $idList)) {
                        array_push($idList, $value['consumerId']);
                    }
                }
                $permissionsList = PermissionsRepo::getUserPermissions($idList, ['visit_remind', 'track_weight_record', 'pregnancy_news']);
                $userList        = [];
                foreach ($permissionsList as $item => $value) {
                    $userList[$value['consumerId']][$value['modelCode']] = $value['modelCode'];
                }

                //用户推送开关控制（关闭的用户）
                $controlPushRes   = (new PushControlService())->getControlConsumer(['weight', 'health']);
                $weightControlRes = !empty($controlPushRes['weight']) ? $controlPushRes['weight'] : [];     //体重
                $healthControlRes = !empty($controlPushRes['health']) ? $controlPushRes['health'] : [];     //健康指导

                foreach ($result as $item => $value) {

                    // 检查该用户是否具有发送
                    // $permissions = (new PermissionsService())->getUserPermissions(['consumerInfo.id' => $value['consumerId']]);
                    $message = Constant::TEMPLATE_MAPPER_TITLE[$value['tempId']];

                    if ($value['tempId'] == Constant::VISIT_TEMPLATE) {
                        if ( !isset($userList[$value['consumerId']]['visit_remind'])) {
                            continue;
                        }
                        $templateMsg             = json_decode($value['templateMsg'], TRUE);
                        $templateMsg['keyword2'] =
                            str_replace('{keyword2}', $value['doctorRealName'], $templateMsg['keyword2']);
                        $templateMsg['keyword3'] =
                            str_replace('{keyword3}', $value['appointmentDate'] . ' ' . Constant::WEEK_ARRAY[date("w", strtotime($value['appointmentDate']))], $templateMsg['keyword3']);
                        $templateMsg['keyword1'] =
                            str_replace('{keyword1}', $value['remark'], $templateMsg['keyword1']);
                        $templateMsg['first']    =
                            str_replace('{first}', $value['consumerRealName'], $templateMsg['first']);

                        $message['content'] = sprintf($message['content'], $templateMsg['keyword3']);
                    }

                    if ($value['tempId'] == Constant::WEIGHT_TEMPLATE) {

                        if ( !isset($userList[$value['consumerId']]['track_weight_record'])) continue;
                        if (in_array($value['consumerId'], $weightControlRes)) continue;

                        $templateMsg             = json_decode($value['templateMsg'], TRUE);
                        $templateMsg['first']    =
                            str_replace('{first}', $value['consumerRealName'], $templateMsg['first']);
                        $templateMsg['keyword2'] =
                            str_replace('{keyword2}', $value['weightLastTime'], $templateMsg['keyword2']);
                        $templateMsg['keyword3'] =
                            str_replace('{keyword3}', $value['consumerRealName'], $templateMsg['keyword3']);
                    }

                    if ($value['tempId'] == Constant::AUTO_VISIT_TEMPLATE && $value['pushText'] != '') {
                        if ( !isset($userList[$value['consumerId']]['pregnancy_news'])) continue;
                        if (in_array($value['consumerId'], $healthControlRes)) continue;
                        if ($value['pushGroupLabel'] && $value['pushGroupLabel'] != "all" && $value['groupLabel'] != $value['pushGroupLabel']) continue;

                        $templateMsg = json_decode($value['templateMsg'], TRUE);
//                        $templateMsg['keyword1'] =
//                            str_replace('{keyword1}', '孕期健康指导提醒', $templateMsg['keyword1']);
                        $groupLabelStr           = !empty(Constant::GROUP_LIST[$value['pushGroupLabel']])
                            ? "您属于" . Constant::GROUP_LIST[$value['pushGroupLabel']] . "人群" : "";
                        $templateMsg['first']    =
                            str_replace('{first}', $groupLabelStr, $templateMsg['first']);
                        $templateMsg['keyword1'] =
                            str_replace('{keyword1}', sprintf(Constant::CUSTOM_WEEK_DAY, $value['weekNum'], $value['dayNum']), $templateMsg['keyword1']);
                        $templateMsg['keyword2'] =
                            str_replace('{keyword2}', $value['pushText'], $templateMsg['keyword2']);
//                        $templateMsg['remark']   =
//                            str_replace('{remark}', $value['pushText'], $templateMsg['remark']);

//                        $message['content'] = sprintf($message['content'], $templateMsg['remark']);
                        $message['content'] = sprintf($message['content'], $value['pushText']);
                    }

                    if (isset($templateMsg)) {

                        BaseUtil::sendInterventionInfo($templateMsg, $value['openid'], 1, $value['tempId'], $value['consumerId']);
//                        $param = $this->jsonTemplate($value['openid'], $templateMsg, $value['templateId']);
//
//                        $return = httpRequest(sprintf(\app\utils\WxUrlConstant::SEND_TEMPLATE_MESSAGE, $accessToken), 'POST', json_encode($param));
//                        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "accessToken:" . $accessToken . ";param:" . json_encode($param) . ";return:" . $return, 'log');
                        $count++;

                        MessageService::insertMessageCenter($value['consumerId'], $value['tempId'], $message['title'], $message['content']);
                    }
                }
            }

            $endTime = time();
            trace(date('Y-m-d H:i:s', time()) . '：发送模板数量 = ' . $count . ' ；共耗时：' . ($endTime - $startTime));
        }
    }

    /**
     * 方法描述
     *
     * @param    * @param $openid
     * @param $tplId  微信模板id
     * @name  time
     * @param $openid 用户openid
     * @param $data
     * @param $url    点击跳转的url
     * @return array
     * @author   zhd
     * @date     ${DATE} ${TIME}
     */
    private function jsonTemplate($openid, $data, $tplId)
    {
        $template = [
            'touser'      => $openid,
            'template_id' => $tplId,
            //'url'         => $url,
            'data'        => $this->commonData($data),
        ];

        return $template;
    }

    /**
     * 方法描述 重组拼数组
     *
     * @param    * @param $rawDataArr
     * @name  time
     * @param $rawDataArr
     * @return array
     * @author   zhd
     * @date     2019-08-12 14:04:30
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