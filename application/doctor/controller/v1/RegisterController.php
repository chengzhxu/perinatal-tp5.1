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

use app\admin\model\DocInfoModel;
use app\common\logic\redis\RedisManager;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\facade\Cache;
use think\facade\Request;
use think\Validate;

class RegisterController extends UserInfoController
{
    use Checkout;

    public function register()
    {

        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_NR) {
            self::returnMsg(4409, [], '您已注册成功');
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
        if ( !$validate->check($data)) {
            self::returnMsg(4400);
        }
        // 密码长度校验
        if (strlen($data['password']) > 20 || strlen($data['password']) < 5) {
            self::returnMsg(4400);
        }
        // 校验密码中是否存在汉字
        if (preg_match(Constant::CHECK_CHINESE, $data['password']) != 0) {
            self::returnMsg(4413);
        }

        /** 校验手机号 */
        if ( !$this->checkMobile($data['mobile'])) {
            self::returnMsg(4401);
        }
        $isId =
            model('Weixin')->queryCommon('t_wx_doctor_info', ['mobile' => $data['mobile'], 'is_delete' => 0], 'id');
        if (isset($isId['id']) && $isId['id'] != NULL && $isId['id'] != $this->userInfo['id']) {
            self::returnMsg(4412);
        }
        $obj      = model('Weixin')->queryDataDict('msg_code');
        $objArray = $obj->toArray();
        trace($objArray);
        /** 检验验证码是否正确 */
        trace($objArray['data'][0]['item_value']);
        if ($objArray['data'][0]['item_value'] != $data['validate_code']) {
            $code = Cache::store('redis')->get(
                sprintf(Constant::REDIS_MOBILE_PREFIX, $data['mobile'], $this->userInfo['openid'])
            );
            trace($code);
            if ($code == NULL) {
                self::returnMsg(4402);
            }
            if ($code != $data['validate_code']) {
                self::returnMsg(4403);
            }
        }
        // 生成密码的盐
        $salt                  = randomkeys(8);
        $data['password']      = md5($data['password'] . $salt);
        $data['salt']          = $salt;
        $data['verify_status'] = DocInfoModel::DOCTOR_STATUS_NO;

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
    }


    /**
     * 校验验证码
     */
    public function checkVerificationCode()
    {
        $mobile           = input('mobile');
        $verificationCode = input('validateCode');

        if ( !$mobile || !$verificationCode) self::returnMsg(4400, [], '手机号和验证码不能为空');

        $code = Cache::store('redis')->get(
            sprintf(Constant::REDIS_MOBILE_PREFIX, $mobile, $this->userInfo['openid'])
        );

        if ( !$code) self::returnMsg(4402);

        if ($code != $verificationCode) self::returnMsg(4403);

        self::returnMsg(200);
    }


}