<?php

namespace app\v1\controller;


use app\utils\Checkout;
use app\utils\Constant;
use app\utils\Send;
use app\utils\SendSmsUtil;
use function PHPSTORM_META\elementType;
use think\Controller;
use think\Db;
use think\Request;

class Test extends Controller
{

    use Send;
    use Checkout;

    public function test()
    {
        $tmpArr = ['perinatal', '1562241877', '907298747'];
        sort($tmpArr, SORT_STRING);
        $tmpStr = implode($tmpArr);
        $tmpStr = sha1($tmpStr);
        var_dump($tmpStr);
        exit;
    }

    public function testone()
    {
        $obj = new SendSmsUtil();
        $content = $obj->sendSms('18721151695', 'SMS_140930072',['code' => '5472']);
        var_dump($content);exit;
    }

    public function testtwo()
    {
        $check = sha1('18721151695'.'asdad'.'15323512'.Constant::SIGN_SALT);
        if ($check == 'ce7cdd814e05fea3de2536f58998e3c942364c87'){
            var_dump(1);
        } else {
            var_dump(2);
        }
    }

    public function testthree(){
        //$count = model("Weixin")->queryCommon('t_wx_config',['wechat_code' => $code],'*');
        $count = Db::name('config')->query("select * from t_wx_config where wechat_code = '".''."'");
        var_dump($count);exit;
        /*if ($count['count'] > 0) {
            return self::returnMsg(400,'签名已过期');
        } else {
            model("Weixin")->insertCommon('t_check_sign',['user_type' => 0,'sign' => 'ce7cdd814e05fea3de2536f58998e3c942364c87','type' => 1,'remark' => '18721151695']);
        }*/
    }

    public function testfour(){
        $count = model("Verify")->checkIp("' or '1'='1",'2019-07-10 00:00:00','2019-07-10 23:59:59');
        var_dump($count);
        //var_dump(htmlspecialchars("SELECT * FROM users WHERE username = 'admin'#' AND password = '96e79218965eb72c92a549dd5a330112'"));
    }
}