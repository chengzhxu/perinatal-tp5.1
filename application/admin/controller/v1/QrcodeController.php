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
        $isPoster = isset($data['isPoster']) ? $data['isPoster'] : FALSE;

        if (empty($id) || empty($type)) {
            self::returnMsg(4400);
        }
        $weiXin = new Weixin();
        $res = [];
        $hospitalName = '';
        $table = '';
        $where = [];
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
                $table = 't_hospital_outpatient';
                $where = ['hospital_id' => $idTwo, 'outpatient_id' => $id, 'is_delete' => 0, 'op_status' => 0];
                $res = $weiXin->queryCommon(
                    't_hospital_outpatient',
                    $where,
                    'id,qr_code qrCode, qr_code_poster qrCodePoster'
                );
                $hospital = $weiXin->queryCommon('t_hospital', ['id' => $idTwo], 'name');
                if($hospital) $hospitalName = $hospital['name'];
                break;
        }
        if (!empty($res) && $res['qrCode'] != null) {
            if(array_key_exists('qrCodePoster', $res) && $isPoster) {
                if(!empty($res['qrCodePoster'])) {
                    self::returnMsg(200,['qrCode' => $res['qrCodePoster']]);
                }else{
                    //创建海报二维码
                    $qrCodePoster = $this->createPoster($res['qrCode'], $hospitalName, 665, 931);
                    if($table && $where) $weiXin->updateCommon($table, $where, ['qr_code_poster' => $qrCodePoster]);
                    self::returnMsg(200,['qrCode' => $qrCodePoster]);
                }
            }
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

        $returnQrCodeUrl = $url['msg'];
        $setData = [$qrcodVar => $url['msg']];
        if($isPoster && array_key_exists('qrCodePoster', $res) && empty($res['qrCodePoster'])){
            $returnQrCodeUrl = $this->createPoster($url['msg'], $hospitalName, 665, 931);
            $setData['qr_code_poster'] = $returnQrCodeUrl;
        }

        $obj->setData($setData);
        $result = $obj->updateInfo();
        if ($result) {
            self::returnMsg(200, ['qrCode' => $returnQrCodeUrl]);
        } else {
            self::returnMsg(222);
        }
    }
}