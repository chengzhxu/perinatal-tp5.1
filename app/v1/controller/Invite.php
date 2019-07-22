<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/10 14:31
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 * @desc        SR邀请
 */

namespace app\v1\controller;

use think\Config;
use Qiniu\Auth;
use Qiniu\Storage\UploadManager;
use Qiniu\Processing\ImageUrlBuilder;
use app\common\logic\wechat\WeixinBase;

class Invite extends WeixinBase
{

    /**
     * 构造函数 -- 获取用户信息
     */
    public function __construct($token = '')
    {
        parent::__construct();
    }

    /**
     * SR邀请海报展示页面
     * */
    public function poster()
    {
        $this->redirectCenter();
        $this->redirect('/index.html#/invitegroup?openid=' . $this->userInfo['openid']);
    }

    /**
     * 获取SR邀请海报
     * */
    public function qrcodePoster()
    {
        // TODO ① 从数据字典表中获取背景图
        $posterInfo = model('Weixin')->queryDataDict('sr_invite_poster', 'sr_poster');
        if (empty($posterInfo) || $posterInfo['item_value'] == NULL || $posterInfo['item_value'] == '') { // 未查询到背景图
            http_response([], 70008, 404);
        }

        $srInfo = model('Weixin')->queryCommon('t_wx_sr_info', ['id' => $this->userInfo['id']], 'self_qr_image');
        if ($srInfo['self_qr_image'] == NULL) { // 没有邀请二维码图片链接，去生成
            // TODO ② SR邀请链接生成二维码图片且上传七牛云

            // SR 邀请消费者开卡的邀请链接url -- 带当前SR的id
            $finalUrl = Config::get('yly_memcard.invite_custom_url') . $this->userInfo['id'];

            /*$requestRes['listData']['memCardUrlInfo'] = 'http://www.sina.com';*/

            // 引入phpqrcode
            import('phpqrcode.phpqrcode', EXTEND_PATH);

            $outfileName = $this->userInfo['openid'] . time() . '.png'; // 文件名加时间戳，以防止上传七牛云后的缓存问题
            $outfilePath = config('view_replace_str')['__STATIC__'] . '/images/uploadqrcode/' . $outfileName;
            $QRcode      = new \QRcode();
            ob_start();
            $QRcode->png($finalUrl, $outfilePath, 'L', 4, 2);
            ob_end_clean();
            // 拼LOGO --START
            $logo = config('view_replace_str')['__STATIC__'] . '/images/sr_invite_custom_logo.jpg';//需要显示在二维码中的Logo图像
            $QR = $outfilePath;
            $QR = imagecreatefromstring ( file_get_contents ( $QR ) );
            $logo = imagecreatefromstring ( file_get_contents ( $logo ) );
            $QR_width = imagesx ( $QR );
            $QR_height = imagesy ( $QR );
            $logo_width = imagesx ( $logo );
            $logo_height = imagesy ( $logo );
            $logo_qr_width = $QR_width / 5;
            $scale = $logo_width / $logo_qr_width;
            $logo_qr_height = $logo_height / $scale;
            $from_width = ($QR_width - $logo_qr_width) / 2;
            imagecopyresampled ( $QR, $logo, $from_width, $from_width, 0, 0, $logo_qr_width, $logo_qr_height, $logo_width, $logo_height );
            imagepng ( $QR, $outfilePath );
            imagedestroy( $QR );
            // 拼LOGO --END

            // 上传七牛云
            $uploadRes = $this->img2QiNiu($outfilePath, $outfileName);

            $srInfo['self_qr_image'] = $uploadRes['url'];
        }

        // TODO ③ 通过七牛云拼接上述两张图片为最终的邀请海报，同时查询出该SR的入群暗号，返回
        $waterRes = $this->waterImgQiniu($posterInfo['item_value'], $srInfo['self_qr_image'], 83, 70);

        // 查询入群暗号
        $signal = model('Invite')->getSignal($this->userInfo['id']);
        if (empty($signal) || $signal['joinanhao'] == NULL) {
            http_response(['getSignal' => FALSE], 70006, 500); // 获取入群暗号失败
        }

        http_response([
            'posterUrl' => $waterRes,
            'signal'    => $signal['joinanhao']
        ]);

    }

    /**
     * 图片上传至七牛云
     * @param $imgPath [string] 待上传文件的本地路径
     * @param $fileName [string] 待上传文件在七牛云的文件名
     * @param $isOverride [int] 覆盖上传（1）or 全新上传（0） TODO 需配合七牛云CDN刷新api使用，暂未完成
     * */
    public function img2QiNiu($imgPath, $fileName, $isOverride = 0)
    {
        $authObj = new Auth(Config::get('yly_qiniu.accessKey'), Config::get('yly_qiniu.secretKey'));
        if ($isOverride == 0) { // 全新上传
            $upToken = $authObj->uploadToken(Config::get('yly_qiniu.bucket'));
        } else { // 覆盖上传
            $upToken = $authObj->uploadToken(Config::get('yly_qiniu.bucket'), $fileName);
        }
        // 构建 UploadManager 对象
        $uploadMgr = new UploadManager();
        list($ret, $err) = $uploadMgr->putFile($upToken, $fileName, $imgPath);
        if ($err !== NULL) { // 上传失败
            $this->img2QiNiu($imgPath, $fileName, 1); // 二次上传
            http_response($err, 70006, 500);
        } else {
            $ret['url'] = Config::get('yly_qiniu.file_host') . $ret['key']; // 全路径图片url
            model('Weixin')->updateCommon('t_wx_sr_info', ['id' => $this->userInfo['id']], ['self_qr_image' => $ret['url']]); // 邀请二维码url入库

            return $ret; // array('hash' => 哈希值, 'key' => 文件名)
        }
    }

    /*
     * 使用七牛云合成图片
     * */
    public function waterImgQiniu($url, $waterImg, $dx, $dy, $dissolve = 100, $gravity = 'SouthEast')
    {
        $waterObj = new ImageUrlBuilder();
        $url      = $waterObj->waterImg($url, $waterImg, $dissolve, $gravity, $dx, $dy, 3);

        return $url;
    }
}