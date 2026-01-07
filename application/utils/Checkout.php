<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/9 15:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


use app\common\model\Weixin;
use app\doctor\validate\CheckOutValidate;
use think\facade\Request;

trait Checkout
{
    /**
     * 方法描述 正则检查手机号是否正确
     *
     * @author   zhd
     * @date     2019-07-09 15:28:30
     * @param $mobile
     * @return bool
     */
    public function checkMobile($mobile)
    {
        if (preg_match(Constant::CHECK_MOBILE, $mobile)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 方法描述 检查sign
     *
     * @author   zhd
     * @date     2019-07-31 11:18:30
     * @param    * @param $noncestr 随机字符串
     * @param     $remark     备注
     * @param     $timestramp 时间戳
     * @param     $sign_salt  盐
     * @param     $sign       签名
     * @param     $openid     openid
     * @param     $method     方法名
     * @param int $type       类型 1为限制每日请求次数，0为不限制
     * @param     $checkNum   限制的次数
     */
    public function checkSign($sign_salt, $openid, $method, $userType, $remark, $type = 0, $checkNum = 0)
    {
        return;
        // 接收参数
        $input = [
            'noncestr'  => isset($_SERVER['HTTP_NONCESTR']) ? $_SERVER['HTTP_NONCESTR'] : null,
            'timestamp' => isset($_SERVER['HTTP_TIMESTAMP']) ? $_SERVER['HTTP_TIMESTAMP'] : null,
            'sign'      => isset($_SERVER['HTTP_SIGN']) ? $_SERVER['HTTP_SIGN'] : null,
        ];
        trace($input);
        // 校验参数
        $checkOut = new CheckOutValidate();
        if (!$checkOut->scene('checkSign')->check($input)) {

            self::returnMsg(4400, [], $checkOut->getError());
        }
        /*if (time() - $input['timestramp'] > Constant::VALID_TIME) {

            self::returnMsg(4405);
        }*/
        $token = substr($_SERVER['HTTP_TOKEN'],3,8);
        $cars = array($input['noncestr'], $token, $sign_salt);
        sort($cars);
        $cars['timestamp'] = $input['timestamp'];
        $checkString = '';
        foreach ($cars as $i => $v) {
            $checkString .= $v."&";
        }
        trace($checkString);
        // sha1加密
        $check = sha1($checkString);
//        if ($check != $input['sign']) {
        if(FALSE){
            self::returnMsg(4404);
        }

        trace(['sign' => $input['sign'], 'param' => Request::param()]);

        $weiXin = new Weixin();
        $count = $weiXin->queryCommon('t_check_sign', ['sign' => $check, 'is_delete' => 0], 'count(1) count');
        if ($count['count'] > 0) {

            self::returnMsg(4405);
        } else {
            /** 请求次数校验 */
            //type == 1 限制每天的发送次数为10次
            if ($type == 1) {
                $data = date('Y-m-d', time());
                $count =
                    model("VerifyModel")->checkOpenid($openid, $remark, $data.' 00:00:00', $data.' 23:59:59');
                $num = $checkNum == 0 ? Constant::LIMIT_NUM : $checkNum;
                if ($count >= $num) {
                    self::returnMsg(4406);
                }
            }

            $isAdminFlag = 0;
            $isAdmin = $weiXin->queryCommon('t_log_token', ['token' => $_SERVER['HTTP_TOKEN'], 'is_delete' => 0], 'is_admin isAdmin');
            if (!empty($isAdmin)) {
                $isAdminFlag = $isAdmin['isAdmin'];
            }
            $weiXin->insertCommon(
                't_check_sign',
                [
                    'user_type'  => $userType,
                    'sign'       => $check,
                    'type'       => $type,
                    'remark'     => $remark,
                    'ip'         => request()->ip(),
                    'openid'     => $openid,
                    'method'     => $method,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'],
                    'is_admin'   => $isAdminFlag,
                ]
            );
        }
    }

    /**
     * 方法描述 检查log
     *
     * @author   zhd
     * @date     2019-07-31 11:18:30
     * @param    * @param $noncestr 随机字符串
     * @param     $remark     备注
     * @param     $timestramp 时间戳
     * @param     $sign_salt  盐
     * @param     $sign       签名
     * @param     $openid     openid
     * @param     $method     方法名
     * @param int $type       类型 1为限制每日请求次数，0为不限制
     * @param     $checkNum   限制的次数
     */
    public function checkLog($openid, $method, $userType, $remark, $type = 0, $checkNum = 0)
    {

        $weiXin = new Weixin();

        /** 请求次数校验 */
        //type == 1 限制每天的发送次数为10次
        if ($type == 1) {
            $data = date('Y-m-d', time());
            $count =
                model("VerifyModel")->checkOpenid($openid, $remark, $data.' 00:00:00', $data.' 23:59:59');
            $num = $checkNum == 0 ? Constant::LIMIT_NUM : $checkNum;
            if ($count >= $num) {
                self::returnMsg(4406);
            }
        }

        $weiXin->insertCommon(
            't_check_sign',
            [
                'user_type'  => $userType,
                'type'       => $type,
                'remark'     => $remark,
                'ip'         => get_client_ip(),
                'openid'     => $openid,
                'method'     => $method,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'],
                'is_admin'   => 1,
            ]
        );
    }
}