<?php

namespace app\doctor\controller\v1;


use app\common\logic\redis\RedisManager;
use app\common\model\Weixin;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\WeightService;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\doctor\model\SendModel;
use app\doctor\model\WeightModel;
use app\doctor\validate\CheckOutValidate;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\InterventionTemplateUtil;
use app\utils\Send;
use app\utils\SendSmsUtil;
use function PHPSTORM_META\elementType;
use think\Controller;
use think\Db;
use think\facade\Cache;
use think\Request;

class TestController extends Controller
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
        $message = new WxmessageController();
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

    public function delRedis(Request $request)
    {

        $key = $request->get('key', '');
        if ($key == '') {
            self::returnMsg(4400);
        }

        $list = [];
        $total = [];
        $sum = 0;

        if (strpos($key, '*') !== false) {
            $keysArray = Cache::store('redis')->keys($key);
            if (!empty($keysArray)) {
                $sum = count($keysArray);
                $total = $keysArray;
                foreach ($keysArray as $item => $value) {
                    $flag = Cache::store('redis')->rm($value);
                    if ($flag) {
                        array_push($list, $value);
                    }
                }
            }
        } else {
            $sum = 1;
            array_push($total, $key);
            $flag = Cache::store('redis')->rm($key);
            if ($flag) {
                array_push($list, $key);
            }
        }

        $result = [
            'sum' => $sum,
            'success' => $list,
            'total' => $total
        ];

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     ${DATE} ${TIME}
     * @param
     * @name time
     */
    public function testseven()
    {
        $lastMenstrual = '2021-01-13';
        $gestationAge = week($lastMenstrual, strtotime('2021-04-08'), 1);

        $con = [
            ['record_date' => '2021-04-05', 'weight' => 68.00],
            ['record_date' => '2021-04-06', 'weight' => 63.00],
            ['record_date' => '2021-04-07', 'weight' => 53.00],
            ['record_date' => '2021-04-08', 'weight' => 52.00],
            ['record_date' => '2021-04-09', 'weight' => 65.00],
            ['record_date' => '2021-04-13', 'weight' => 65.00],
            ['record_date' => '2021-04-14', 'weight' => 65.00],
            ['record_date' => '2021-04-20', 'weight' => 65.00],
        ];


        $weekWeights = [];
        foreach ($con as $consumerWeight) {

            if ($consumerWeight['record_date'] < $lastMenstrual) continue;
            if ($consumerWeight['record_date'] >= dueDate($lastMenstrual)) continue;

            $gestationAge = week($lastMenstrual, strtotime($consumerWeight['record_date']), 1);

            $weekWeights[$gestationAge] = $consumerWeight['weight'];
        }

        self::returnMsg(200, $weekWeights);
    }
}