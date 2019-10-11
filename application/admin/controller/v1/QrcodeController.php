<?php
/**
 * Author: sen
 * CreateTime: 2019/7/29 19:14
 */


namespace app\admin\controller\v1;


use app\admin\model\QrcodeModel;
use app\common\model\Weixin;
use app\utils\QrCodeUtil;
use app\utils\Send;
use think\Controller;
use think\Request;

/**
 * Class QrcodeController
 *
 * @datetime    2019/8/20 14:56
 * @description : 二维码
 * @package     app\admin\controller\v1
 */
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

        $data = $request ->param();
        $id = $data['id'];
        $idTwo = isset($data['idTwo']) ? $data['idTwo'] : null;
        //type : 1 :医生招募患者二维码 2：医院招募医生二维码 3：医院招募患者二维码 4：门诊招募患者二维码
        $type = $data['type'];

        if (empty($id) || empty($type)) {
            self::returnMsg(4400);
        }
        $weiXin = new Weixin();
        $res = [];
        switch ($type) {
            case 1:
                $res = $weiXin->queryCommon(
                    't_wx_doctor_info',
                    ['id' => $id, 'is_delete' => 0],
                    'invite_consumer_qr_image qrCode'
                );
                break;
            case 2:
                $res = $weiXin->queryCommon(
                    't_hospital',
                    ['id' => $id, 'is_delete' => 0],
                    'qrcode_doctor_url qrCode'
                );
                break;

            case 3:
                $res = $weiXin->queryCommon(
                    't_hospital',
                    ['id' => $id, 'is_delete' => 0],
                    'qrcode_consumer_url qrCode'
                );
                break;

            case 4:
                $res = $weiXin->queryCommon(
                    't_hospital_outpatient',
                    ['hospital_id' => $idTwo, 'outpatient_id' => $id, 'is_delete' => 0, 'op_status' => 0],
                    'id,qr_code qrCode'
                );
                break;
        }
        if (!empty($res) && $res['qrCode'] != null) {
            self::returnMsg(200,['qrCode' => $res['qrCode']]);
        }
        if ($type == 4 && ((!empty($res) && isset($res['id']) && $res['id'] == null) || empty($res))) {
            self::returnMsg(7001, [], '门诊与医院未绑定');
        }
        $obj = new QrcodeModel();
        switch ($type) {
            //医生招募患者二维码
            case 1:
                $sceneVal = 'doctor_'.$id;
                $table = 't_wx_doctor_info';
                $qrcodVar = 'invite_consumer_qr_image';
                break;
            //医院招募医生二维码
            case 2:
                $sceneVal = 'hospital_'.$id;
                $table = 't_hospital';
                $qrcodVar = 'qrcode_doctor_url';
                break;
            //医院招募患者二维码
            case 3:
                $sceneVal = 'hospital_'.$id;
                $table = 't_hospital';
                $qrcodVar = 'qrcode_consumer_url';
                break;

            //门诊招募患者二维码
            case 4:
                $sceneVal = 'outpatient_'.$res['id'];
                $table = 't_hospital_outpatient';
                $qrcodVar = 'qr_code';
                break;
            default:
        }

        $urlResult = $this->createParamTempQRCode($sceneVal, $type);
        $urlResult = json_decode($urlResult, true);
        $url = $this->createQrcode($urlResult['qrcode_url']);

        $obj->setTable($table);
        if ($type == 4) {
            $obj->setWhere(['hospital_id' => $idTwo, 'outpatient_id' => $id, 'is_delete' => 0]);
        } else {
            $obj->setWhere(['id' => $id, 'is_delete' => 0]);
        }
        $obj->setData([$qrcodVar => $url['msg']]);
        $result = $obj->updateInfo();
        if ($result) {
            self::returnMsg(200, ['qrCode' => $url['msg']]);
        } else {
            self::returnMsg(222);
        }
    }
}