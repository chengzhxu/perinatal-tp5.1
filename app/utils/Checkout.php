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
        if (preg_match(Constant::CHECK_MOBILE,$mobile)){
            return true;
        } else {
            return false;
        }
    }

    /** 检查sign */
    public function checkSign($noncestr,$mobile,$timestramp,$sign_salt,$sign,$openid){
        $check = sha1($noncestr.$mobile.$timestramp.$sign_salt);
        if ($check != $sign){
            self::errorDie(4404);
        }

        $count = model("Weixin")->queryCommon('t_check_sign',['sign' => $check],'count(1) count');
        if ($count['count'] > 0) {

            self::errorDie(4405);
        } else {
            /** 请求次数校验 */
            $data = date('Y-m-d',time());
            $count = model("Verify")->checkOpenid($this->userInfo['openid'],$data.' 00:00:00',$data.' 23:59:59');
            if ($count >= 10){
                self::errorDie(4406);
            }
            model("Weixin")->insertCommon('t_check_sign',['user_type' => 0,'sign' => $check,'type' => 1,'remark' => $data['mobile'],'ip' => request()->ip(),'openid' => $openid]);
        }
    }

    /** 校验用户的认证状态 */
    public function checkStatus($status){
        if ($status == 0) {
            //TODO 跳转注册页
        } elseif ($status == 1) {
            //TODO 跳转认证页
        } elseif ($status == 2) {
            //TODO 跳转正在审核页
        } elseif ($status == 3) {
            //TODO 跳转认证成功页
        } else {
            //TODO 跳转认证页
        }

    }

}