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
use app\utils\Constant;
use think\Db;
use think\facade\Log;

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
        Db::startTrans();
        try {
            $weiXin = new Weixin();

            $data = [
                'consumer_id'            => $consumerId,
                'delivery_method'        => $param['deliveryMethod'],
                'delivery_result'        => $param['deliveryResult'],
                'fasting_plasma_glucose' => $param['fastingPlasmaGlucose'],
                'one_hour_blood_glucose' => $param['oneHourBloodGlucose'],
                'two_hour_blood_glucose' => $param['twoHourBloodGlucose'],
                'delivery_time'          => $param['deliveryTime'],
                'is_born'                => 1
            ];

            $week = week($lastMenstrual, strtotime(date('Y-m-d', strtotime($param['deliveryTime']))));

            if (isset($param['deliveryId']) && $param['deliveryId'] != '') {

                $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']], $data);
                $weiXin->updateCommon('t_delivery_baby_info', ['delivery_id' => $param['deliveryId']], ['is_delete' => 1]);
                list($babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant) = $this->babyInfo($param['babyInfo'], $param['deliveryId'], $week);
            } else {
                $deliveryId = $weiXin->insertCommon('t_delivery_result', $data);
                list($babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant) = $this->babyInfo($param['babyInfo'], $deliveryId, $week);
            }
            $weiXin->insertAllCommon('t_delivery_baby_info', $babyInfo);
            $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']],
                [
                    'delivery_total'      => $deliveryTotal,
                    'macrosomia_num'      => $macrosomiaNum,
                    'premature_or_infant' => $prematureOrInfant,
                ]);

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();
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

    public function deliveryList($consumerId = 0, $deliveryId = 0, $isBaby = TRUE, $isLabel = FALSE)
    {
        if ( !$consumerId) return [];

        $where = [
            'consumer_id' => $consumerId,
            'is_delete'   => 0
        ];
        if ($deliveryId) $where['id'] = $deliveryId;

        $model  = new Weixin();
        $result = $model->queryCommonsOrder('t_delivery_result', $where, '
        id deliveryId, 
        consumer_id consumerId, 
        delivery_method deliveryMethod,
        delivery_result deliveryResult,
        is_born isBorn,
        fasting_plasma_glucose fastingPlasmaGlucose,
        one_hour_blood_glucose oneHourBloodGlucose,
        two_hour_blood_glucose twoHourBloodGlucose,
        macrosomia_num macrosomiaNum,
        delivery_time deliveryTime
        ', 'id desc');

        $data = [];

        if ( !empty($result)) {
            $ids = [];
            foreach ($result as $value) {
                array_push($ids, $value['deliveryId']);

                $deliveryResultString = '';
                $deliveryMethodString = '';
                if ($value['isBorn'] == 1) {
                    if ( !empty($value['deliveryResult'])) $deliveryResultString = Constant::CONSUMER_DELIVERY_RESULT_ENUM[$value['deliveryResult']];
                    if ( !empty($value['deliveryMethod'])) $deliveryMethodString = Constant::CONSUMER_DELIVERY_METHOD_ENUM[$value['deliveryMethod']];
                }

                if ($isLabel) {
                    $labelRes = $this->fetchDeliveryLabel($where['consumer_id'], $value['deliveryId']);

                    if ($deliveryResultString) $labelRes[] = $deliveryResultString;
                    if ($deliveryMethodString) $labelRes[] = $deliveryMethodString;
                    if ($value['macrosomiaNum'] > 0) $labelRes[] = '巨大儿';

                    $value['labelRes'] = $labelRes;
                }

                $value['deliveryResultString'] = $deliveryResultString;
                $value['deliveryMethodString'] = $deliveryMethodString;

                $data[$value['deliveryId']]             = $value;
                $data[$value['deliveryId']]['babyInfo'] = [];
            }
            if($isBaby){
                $babyInfo = $model->queryCommonsOrder('t_delivery_baby_info',
                    [['delivery_id', 'in', $ids], ['is_delete', '=', 0]],
                    'case gender when 1 then "男" when 2 then "女" else "未知" end as genderString, 
                gender,
                born_weight bornWeight, 
                is_macrosomia isMacrosomia, 
                is_premature isPremature, 
                is_infant isInfant,
                delivery_id deliveryId', 'delivery_id desc');

                foreach ($babyInfo as $item => $value) {
                    array_push($data[$value['deliveryId']]['babyInfo'], $value);
                }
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
        $order = 'is_born asc, pregnancy_date desc, delivery_time desc, id desc';

        return (new Weixin())->queryCommonOrder('t_delivery_result', $where, $field, $order);
    }

    /**
     * 更新为怀孕
     */
    public function pregnancy(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            if (empty($params['lastMenstrual']) || strtotime($params['lastMenstrual']) > time()) {
                return ['code' => 710001, 'msg' => '末次月经时间传入失败'];
            }
            if (empty($params['pregnancyWeight'])) return ['code' => 710001, 'msg' => '孕前体重传入失败'];
            if (empty($params['births'])) return ['code' => 710001, 'msg' => '胎次传入失败'];

            $model = new Weixin();
            $set   = [
                'last_menstrual'   => $params['lastMenstrual'],
                'pregnancy_weight' => $params['pregnancyWeight'],
                'births'           => $params['births'],
                'is_evaluation'    => 0,
                'is_send_ogtt'     => 0,
                'pregnancy_state'  => Constant::PREGNANCY_STATE[1],
            ];
            if ( !empty($params['registrationNumber'])) $set['registration_number'] = $params['registrationNumber'];
            $model->updateCommon('t_wx_consumer_info', $set, ['id' => $params['consumerId']]);

            //添加胎次记录
            $delivery = [
                'consumer_id'    => $params['consumerId'],
                'is_born'        => 0,
                'pregnancy_date' => $params['lastMenstrual'],
                'delivery_total' => $params['births'],
            ];
            $model->insertCommon('t_delivery_result', $delivery);

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取胎次记录标签
     */
    private function fetchDeliveryLabel($consumerId = 0, $deliveryId = 0)
    {
        if ( !$consumerId || !$deliveryId) return [];

        $model        = new Weixin();
        $initLabelArr = "('high_blood_pressure', 'diabetes')";
        $tsql         = " where consumer_id = {$consumerId} and delivery_id = {$deliveryId} and is_delete = 0 ";

        //高危
        $riskSql = "select group_concat(illness) illnessStr, max(create_time) create_time, 1 type 
                    from t_risk_screening_illness " . $tsql . " 
                    and illness in {$initLabelArr} ";
        $riskRes = $model->queryBySql($riskSql);
        if ($riskRes) $riskRes = $riskRes[0];

        //gdm
        $gdmSql = "select illness_label, create_time, current_group, 2 type from  t_log_intervention " . $tsql . " 
                   and source_type = 'gdm' and op_status = 0 order by create_time desc limit 1";
        $gdmRes = $model->queryBySql($gdmSql);
        if ($gdmRes) $gdmRes = $gdmRes[0];

        if ($riskRes && $gdmRes) {
            $result = $riskRes['create_time'] > $gdmRes['create_time'] ? $riskRes : $gdmRes;
        } else {
            $result = $riskRes ?? $gdmRes;
        }

        $labelRes = [];
        if ($result) {
            if ($result['type'] == 1 && !empty($result['illnessStr'])) {
                $labelArr = explode(',', $result['illnessStr']);
                foreach ($labelArr as $row) {
                    if ($row == 'high_blood_pressure') $labelRes[] = '高血压';
                    if ($row == 'diabetes') $labelRes[] = '糖尿病';
                }
            } else {
                $labelArr = json_decode($result['illness_label'], TRUE);
                foreach ($labelArr as $row) {
                    if (strrpos($row, '高血压')) $labelRes[] = '高血压';
                    if (strrpos($row, '糖尿病')) $labelRes[] = '糖尿病';
                }
                if ( !empty($result['current_group'])) $labelRes[] = 'GDM' . Constant::GROUP_LIST[$result['current_group']];
            }
        }

        return array_unique($labelRes);
    }
}