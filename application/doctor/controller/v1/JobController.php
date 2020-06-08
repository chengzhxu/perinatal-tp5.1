<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/6/3 14:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\logic\wechat\WechatUtilNew;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\utils\BaseUtil;
use app\utils\Constant;
use app\utils\Send;

class JobController
{

    use Send;
    /**
     * 方法描述 体重预警模板发送
     *
     * @author   zhd
     * @date     2020-06-03 14::27:30
     * @param
     * @name time
     */
    public function weightWarningTemplate()
    {

        $jObModel = new JobModel();
        $weightWarning = $jObModel->selectWeightWarningList();
        if (empty($weightWarning)) {
            trace('未查找到预警人群，任务结束');
            self::returnMsg(200, [], '未查找到预警人群，任务结束');
        }

        $outpatient = [];
        foreach ($weightWarning as $item => $value) {
            $outpatient[$value['attention_source']] = $value['countNum'];
        }

        $doctor = $jObModel->selectOutpatientDoctor(array_keys($outpatient));
        if (empty($doctor)) {
            trace('门诊医生为空，任务结束');
            self::returnMsg(200, [], '门诊医生为空，任务结束');
        }

        // 获取accessToken
        $weChatUtil = new WechatUtilNew();

        $intervention = new InterventionModel();
        $res = $intervention->queryDict(Constant::WX_TEMPLATE, Constant::INDICATORS_EXCEPTION);
        $template = $res['item_value'];

        foreach ($doctor as $item => $value) {

            $templateArray = json_decode($template, true);
            $templateArray['keyword2'] =
                str_replace('{keyword2}', $outpatient[$value['id']] . Constant::INDICATORS_EXCEPTION_INFO, $templateArray['keyword2']);

            $param = $this->jsonTemplate($value['openid'], $templateArray, $res['item_value1'], $res['item_value2']);

            // 发送消息
            $fp = fsockopen('api.weixin.qq.com', 80, $error_code, $error_msg, 1);
            if (!$fp) {
                trace($fp);
            }
            stream_set_blocking($fp, 0);
            $param = json_encode($param, JSON_UNESCAPED_UNICODE);

            $accessToken = $weChatUtil->getAccessToken();
            $http =
                "POST /cgi-bin/message/template/send?access_token={$accessToken} HTTP/1.1\r\nHost: api.weixin.qq.com\r\nContent-type: application/x-www-form-urlencoded\r\nContent-Length: "
                .strlen($param)."\r\nConnection:close\r\n\r\n$param\r\n\r\n";

            fwrite($fp, $http);
            fclose($fp);
        }

        self::returnMsg();
    }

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