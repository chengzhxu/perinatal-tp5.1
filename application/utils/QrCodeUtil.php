<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/29 19:47
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


trait QrCodeUtil
{

    /**
     * 方法描述 生成带参数的永久二维码
     *
     * @author   zhd
     * @date     2019-07-29 19:47:30
     * @param    * @param $sceneVal
     * @param     $obj
     * @param int $isNum
     * @name      time
     * @param     $sceneVal 场景值
     * @param     $obj 目标对象
     * @param int $isNum 场景值是否是数字
     * @return string
     */
    public function createParamTempQRCode($sceneVal,$obj,$isNum = 0)
    {
        // 组装二维码场景值
        if ($isNum == 0) { // 字符串场景值
            $paramData = sprintf(Constant::STR_SCENE,$sceneVal);
        } else { // 数字场景值
            $paramData = sprintf(Constant::ID_SCENE,$sceneVal);
        }
        // 0 生成要求医生的二维码 ，否则为生成妈妈二维码
        if ($obj == 0) {
            $wechat = new \app\common\logic\wechat\WechatUtilNew();
        } else {
            //TODO 医院
        }

        $access_token = $wechat->getAccessToken(); // 获取消费者公众号的基础access_token
        $url = sprintf(\app\utils\WxUrlConstant::CREATE_QRCODE,$access_token);
        $qrcodeRes=json_decode(curlPost($url,$paramData));//获取ticket
        $qrUrl=sprintf(\app\utils\WxUrlConstant::SHOW_QRCODE,$qrcodeRes->ticket);
        return json_encode(array('qrcode_url' => $qrUrl));
    }

}