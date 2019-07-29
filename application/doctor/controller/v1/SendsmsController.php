<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * 发送短信
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/9 20:08
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\utils\Checkout;
use app\utils\Constant;
use app\utils\Error;
use app\utils\Send;
use app\utils\SendSmsUtil;
use think\Request;
use think\Validate;

class SendsmsController extends UserInfoController
{
    use Checkout;

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-09 20:14:30
     * @param
     * @name time
     * @return \think\response\Json
     */
    public function sendSms()
    {

        if (request()->isPost()) {
            $data = [
                'mobile' => input('mobile'),
                //'timestramp' => input('timestramp'),
                //'noncestr' => input('noncestr')
            ];
            $validate = new Validate(
                [
                    'mobile' => 'require',
                    //'timestramp' => 'require',
                    //'noncestr' => 'require'
                ]
            );
            if (!$validate->check($data)) {

                return self::returnMsg(4400);
            }

            /** 校验手机号 */
            if (!$this->checkMobile($data['mobile'])) {

                return self::returnMsg(4401);
            }

            /** 检查sign , 并将sign insert 到数据库*/
            //self::checkSign($data['noncestr'],$data['mobile'],$data['timestramp'],Constant::SIGN_SALT,$_SERVER['HTTP_SIGN'],$this->userInfo['openid'],__METHOD__);

            $randnum = randomkeys(4, true);
            $obj = new SendSmsUtil();
            $content = $obj->sendSms($data['mobile'], Constant::TEMPLATE_ID, ['code' => $randnum]);
            model("Weixin")->insertCommon(
                'log_sms',
                [
                    'mobile'         => $data['mobile'],
                    'validate_code'  => $randnum,
                    'sms_type'       => 0,
                    'result_content' => json_encode($content),
                    'ip'             => request()->ip(),
                    'openid'         => $this->userInfo['openid'],
                    'user_type'      => 0,
                ]
            );

            return self::returnMsg(200);
        } elseif (request()->isOptions()) {

            return self::returnMsg(200);
        } else {

            return self::returnMsg(405);
        }

    }

}