<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/19 17:21
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;

class DeliveryService
{

    private $macrosomia;
    private $premature;
    private $infant;

    public function __construct()
    {
        $this->macrosomia = 4000;
        $this->premature  = 37;
        $this->infant     = 2500;
    }

    /**
     * 方法描述
     *
     * @param $param
     * @param $consumerId
     * @param $lastMenstrual
     * @author   zhd
     * @date 2021-08-19 17:38:30
     * @name time
     */
    public function operationDelivery($param, $consumerId, $lastMenstrual)
    {

        $weiXin = new Weixin();

        $data = [
            'consumer_id'            => $consumerId,
            'delivery_method'        => $param['deliveryMethod'],
            'fasting_plasma_glucose' => $param['fastingPlasmaGlucose'],
            'one_hour_blood_glucose' => $param['oneHourBloodGlucose'],
            'two_hour_blood_glucose' => $param['twoHourBloodGlucose'],
            'delivery_time'          => $param['deliveryTime'],
        ];

        $week = week($lastMenstrual, strtotime(date('Y-m-d', strtotime($param['deliveryTime']))));

        if (isset($param['deliveryId']) && $param['deliveryId'] != '') {

            $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']], $data);
            $weiXin->updateCommon('t_delivery_baby_info', ['delivery_id' => $param['deliveryId']], ['is_delete' => 1]);
            list($babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant) = $this->babyInfo($param['babyInfo'], $param['deliveryId'], $week);
            $weiXin->insertAllCommon('t_delivery_baby_info', $babyInfo);
            $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']],
                [
                    'delivery_total'      => $deliveryTotal,
                    'macrosomia_num'      => $macrosomiaNum,
                    'premature_or_infant' => $prematureOrInfant,
                ]);
        } else {
            $deliveryId = $weiXin->insertCommon('t_delivery_result', $data);
            list($babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant) = $this->babyInfo($param['babyInfo'], $deliveryId, $week);
            $weiXin->insertAllCommon('t_delivery_baby_info', $babyInfo);
            $weiXin->updateCommon('t_delivery_result', ['id' => $deliveryId],
                [
                    'delivery_total'      => $deliveryTotal,
                    'macrosomia_num'      => $macrosomiaNum,
                    'premature_or_infant' => $prematureOrInfant,
                ]);
        }
    }

    private function babyInfo($baby, $deliveryId, $week)
    {
        $babyInfo          = [];
        $deliveryTotal     = 0;
        $macrosomiaNum     = 0;
        $prematureOrInfant = 0;

        if ( !empty($baby)) {
            $deliveryTotal = count($baby);
            foreach ($baby as $item => $value) {
                $local = [
                    'delivery_id'   => $deliveryId,
                    'gender'        => $value['gender'],
                    'born_weight'   => $value['bornWeight'],
                    'is_macrosomia' => $value['bornWeight'] > $this->macrosomia ? 1 : 0,
                    'is_premature'  => $week < $this->premature ? 1 : 0,
                    'is_infant'     => $value['bornWeight'] < $this->infant ? 1 : 0,
                ];
                if ($local['is_macrosomia'] == 1) {
                    $macrosomiaNum++;
                }
                if ($local['is_premature'] == 1 || $local['is_infant'] == 1) {
                    $prematureOrInfant++;
                }
                $babyInfo[] = $local;
            }
        }

        return [$babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant];
    }

    public function deliveryList($where)
    {

        $bloodSugarModel = new BloodSugarModel();
        $result          = $bloodSugarModel->selectCommon('t_delivery_result', $where, '
        id deliveryId, 
        consumer_id consumerId, 
        case delivery_method when 0 then "阴道分娩" when 1 then "剖宫产" end as deliveryMethodString,
        delivery_method deliveryMethod,
        fasting_plasma_glucose fastingPlasmaGlucose,
        one_hour_blood_glucose oneHourBloodGlucose,
        two_hour_blood_glucose twoHourBloodGlucose,
        delivery_time deliveryTime
        ', 'id desc');

        $data = [];

        if ( !empty($result)) {
            $ids = [];
            foreach ($result as $item => $value) {
                array_push($ids, $value['deliveryId']);
                $data[$value['deliveryId']]             = $value;
                $data[$value['deliveryId']]['babyInfo'] = [];
            }

            $babyInfo = $bloodSugarModel->selectCommon('t_delivery_baby_info', [['delivery_id', 'in', $ids], ['is_delete', '=', 0]], '
            case gender when 1 then "男" when 2 then "女" else "未知" end as genderString, 
            gender,
            born_weight bornWeight, 
            is_macrosomia isMacrosomia, 
            is_premature isPremature, 
            is_infant isInfant,
            delivery_id deliveryId
            ');

            foreach ($babyInfo as $item => $value) {
                array_push($data[$value['deliveryId']]['babyInfo'], $value);
            }
        }

        return array_values($data);
    }

    public function deleteDeliver($deliveryId, $consumerId)
    {
        $weiXin = new Weixin();
        $weiXin->updateCommon('t_delivery_result', ['id' => $deliveryId, 'consumer_id' => $consumerId, 'is_delete' => 0], ['is_delete' => 1]);
        $weiXin->updateCommon('t_delivery_baby_info', ['delivery_id' => $deliveryId, 'is_delete' => 0], ['is_delete' => 1]);
    }


    public function findLastBirth($consumerId, $field = '*', $isLive = TRUE)
    {
        if ( !$consumerId) return [];

        $where = [
            ['consumer_id', '=', $consumerId],
            ['is_delete', '=', 0],
        ];
        if ($isLive) $where[] = ['delivery_result', '<', 4];
        $order = 'is_born asc, pregnancy_date desc, delivery_time desc';

        return (new Weixin())->queryCommonOrder('t_delivery_result', $where, $field, $order);
    }
}