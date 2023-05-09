<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * 医生个人中心
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/27 16:09
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\admin\model\DocInfoModel;
use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\DictService;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\QrCodeUtil;
use think\Request;

class MyController extends UserInfoController
{
    use QrCodeUtil;

    /**
     * 方法描述 获取医生个人信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-01 15:52:30
     */
    public function getDoctorUserInfo()
    {
        /** 检查用户当前状态 */
        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(5003);
        }

        if ($this->userInfo['invite_consumer_qr_image'] == NULL) {
            $this->myQrCode();
        }
        //$this->checkStatus($this->userInfo['verify_status']);
        $res             = model('MyModel')->selectUserInfo($this->userInfo['id']);
        $res['doctorId'] = $this->userInfo['id'];

        if (isset($res[0])) {
            if (empty($res[0]['headImgUrl'])) $res[0]['headImgUrl'] = Constant::DOCTOR_CHAT_HEAD_IMAGE;
            $res[0]['doctorId'] = $this->userInfo['id'];
            if ($this->checkMobile($res[0]['mobile'])) $res[0]['mobile'] = CommonUtil::hideMobile($res[0]['mobile']);
        }

        self::returnMsg(200, $res);
    }

    /**
     * 方法描述 查询医生邀请患者二维码(如没有二维码则生成后返回)
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-03 13:03:30
     */
    private function myQrCode()
    {

        // 查询是否存在已生成的二维码
        $scene     = Constant::DOCTOR_QR_CODE . $this->userInfo['id'];
        $urlResult = $this->createParamTempQRCode($scene, 1);
        $urlResult = json_decode($urlResult, TRUE);
        $url       = $this->createQrcode($urlResult['qrcode_url']);
        trace($url);
        model('Weixin')->updateCommon(
            't_wx_doctor_info',
            ['id' => $this->userInfo['id'], 'is_delete' => 0],
            ['invite_consumer_qr_image' => $url['msg']]
        );

    }

    /**
     * 方法描述 检查用户状态
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-01 15:52:30
     */
    public function checkStatus()
    {
        if (isset($this->userInfo['hospitalVersionType']) && $this->userInfo['hospitalVersionType'] == HospitalModel::VERSION_TYPE_CLOSE) {      //服务关闭
            self::returnMsg(10000);
        }

        $vrWhere      = [
            'doctor_id' => $this->userInfo['id'],
            'is_delete' => 0,
        ];
        $vrField      = 'refuse_string';
        $verifyRecord = (new Weixin())->queryCommonOrder('t_doctor_verify_record', $vrWhere, $vrField, 'id desc');
        $refuseString = !empty($verifyRecord['refuse_string']) ? $verifyRecord['refuse_string'] : '';

        if ($this->userInfo['verify_status'] == DocInfoModel::DOCTOR_STATUS_NR) {
            self::returnMsg(200, ['code' => 5001]);
        } else if ($this->userInfo['verify_status'] == DocInfoModel::DOCTOR_STATUS_NO) {
            self::returnMsg(200, ['code' => 5002]);
        } else if ($this->userInfo['verify_status'] == DocInfoModel::DOCTOR_STATUS_ING) {
            self::returnMsg(200, ['code' => 5003]);
        } else if ($this->userInfo['verify_status'] == DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(200, ['code' => 5004]);
        } else if ($this->userInfo['verify_status'] == DocInfoModel::DOCTOR_STATUS_FAIL) {
            self::returnMsg(200, ['code' => 5005, 'refuseString' => $refuseString]);
        }
    }

    public function updatePassword()
    {
        $data = [
            'password'    => input('password'),
            'oldPassword' => input('oldPassword'),
        ];
        if ($data['password'] == NULL || $data['oldPassword'] == NULL) {
            self::returnMsg(4400);
        }
        if (preg_match(Constant::CHECK_CHINESE, $data['password']) != 0) {
            self::returnMsg(4413);
        }
        $passwordOld = md5($data['oldPassword'] . $this->userInfo['salt']);
        if ($passwordOld != $this->userInfo['password']) {
            self::returnMsg(4400, [], '原密码错误');
        }
        if ($passwordOld == md5($data['password'] . $this->userInfo['salt'])) {
            self::returnMsg(4400, [], '新密码与旧密码不能一致');
        }
        if (strlen($data['password']) > 20 || strlen($data['password']) < 5) {
            self::returnMsg(4400);
        }

        unset($data['oldPassword']);
        $salt             = randomkeys(8);
        $data['password'] = md5($data['password'] . $salt);
        $data['salt']     = $salt;
        // 修改医生注册信息
        model("Weixin")->updateCommon('t_wx_doctor_info', ['id' => $this->userInfo['id']], $data);

        self::returnMsg();
    }

    public function videoList(Request $request)
    {
        $params             = $request->get();
        $params['dictCode'] = 'video_list';

        $list = (new DictService())->getTempVideoList($params);

        self::returnMsg(200, $list);
    }
}
