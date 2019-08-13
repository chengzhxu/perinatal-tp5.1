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


use app\common\logic\redis\RedisManager;
use app\utils\Checkout;
use app\utils\Constant;
use think\facade\Cache;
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
            trace($data);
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
            // 密码长度校验
            if (strlen($data['password']) > 20 || strlen($data['password']) < 5) {
                self::returnMsg(4400);
            }
            /** 校验签名 */
            self::checkSign($this->userInfo['unionid'], $this->userInfo['openid'], __METHOD__, 0, '医生注册', 0);

            /** 校验手机号 */
            if (!$this->checkMobile($data['mobile'])) {
                self::returnMsg(4401);
            }
            $isId =
                model('Weixin')->queryCommon('t_wx_doctor_info', ['mobile' => $data['mobile'], 'is_delete' => 0], 'id');
            if (isset($isId['id']) && $isId['id'] != null && $isId['id'] != $this->userInfo['id']) {
                self::returnMsg(4412);
            }
            $obj = model('Weixin')->queryDataDict('msg_code');
            $objArray = $obj->toArray();
            trace($objArray);
            /** 检验验证码是否正确 */
            trace($objArray['data'][0]['item_value']);
            if ($objArray['data'][0]['item_value'] != $data['validate_code']) {
                $code = Cache::store('redis')->get(
                    sprintf(Constant::REDIS_MOBILE_PREFIX, $data['mobile'], $this->userInfo['openid'])
                );
                trace($code);
                if ($code == null) {
                    self::returnMsg(4402);
                }
                if ($code != $data['validate_code']) {
                    self::returnMsg(4403);
                }
            }
            // 生成密码的盐
            $salt = randomkeys(8);
            $data['password'] = md5($data['password'].$salt);
            $data['salt'] = $salt;
            $data['verify_status'] = 1;

            unset($data['validate_code']);
            // 修改医生注册信息
            model("Weixin")->updateCommon('t_wx_doctor_info', ['id' => $this->userInfo['id']], $data);

            $verify = [
                'reg_time'  => date('Y-m-d H-i-s', time()),
                'doctor_id' => $this->userInfo['id'],
            ];
            // 插入医生注册认证记录表
            model("Weixin")->insertCommon('t_doctor_verify_record', $verify);

            self::returnMsg(200);
        } elseif (request()->isOptions()) {

            self::returnMsg(200);
        }

    }

}