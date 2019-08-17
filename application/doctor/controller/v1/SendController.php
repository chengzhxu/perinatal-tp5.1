<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/11 16:49
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\logic\wechat\WechatUtilNew;
use app\doctor\model\SendModel;
use app\utils\Constant;

/**
 * Class SendController
 * 描述：发送微信模板消息
 *
 * @package app\doctor\controller\v1
 */
class SendController
{

    public function sendWxTemplateMsg()
    {
        $date = [
            'userType' => input('userType'),
        ];

        $pushTime = date('Y-m-d', time());
        $send = new SendModel();

        $count = 0;
        $startTime = time();
        if ($date['userType'] == 1) {
            $config = model('Weixin')->queryCommon(
                't_wx_config',
                ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
                '*'
            );
            $weChat = new WechatUtilNew($config);
            $accessToken = $weChat->getAccessToken();
            $result = $send->selectSendConsumerList($pushTime);
            if (!empty($result)) {
                foreach ($result as $item => $value) {
                    if ($value['tempId'] == Constant::VISIT_TEMPLATE) {
                        $templateMsg = json_decode($value['templateMsg'], true);
                        $templateMsg['keyword2'] =
                            str_replace('{keyword2}', $value['keyword2'], $templateMsg['keyword2']);
                        $templateMsg['keyword3'] =
                            str_replace('{keyword3}', $value['keyword3'], $templateMsg['keyword3']);
                    }

                    $param = $this->jsonTemplate($value['openid'], $templateMsg, $value['templateId'], "www.baidu.com");
                    $fp = fsockopen('api.weixin.qq.com', 80, $error_code, $error_msg, 1);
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
            trace(date('Y-m-d H:i:s', time()).'：发送模板数量 = '.$count.' ；共耗时：'.($startTime - $endTime));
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
    private function jsonTemplate($openid, $data, $tplId, $url)
    {
        $template = array(
            'touser'      => $openid,
            'template_id' => $tplId,
            'url'         => $url,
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