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


use app\common\logic\wechat\WechatUtilNew;
use Qiniu\Auth;
use Qiniu\Storage\UploadManager;
use think\Log;

trait QrCodeUtil
{
    /**
     * 方法描述 生成带参数的永久二维码
     *
     * @param    * @param $sceneVal
     * @param     $obj
     * @param int $isNum
     * @name      time
     * @param     $sceneVal 场景值
     * @param     $obj 目标对象
     * @param int $isNum 场景值是否是数字
     * @return string
     * @author   zhd
     * @date     2019-07-29 19:47:30
     */
    public function createParamTempQRCode($sceneVal, $obj, $isNum = 0)
    {
        // 组装二维码场景值
        if ($isNum == 0) { // 字符串场景值
            $paramData = sprintf(Constant::STR_SCENE, $sceneVal);
        } else { // 数字场景值
            $paramData = sprintf(Constant::ID_SCENE, $sceneVal);
        }

        // 0 生成要求医生的二维码 ，否则为生成妈妈二维码
        if ($obj == 0) {
            $wechat = new WechatUtilNew();
        } else {
            //TODO 医院
        }

        $access_token = $wechat->getAccessToken(); // 获取消费者公众号的基础access_token
        $url = sprintf(\app\utils\WxUrlConstant::CREATE_QRCODE, $access_token);
        $qrcodeRes = json_decode(curlPost($url, $paramData));//获取ticket
        $qrUrl = sprintf(\app\utils\WxUrlConstant::SHOW_QRCODE, $qrcodeRes->ticket);
        return json_encode(array('qrcode_url' => $qrUrl));
    }

    /**
     * 方法描述 : 获取二维码信息
     *
     * @param $rowData
     * @return array
     * @throws \Exception
     * @author   hyz
     * @datetime ${DATE} ${TIME}
     *
     */
    private function createQrcode($url)
    {
        $map = [];
        $map["code"] = 400;
        $map["msg"] = "参数有误";

        $rawDataArr = $rowData;
        if (empty($rawDataArr) || !$rawDataArr['sendType'] || !$rawDataArr['paramData']) {

            return $map;
        }

        // 实例化微信类
        $Obj = ($rawDataArr['sendType'] == 1) ? 'app\common\logic\wechat\WechatUtil' : 'app\common\logic\wechat\WechatUtilConsumer'; // 可变类名必须为全路径
        $wechatObj = new $Obj;
        $access_token = $wechatObj->getAccessToken(); // 获取公众号的基础access_token
        $url = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token=" . $access_token;

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ LOG:GetTicket1 ][ " . __METHOD__ . " ]" . "url::" . $url . ",paramData:" . json_encode($rawDataArr['paramData']), 'log');

        $wxresult = $wechatObj->httpPost($url, json_encode($rawDataArr['paramData']));

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ LOG:GetTicket2 ][ " . __METHOD__ . " ]" . "ticket信息:" . $wxresult, 'log');
        //return $map;
        $qrcodeRes = json_decode($wxresult, true);//获取ticket

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ LOG:GetTicket3 ][ " . __METHOD__ . " ]" . "ticket信息:" . json_encode($qrcodeRes), 'log');

        if (!isset($qrcodeRes['url']) || $qrcodeRes['url'] == '') {
            $map["msg"] = "生成公众号的带参二维码失败";
            return $map;
        }

        // 二维码信息
        $url = "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=" . $qrcodeRes['ticket'];
        $map["code"] = 200;
        $map["msg"] = $url;
        // 上传骑牛云 并移除当前图片信息
        // 合成图片
        $logo = config('view_replace_str')['__STATIC__'] . '/images/101_logo.png';
        $poster_local = thumb($url, $logo, 430, 430);

        $name = explode('/', $poster_local);
        // 七牛云上传
        $res = $this->upload($poster_local, array_pop($name));

        $map["msg"] = $res;
        return $map;
    }

    private function scanParam($sendType, $scene_str)
    {
        $map = [
            "sendType" => $sendType,
            "paramData" => [
                "action_name" => "QR_LIMIT_STR_SCENE",
                "action_info" => [
                    "scene" => [
                        "scene_str" => $scene_str
                    ]
                ]
            ]
        ];

        return $map;
    }

    private function upload($fileRoutPath, $fileName)
    {
        // $file = request()->file('tmp_name');
        // $fileData = $file->getInfo();
        // $fileName = $fileData['name'];
        // $fileRoutPath = ROOT_PATH . 'public' . DS . 'uploads' . DS . 'smsfiles' . DS . date('Ymd');
        // $file->move($fileRoutPath, $fileName);
        // 七牛配置信息
        $conf = config('qiniuyun_config');

        // 构建鉴权对象
        $auth = new Auth($conf['accessKey'], $conf['secretKey']);
        // 生成上传需要的token
        $token = $auth->uploadToken($conf['qiNiuYunBucket']);

        // 初始化UploadManager类
        $uploadMgr = new UploadManager();
        $res = $uploadMgr->putFile($token, time() . $fileName, $fileRoutPath);

        return $conf["filehost"] . $res[0]["key"];
    }

}