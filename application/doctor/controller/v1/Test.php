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
        $content = $obj->sendSms('18721151695', 'SMS_140930072', ['code' => '5472']);
        var_dump($content);
        exit;
    }

    public function testtwo()
    {
        $check = sha1('18721151695'.'asdad'.'15323512'.Constant::SIGN_SALT);
        if ($check == 'ce7cdd814e05fea3de2536f58998e3c942364c87') {
            var_dump(1);
        } else {
            var_dump(2);
        }
    }

    public function testthree()
    {
        $txtParams = [
            'wechat_code' => 1, // 微信事件类型，1=关注
        ];
        $contentStr = querySendMsg('ofCoZ50kmfa8awXWUIUJmktCWU-U', 2, $txtParams);
        /** 发送模板消息 */
        $message = new Wxmessage();
        $message->subSendCustomMsg('ofCoZ50kmfa8awXWUIUJmktCWU-U', $contentStr);
    }

    public function testfour()
    {

        //计算年龄
        $birth = '2019-07-10';
        $curr = strtotime(date('Y-m-d', time()));
        $last = strtotime($birth);
        $time = $curr - $last;
        $day = $time / (60 * 60 * 24);
        $yushu = $day % 7;

        $kid = floor($day / 7);
        return $kid.','.$yushu;
    }

    public function testseven()
    {

        return Db::name('')->query('
SELECT 
  doctorInfo.verify_status 
FROM 
  `t_wx_doctor_info` doctorInfo 
WHERE doctorInfo.is_delete = 0 
  AND doctorInfo.id = ? ',[1]);

    }
}