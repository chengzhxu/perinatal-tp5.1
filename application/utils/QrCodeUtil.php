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
     * @param     $obj      目标对象
     * @param int $isNum    场景值是否是数字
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

        // 2 招募医生 其他 1 3现在是招募患者
        if ($obj == 2) {
            $config =
                model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => 'perinatal', 'is_delete' => 0], '*');
            $wechat = new WechatUtilNew($config);
            $access_token = $wechat->getAccessToken(); // 获取消费者公众号的基础access_token
        } else {
            $config = model('Weixin')->queryCommon(
                't_wx_config',
                ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
                '*'
            );
            $wechat = new WechatUtilNew($config);
            $access_token = $wechat->getAccessToken(); // 获取消费者公众号的基础access_token
        }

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
    public function createQrcode($url)
    {
        // 上传骑牛云 并移除当前图片信息
        // 合成图片
        $logo = config('view_replace_str')['__STATIC__'].'/images/wc_logo2.jpg';
        $poster_local = $this->thumb($url, $logo, 430, 430);
        $name = explode('/', $poster_local);
        // 七牛云上传
        $res = $this->upload($poster_local, array_pop($name));

        $map["msg"] = $res;
        return $map;
    }

    /**
     * 生成海报
    */
    public function createPoster($url, $hospitalName, $width = 600, $height = 900){
        $bgImg = config('view_replace_str')['__STATIC__'].'/images/bgi_qr_code.png';

        if(mb_strlen($hospitalName) > 14){
            $fStr = mb_substr($hospitalName, 0, 14);
            $tStr = mb_substr($hospitalName, 14 - mb_strlen($hospitalName));
            if(mb_strlen($tStr) > 14) {
                $tStr = mb_substr($fStr, 0, 13) . '...';
            }
            $hospitalName = $fStr . "\n" . $tStr;
        }
        $fontSize = 27;

        $parameter = [
            'masterImg' => [
                'thumb'  => $bgImg,
                'left'   => 0,
                'top'    => 0,
                'width'  => $width,
                'height' => $height
            ],
            'useInfo'   => [
                'text'   => $hospitalName,
                'left'   => 0,
                'top'    => 815,
                'size'   => $fontSize,
                'width'  => $width,
                'height' => 50,
                'color'  => '#FFFFFF'
            ],
            'qrcode'    => [
                'thumb'  => $url,
                'left'   => 132,
                'top'    => 374,
                'width'  => 401,
                'height' => 401
            ],
            'time'      => time()
        ];
        $poster_file = (new ImageUtil())->createPregnantWeightPosters($parameter);

        $name = explode('/', $poster_file);
        // 七牛云上传
        return $this->upload($poster_file, array_pop($name));
    }

    /**
     * @param $fileRoutPath
     * @param $fileName
     * @return string
     * @throws \Exception
     */
    private function upload($fileRoutPath, $fileName)
    {
        // $file = request()->file('tmp_name');
        // $fileData = $file->getInfo();
        // $fileName = $fileData['name'];
        // $fileRoutPath = ROOT_PATH . 'public' . DS . 'uploads' . DS . 'smsfiles' . DS . date('Ymd');
        // $file->move($fileRoutPath, $fileName);
        // 七牛配置信息
        $conf = config('app.qiniuyun_config');
        // 构建鉴权对象
        $auth = new Auth($conf['accessKey'], $conf['secretKey']);

        // 生成上传需要的token
        $token = $auth->uploadToken($conf['qiNiuYunBucket']);

        // 初始化UploadManager类
        $uploadMgr = new UploadManager();
        $res = $uploadMgr->putFile($token, time().$fileName, $fileRoutPath);

        return $conf["filehost"].$res[0]["key"];
    }

    /*
    * 用于对图片进行缩放（可带logo）
    */
    public function thumb($filename, $logopath = '', $width = 255, $height = 255)
    {
        if ($logopath !== '') {
            $QR = imagecreatefromstring(file_get_contents($filename));        //目标图象连接资源。
            $logo = imagecreatefromstring(file_get_contents($logopath));    //源图象连接资源。
            $QR_width = imagesx($QR);            //二维码图片宽度
            $QR_height = imagesy($QR);            //二维码图片高度
            $logo_width = imagesx($logo);        //logo图片宽度
            $logo_height = imagesy($logo);        //logo图片高度
            $logo_qr_width = $QR_width / 4;    //组合之后logo的宽度(占二维码的1/5)
            $scale = $logo_width / $logo_qr_width;    //logo的宽度缩放比(本身宽度/组合后的宽度)
            $logo_qr_height = $logo_height / $scale;  //组合之后logo的高度
            $from_width = ($QR_width - $logo_qr_width) / 2;   //组合之后logo左上角所在坐标点

            //重新组合图片并调整大小
            /*
             *	imagecopyresampled() 将一幅图像(源图象)中的一块正方形区域拷贝到另一个图像中
             */
            imagecopyresampled(
                $QR,
                $logo,
                $from_width,
                $from_width,
                0,
                0,
                $logo_qr_width,
                $logo_qr_height,
                $logo_width,
                $logo_height
            );
            //输出图片
            $imgArr = explode('=', $filename);
            //$logoQRPath = '.'.config('view_replace_str')['__STATIC__'].'/images/uploadqrcode/'.end($imgArr).'.jpg';
            if (!is_dir(config('view_replace_str')['__STATIC__'].'/images/uploadqrcode')) {
                mkdir(config('view_replace_str')['__STATIC__'].'/images/uploadqrcode');
            }
            $logoQRPath = config('view_replace_str')['__STATIC__'].'/images/uploadqrcode/'.end($imgArr).'.jpg';
            imagejpeg($QR, $logoQRPath);
            imagedestroy($QR);
            imagedestroy($logo);

            //获取原图像$filename的宽度$width_orig和高度$height_orig
            list($width_orig, $height_orig, $dst_type) = getimagesize($logoQRPath);
            $sourceFile = $logoQRPath;
        } else {
            //获取原图像$filename的宽度$width_orig和高度$height_orig
            list($width_orig, $height_orig, $dst_type) = getimagesize($filename);
            $sourceFile = $filename;
        }


        //根据参数$width和$height值，换算出等比例缩放的高度和宽度
        if ($width && ($width_orig < $height_orig)) {
            $width = ($height / $height_orig) * $width_orig;
        } else {
            $height = ($width / $width_orig) * $height_orig;
        }

        //将原图缩放到这个新创建的图片资源中
        $image_p = imagecreatetruecolor($width, $height);
        //获取原图的图像资源
        switch ($dst_type) {
            case 1://GIF
                $funName = 'imagecreatefromgif';
                $outFunName = 'imagegif';
                break;
            case 2://JPG
                $funName = 'imagecreatefromjpeg';
                $outFunName = 'imagejpeg';
                break;
            case 3://PNG
                $funName = 'imagecreatefrompng';
                $outFunName = 'imagepng';
                break;
            default:
                break;
        }
        $image = $funName($sourceFile);

        //使用imagecopyresampled()函数进行缩放设置
        imagecopyresampled($image_p, $image, 0, 0, 0, 0, $width, $height, $width_orig, $height_orig);

        //将缩放后的图片$image_p保存，100(质量最佳，文件最大)
        $imgArr = explode('=', $filename);
        //$path = '.'.config('view_replace_str')['__STATIC__'].'/images/uploadqrcode/'.end($imgArr).'.jpg';
        $path = config('view_replace_str')['__STATIC__'].'/images/uploadqrcode/'.end($imgArr).'.jpg';
        //header('Content-Type: image/jpeg');
        $outFunName($image_p, $path);

        imagedestroy($image_p);
        imagedestroy($image);
        return $path;
    }

}