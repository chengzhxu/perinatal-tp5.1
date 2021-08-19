<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/6/11 11:15
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\utils\Send;
use think\Request;

class DeliveryController
{

    private $macrosomia;
    private $premature;
    private $infant;

    public function __construct()
    {
        $this->macrosomia = 4000;
        $this->premature = 37;
        $this->infant = 2500;
    }

    use Send;

    public function operationDelivery(Request $request)
    {

        $param = $request->post();

        $userInfo = $request->userInfo;
        $weiXin = new Weixin();

        $data = [
            'consumer_id' => $userInfo['id'],
            'delivery_method' => $param['deliveryMethod'],
            'fasting_plasma_glucose' => $param['fastingPlasmaGlucose'],
            'one_hour_blood_glucose' => $param['oneHourBloodGlucose'],
            'two_hour_blood_glucose' => $param['twoHourBloodGlucose'],
            'delivery_time' => $param['deliveryTime'],
        ];

        $week = week($userInfo['last_menstrual'], strtotime(date('Y-m-d', strtotime($param['deliveryTime']))));

        if (isset($param['deliveryId']) && $param['deliveryId'] != '') {

            $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']], $data);
            $weiXin->updateCommon('t_delivery_baby_info', ['delivery_id' => $param['deliveryId']], ['is_delete' => 1]);
            $babyInfo = $this->babyInfo($param['babyInfo'], $param['deliveryId'], $week);
            $weiXin->insertAllCommon('t_delivery_baby_info', $babyInfo);
        } else {
            $deliveryId = $weiXin->insertCommon('t_delivery_result', $data);
            $babyInfo = $this->babyInfo($param['babyInfo'], $deliveryId, $week);
            $weiXin->insertAllCommon('t_delivery_baby_info', $babyInfo);
        }

        self::returnMsg();
    }

    private function babyInfo($baby, $deliveryId, $week)
    {
        $babyInfo = [];
        if (!empty($baby)) {
            foreach ($baby as $item => $value) {
                $babyInfo[] = [
                    'delivery_id' => $deliveryId,
                    'gender' => $baby['gender'],
                    'born_weight' => $baby['bornWeight'],
                    'is_macrosomia' => $baby['bornWeight'] > $this->macrosomia ? 1 : 0,
                    'is_premature' => $week < $this->premature ? 1 : 0,
                    'is_infant' => $baby['bornWeight'] < $this->infant ? 1 : 0,

                ];
            }
        }

        return $babyInfo;
    }
}