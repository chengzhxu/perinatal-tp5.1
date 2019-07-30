<?php
/**
 * Author: sen
 * CreateTime: 2019/7/29 19:14
 */


namespace app\admin\controller\v1;


use app\admin\model\QrcodeModel;
use app\utils\QrCodeUtil;
use app\utils\Send;
use think\Controller;
use think\Request;

class QrcodeController extends Controller
{
    use QrCodeUtil;
    use Send;

    /**
     * @param Request $request
     * @return \think\response\Json
     * @throws \Exception
     */
    public function patch(Request $request)
    {
        $id = $request->patch('id');
        //type : 1 :医生招募患者二维码 2：医院招募医生二维码 3：医院招募患者二维码
        $type = $request->patch('type');
        if (empty($id) || empty($type)) {
            return self::returnMsg(4400);
        }

        $obj = new QrcodeModel();
        switch ($type) {
            //医生招募患者二维码
            case 1:
                $sceneVal = 'qrscane_doctor_' . $id;
                $table = 't_wx_doctor_info';
                $qrcodVar = 'invite_consumer_qr_image';
                break;
            //医院招募医生二维码
            case 2:
                $sceneVal = 'qrscane_hospital_' . $id;
                $table = 't_hospital';
                $qrcodVar = 'qrcode_doctor_url';
                break;
            //医院招募患者二维码
            case 3:
                $sceneVal = 'qrscane_hospital_' . $id;
                $table = 't_hospital';
                $qrcodVar = 'qrcode_consumer_url';
                break;
            default:
        }
        if (empty($sceneVal)) {
            return self::returnMsg(4400);
        }
        $UrlResult = $this->createParamTempQRCode($sceneVal, 0);
        $UrlResult = json_decode($UrlResult, true);
        $url = $this->createQrcode($UrlResult['qrcode_url']);

        $obj->setTable($table);
        $obj->setWhere(['id' => $id, 'is_delete' => 0]);
        $obj->setData([$qrcodVar => $url['msg']]);
        $result = $obj->updateInfo();
        if ($result) {
            return self::returnMsg(200);
        } else {
            return self::returnMsg(222);
        }

    }
}