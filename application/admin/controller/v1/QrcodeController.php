<?php
/**
 * Author: sen
 * CreateTime: 2019/7/29 19:14
 */


namespace app\admin\controller\v1;


use app\utils\Constant;
use app\utils\QrCodeUtil;
use think\Controller;
use think\Request;

class QrcodeController extends Controller
{
    use QrCodeUtil;

    public function patch(Request $request)
    {
        $id = $request->patch('id');
        //type : 1 :医生招募患者二维码 2：医院招募医生二维码 3：医院招募患者二维码
        $type = $request->patch('type');
        switch ($type) {
            case 1:
                $sceneVal = 'qrscane_doctor_' . $id;
                break;
            case 2:
                $sceneVal = 'qrscane_hospital_' . $id;
                break;
            case 3:
                $sceneVal = 'qrscane_hospital_' . $id;
                break;
            default:
        }
        $UrlResult = $this->createParamTempQRCode($sceneVal, 0);
        $UrlResult = json_decode($UrlResult, true);
        $data = $this->createQrcode($UrlResult['qrcode_url']);
    }
}