<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/9 10:05
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\utils\Checkout;
use think\facade\Request;
use think\Validate;

class RegisterController extends UserInfoController
{
    use Checkout;

    public function register()
    {

        if (request()->isPost()) {
            if ($this->userInfo['verify_status'] != 0) {
                self::returnMsg(4409);
            }
            $data = [
                'mobile'        => input('mobile'),
                'password'      => input('password'),
                'validate_code' => input('validateCode'),
            ];
            $validate = new Validate(
                [
                    'mobile'        => 'require',
                    'password'      => 'require',
                    'validate_code' => 'require',
                ]
            );
            if (!$validate->check($data)) {
                self::returnMsg(4400);
            }

            /** 校验签名 */
            self::checkSign($this->userInfo['unionid'],$this->userInfo['openid'],__METHOD__,0,'医生注册',0);

            /** 校验手机号 */
            if (!$this->checkMobile($data['mobile'])) {
                self::returnMsg(4401);
            }

            /** 检验验证码是否正确 */
            $sms = model("Weixin")->queryCommon(
                'log_sms',
                ['mobile' => $data['mobile'], 'validate_code' => $data['validate_code']],
                'create_time'
            );
            if ($sms != null) {
                $timestarmp = time() - strtotime($sms['create_time']);
                if (($timestarmp - 300) > 0) {
                    self::returnMsg(4402);
                }
            } else {
                self::returnMsg(4403);
            }
            $salt = randomkeys(8);
            $data['password'] = md5($data['password'].$salt);
            $data['salt'] = $salt;
            $data['verify_status'] = 1;

            unset($data['validate_code']);
            model("Weixin")->updateCommon('t_wx_doctor_info', ['id' => $this->userInfo['id']], $data);

            $verify = [
                'reg_time'  => date('Y-m-d H-i-s', time()),
                'doctor_id' => $this->userInfo['id'],
            ];
            model("Weixin")->insertCommon('t_doctor_verify_record', $verify);

            self::returnMsg(200);
        } elseif (request()->isOptions()) {

            self::returnMsg(200);
        } else {
            /** 校验用户的认证状态 */
            $this->checkStatus($this->userInfo['verify_status']);
        }

    }

}