<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/9 17:18
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


use common\SignatureHelper;
use think\Request;

class SendSmsUtil
{

    public function __construct()
    {
        //$this->request         = $request;
        $this->accessKeyId     = config('oss_sms_config.accessKeyId');
        $this->accessKeySecret = config('oss_sms_config.accessKeySecret');
        $this->SignName        = config('oss_sms_config.SignName');
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     ${DATE} ${TIME}
     * @param    * @param $mobile
     * @param        $templateCode
     * @param string $templateParam
     * @param string $accessKeyId
     * @param string $accessKeySecret
     * @param string $signName
     * @param bool   $security
     * @name         time
     * @param        $mobile
     * @param        $templateCode
     * @param string $templateParam
     * @param string $accessKeyId
     * @param string $accessKeySecret
     * @param string $signName
     * @param bool   $security
     * @return mixed
     */
    public function sendSms($mobile,$templateCode , $templateParam = '', $accessKeyId = '', $accessKeySecret = '', $signName = '', $security = TRUE)
    {
        $params = array();

        if (!$accessKeyId) {
            $accessKeyId = $this->accessKeyId;
        }

        if (!$accessKeySecret) {
            $accessKeySecret = $this->accessKeySecret;
        }

        if (!$signName) {
            $signName = $this->SignName;
        }

        if ($templateParam) {
            $params["TemplateParam"] = $templateParam;
        }

        $params["PhoneNumbers"] = $mobile;
        $params["SignName"]     = $signName;
        $params["TemplateCode"] = $templateCode;

        if (!empty($params["TemplateParam"]) && is_array($params["TemplateParam"])) {
            $params["TemplateParam"] = json_encode($params["TemplateParam"], JSON_UNESCAPED_UNICODE);
        }

        $param_date = array_merge($params, array(
            "RegionId" => "cn-shanghai",
            "Action" => "SendSms",
            "Version" => "2017-05-25",
        ));

        $helper = new SignatureHelper();

        $content = $helper->request($accessKeyId, $accessKeySecret, Constant::OSS_SMS_SEND_URL, $param_date, $security);

        return $content;
    }

}