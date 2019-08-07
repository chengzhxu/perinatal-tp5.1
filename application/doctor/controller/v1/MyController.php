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


use app\utils\Constant;
use app\utils\QrCodeUtil;

class MyController extends UserInfoController
{
    use QrCodeUtil;

    /**
     * 方法描述 获取医生个人信息
     *
     * @author   zhd
     * @date     2019-08-01 15:52:30
     * @param
     * @name time
     */
    public function getDoctorUserInfo()
    {
        /** 检查用户当前状态 */
        $this->checkStatus($this->userInfo['verify_status']);
        $res = model('MyModel')->selectUserInfo($this->userInfo['id']);

        self::returnMsg(200, $res);
    }

    /**
     * 方法描述 查询医生邀请患者二维码(如没有二维码则生成后返回)
     *
     * @author   zhd
     * @date     2019-08-03 13:03:30
     * @param
     * @name time
     */
    public function myQrCode()
    {

        // 查询是否存在已生成的二维码
        if ($this->userInfo['invite_consumer_qr_image'] != null) {

            self::returnMsg(200, ['inviteConsumerQrImage' => $this->userInfo['invite_consumer_qr_image']]);
        }
        $scene = Constant::DOCTOR_QR_CODE.$this->userInfo['id'];
        $urlResult = $this->createParamTempQRCode($scene, 1);
        $urlResult = json_decode($urlResult, true);
        $url = $this->createQrcode($urlResult['qrcode_url']);
        trace($url);
        model('Weixin')->updateCommon(
            't_wx_doctor_info',
            ['id' => $this->userInfo['id'], 'is_delete' => 0],
            ['invite_consumer_qr_image' => $url['msg']]
        );

        self::returnMsg(200, ['inviteConsumerQrImage' => $url]);
    }

    /**
     * 方法描述 检查用户状态
     *
     * @author   zhd
     * @date     2019-08-01 15:52:30
     * @param
     * @name time
     */
    public function chechStatus()
    {

        if ($this->userInfo['verify_status'] == 0) {

            self::returnMsg(5001);
        } elseif ($this->userInfo['verify_status'] == 1) {

            self::returnMsg(5002);
        } elseif ($this->userInfo['verify_status'] == 2) {

            self::returnMsg(5003);
        } elseif ($this->userInfo['verify_status'] == 3) {

            self::returnMsg(5004);
        }

    }

    public function updatePassword() {
        $data = [
            'password' => input('password')
        ];
        if ($data['password'] == null) {
            self::returnMsg(4400);
        }
        if (strlen($data['password']) > 20 || strlen($data['password']) < 5) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign($this->userInfo['unionid'],$this->userInfo['openid'],__METHOD__,0,'医生修改密码');

        $salt = randomkeys(8);
        $data['password'] = md5($data['password'].$salt);
        $data['salt'] = $salt;
        // 修改医生注册信息
        model("Weixin")->updateCommon('t_wx_doctor_info', ['id' => $this->userInfo['id']], $data);

        self::returnMsg();
    }
}
