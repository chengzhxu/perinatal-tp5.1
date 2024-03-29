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

use app\common\model\LogHandleModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\consumer\model\BloodSugarModel;
use app\consumer\service\BirthService;
use app\consumer\service\ReportCollectService;
use app\doctor\model\ClinicalModel;
use app\doctor\model\StudioModel;
use app\doctor\repo\WxConsumerInfoRepo;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use think\Db;
use think\facade\Cache;
use think\facade\Log;

class DeliveryService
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

            if (empty($param['deliveryId'])) return ['code' => 710001, 'msg' => '胎次获取失败'];

            $consumer = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'height, pregnancy_weight');
            if (!$consumer) return ['code' => 710001, 'msg' => '用户信息获取失败'];

            $deliveryWhere = ['id' => $param['deliveryId'], 'is_delete' => 0, 'consumer_id' => $consumerId];
            $deliveryInfo = $weiXin->queryCommon('t_delivery_result', $deliveryWhere, 'is_born, pregnancy_date, pregnancy_weight');
            if (!$deliveryInfo) return ['code' => 710001, 'msg' => '未找到对应的胎次信息'];
            if ($deliveryInfo['is_born'] != 0) return ['code' => 710001, 'msg' => '当前胎次已分娩'];

            $deliveryTimes = strtotime($param['deliveryTime']);
            if ($deliveryTimes > time()) return ['code' => 710002, 'msg' => '分娩日期不能超过当天'];
            if (!empty($deliveryInfo['pregnancy_date']) && strtotime($deliveryInfo['pregnancy_date']) >= $deliveryTimes) {
                return ['code' => 710002, 'msg' => '分娩日期不能早于怀孕日期'];
            }

            $data = [
                'consumer_id' => $consumerId,
                'delivery_result' => $param['deliveryResult'],
                'delivery_time' => date('Y-m-d', $deliveryTimes),
                'is_born' => 1
            ];
            if (isset($param['fastingPlasmaGlucose'])) $data['fasting_plasma_glucose'] = $param['fastingPlasmaGlucose'];
            if (isset($param['oneHourBloodGlucose'])) $data['one_hour_blood_glucose'] = $param['oneHourBloodGlucose'];
            if (isset($param['twoHourBloodGlucose'])) $data['two_hour_blood_glucose'] = $param['twoHourBloodGlucose'];
            if (isset($param['deliveryMethod'])) $data['delivery_method'] = $param['deliveryMethod'];

            $week = week($lastMenstrual, $deliveryTimes);

            $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']], $data);
            $weiXin->updateCommon('t_delivery_baby_info', ['delivery_id' => $param['deliveryId']], ['is_delete' => 1]);

            $paramBabyInfo = !empty($param['babyInfo']) ? $param['babyInfo'] : [];
            list($babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant) = $this->babyInfo($paramBabyInfo, $param['deliveryId'], $week);
            if ($babyInfo) $weiXin->insertAllCommon('t_delivery_baby_info', $babyInfo);
            $weiXin->updateCommon('t_delivery_result', ['id' => $param['deliveryId']],
                [
                    'delivery_total' => $deliveryTotal,
                    'macrosomia_num' => $macrosomiaNum,
                    'premature_or_infant' => $prematureOrInfant,
                ]);

            if ($param['deliveryId'] == findConsumerLastDeliveryId($consumerId)) {
                $consumerSet = [
                    'pregnancy_weight' => NULL,
                    'born_weight' => NULL,
                    'last_menstrual' => NULL,
                    'due_date' => NULL,
                    'is_evaluation' => 0,
                    'is_audit' => 0,
                    'pregnancy_state' => Constant::PREGNANCY_STATE[0],
                    'pregnancy_evaluation' => 0,
                    'group_label' => NULL
                ];
                $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerSet);
                LogHandleModel::consumerUpdate($consumerId, __METHOD__, 0, $consumer, $consumerSet);

                $pregnancyWeight = $deliveryInfo['pregnancy_weight'] ? $deliveryInfo['pregnancy_weight'] : $consumer['pregnancy_weight'];
                $this->initDeliveryWeight($consumerId, 0, $consumer['height'], $pregnancyWeight, NULL, $weiXin);
            }
            Cache::store('redis')->set(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $consumerId), 0);

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    private function babyInfo($baby, $deliveryId, $week)
    {
        $babyInfo = [];
        $deliveryTotal = 0;
        $macrosomiaNum = 0;
        $prematureOrInfant = 0;

        if (!empty($baby)) {
            $deliveryTotal = count($baby);
            foreach ($baby as $item => $value) {
                $local = [
                    'delivery_id' => $deliveryId,
                    'gender' => $value['gender'],
                    'born_weight' => $value['bornWeight'],
                    'is_macrosomia' => $value['bornWeight'] > $this->macrosomia ? 1 : 0,
                    'is_premature' => $week < $this->premature ? 1 : 0,
                    'is_infant' => $value['bornWeight'] < $this->infant ? 1 : 0,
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

    public function deliveryList($consumerId = 0, $deliveryId = 0, $isLabel = FALSE, $isBaby = FALSE)
    {
        if (!$consumerId) return [];

        $where = [
            'consumer_id' => $consumerId,
            'is_delete' => 0
        ];
        if ($deliveryId) $where['id'] = $deliveryId;
        if ($isLabel) $where['is_born'] = 1;                    //妈妈端 - 只展示已出生

        $model = new Weixin();

        $consumer = $model->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'pregnancy_state');
        if (!$consumer) return ['code' => 710001, 'msg' => '用户信息获取失败'];
        if ($consumer['pregnancy_state'] == Constant::PREGNANCY_STATE[0]) {
            $filter = ['consumer_id' => $consumerId, 'is_born' => 0, 'is_delete' => 0];
            $model->updateCommon('t_delivery_result', $filter, ['is_delete' => 1]);
        }

        $result = $model->queryCommonsOrder('t_delivery_result', $where, '
        id deliveryId, consumer_id consumerId, delivery_method deliveryMethod, delivery_result deliveryResult,
        is_born isBorn, macrosomia_num macrosomiaNum, pregnancy_date pregnancyDate, delivery_time deliveryTime, 
        group_label groupLabel, registration_number registrationNumber, pregnancy_weight pregnancyWeight, 
        now_weight nowWeight, births', 'is_born, delivery_time desc, pregnancy_date desc, id desc');

        $data = [];

        if (!empty($result)) {
            $ids = [];
            $deliveryNum = count($result);
            $unBornFlag = 0;
            $resetFlag = FALSE;
            foreach ($result as $key => $value) {
                if ($value['isBorn'] == 0 && $unBornFlag == 1) {               //处理重复数据
                    $model->updateCommon('t_delivery_result', ['id' => $value['deliveryId']], ['is_delete' => 1]);
                    $resetFlag = TRUE;
                    continue;
                }

                if ($key > 9) break;
                array_push($ids, $value['deliveryId']);

                $stage = '';
                if ($key == 0) $stage = '非孕期';

                $deliveryResultString = '';
                $deliveryMethodString = '';
                $gestationalWeek = '';
                $dueDate = '';
                if ($value['isBorn'] == 1) {
                    if (empty($value['deliveryResult'])) $value['deliveryResult'] = 1;
                    $deliveryResultString = Constant::CONSUMER_DELIVERY_RESULT_ENUM[$value['deliveryResult']];
                    if (strrpos($deliveryResultString, "（")) {
                        $deliveryResultString = substr($deliveryResultString, 0, strrpos($deliveryResultString, "（"));
                    }
                    if (isset($value['deliveryMethod'])) $deliveryMethodString = Constant::CONSUMER_DELIVERY_METHOD_ENUM[$value['deliveryMethod']];

                    if ($key == 0) {
                        if ($value['deliveryResult'] < 4 && $value['deliveryTime']) {
                            $days = DateUtil::strDateDiff(date('Y-m-d'), $value['deliveryTime']) + 1;
                            if ($days <= 42) $stage = '产后' . $days . '天';
                        }
                    }
                } else {
                    $unBornFlag = 1;
                    $gestationalWeek = gestationalWeek($value['pregnancyDate']);
                    if (!empty($value['pregnancyDate'])) $dueDate = dueDate($value['pregnancyDate']);

                    if ($key == 0) $stage = $gestationalWeek;
                }

                if ($isLabel) {
                    $labelRes = $this->fetchDeliveryLabel($where['consumer_id'], $value['deliveryId'], $value['groupLabel']);

                    if ($deliveryResultString) $labelRes[] = $deliveryResultString;
                    if ($deliveryMethodString) $labelRes[] = $deliveryMethodString;
                    if ($value['macrosomiaNum'] > 0) $labelRes[] = '巨大儿';

                    $value['labelRes'] = $labelRes;
                }

                $value['groupLabelStr'] = !empty($value['groupLabel']) ? Constant::GROUP_LIST[$value['groupLabel']] : '';
                $value['gestationalWeek'] = $gestationalWeek;
                $value['stage'] = $stage;
                $value['dueDate'] = $dueDate;
                $value['deliveryResultString'] = $deliveryResultString;
                $value['deliveryMethodString'] = $deliveryMethodString;
                $value['deliveryCnNum'] = Constant::CN_NUM[$deliveryNum];
                $deliveryNum--;

                $data[$value['deliveryId']] = $value;
                if ($isBaby) $data[$value['deliveryId']]['babyInfo'] = [];
            }
            if ($resetFlag) {
                $deliveryNum = count($data);
                foreach ($data as &$row) {
                    $row['deliveryCnNum'] = Constant::CN_NUM[$deliveryNum];
                    $deliveryNum--;
                }
            }
            if ($isBaby) {
                $babyInfo = $this->fetchBabyListByDelivery($ids);

                foreach ($babyInfo as $item => $value) {
                    array_push($data[$value['deliveryId']]['babyInfo'], $value);
                }
            }
        }

        return array_values($data);
    }


    private function fetchBabyListByDelivery($deliveryIds = NULL, $field = '')
    {
        if (!$deliveryIds) return [];

        $where = [['is_delete', '=', 0]];
        if (is_array($deliveryIds)) {
            $where[] = ['delivery_id', 'in', implode(',', $deliveryIds)];
        } else if (is_numeric($deliveryIds)) {
            $where[] = ['delivery_id', '=', $deliveryIds];
        } else {
            $where[] = ['delivery_id', 'in', $deliveryIds];
        }

        if (!$field) {
            $field = 'case gender when 1 then "男" when 2 then "女" else "未知" end as genderString, 
                gender,
                born_weight bornWeight, 
                is_macrosomia isMacrosomia, 
                is_premature isPremature, 
                is_infant isInfant,
                delivery_id deliveryId';
        }

        return (new Weixin())->queryCommonsOrder('t_delivery_baby_info', $where, $field, 'delivery_id desc');
    }

    public function deleteDeliver($deliveryId, $consumerId)
    {
        $weiXin = new Weixin();
        $weiXin->updateCommon('t_delivery_result', ['id' => $deliveryId, 'consumer_id' => $consumerId, 'is_delete' => 0], ['is_delete' => 1]);
        $weiXin->updateCommon('t_delivery_baby_info', ['delivery_id' => $deliveryId, 'is_delete' => 0], ['is_delete' => 1]);

        Cache::store('redis')->rm(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $consumerId));
    }


    public function findLastBirth($consumerId, $field = '*', $isLive = TRUE)
    {
        if (!$consumerId) return [];

        $where = [
            ['consumer_id', '=', $consumerId],
            ['is_delete', '=', 0],
        ];
//        if ($isLive) $where[] = ['delivery_result', '<', 4];

        $order = 'is_born asc, delivery_time desc, pregnancy_date desc, id desc';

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

            if ($params['pregnancyWeight'] < 30 || $params['pregnancyWeight'] > 250) {
                return ['code' => 700001, 'msg' => '孕前体重异常，范围应在【30-250】'];
            }
//            if ( !empty($params['nowWeight']) && ($params['nowWeight'] < 30 || $params['nowWeight'] > 250)) {
//                return ['code' => 700001, 'msg' => '体重异常，范围应在【30-250】'];
//            }

            $model = new Weixin();

            $vWhere = ['consumer_id' => $params['consumerId'], 'is_delete' => 0];
            if ($model->countCommon('t_delivery_result', $vWhere) > 8) {
                return ['code' => 710002, 'msg' => '您的胎次已达到上限，无法新增'];
            }
            $vWhere['is_born'] = 0;
            if ($model->queryCommon('t_delivery_result', $vWhere, 'id')) {
                return ['code' => 710002, 'msg' => '您有胎次未分娩，请分娩后操作'];
            }
            $consumerInfo = $model->queryCommon('t_wx_consumer_info', ['id' => $params['consumerId']], 'id, group_label');

            $lastWhere = [
                ['consumer_id', '=', $params['consumerId']],
                ['is_delete', '=', 0],
                ['delivery_time', '<>', ""]
            ];
            $lastDelivery = $model->queryCommonOrder('t_delivery_result', $lastWhere, 'delivery_time', 'delivery_time desc');
            if ($lastDelivery && strtotime($lastDelivery['delivery_time']) >= strtotime($params['lastMenstrual'])) {
                return ['code' => 710002, 'msg' => '该末次月经日期内已有分娩记录，请重新填写'];
            }

            $set = [
                'registration_number' => $params['registrationNumber'],
                'last_menstrual' => $params['lastMenstrual'],
                'pregnancy_weight' => $params['pregnancyWeight'],
                'births' => $params['births'],
                'is_evaluation' => 0,
//                'is_audit'            => 0,
                'is_send_ogtt' => 0,
                'pregnancy_state' => Constant::PREGNANCY_STATE[1],
                'due_date' => dueDate($params['lastMenstrual'])
            ];
            if (!empty($params['nowWeight'])) $set['now_weight'] = $params['nowWeight'];
            $model->updateCommon('t_wx_consumer_info', ['id' => $params['consumerId']], $set);
            LogHandleModel::consumerUpdate($params['consumerId'], __METHOD__, 0, $consumerInfo, $set);

            //添加胎次记录
            $delivery = [
                'consumer_id' => $params['consumerId'],
                'is_born' => 0,
                'pregnancy_date' => $params['lastMenstrual'],
                'births' => $params['births'],
                'registration_number' => $params['registrationNumber'],
                'pregnancy_weight' => $params['pregnancyWeight'],
                'group_label' => $consumerInfo['group_label']
            ];
            if (!empty($params['nowWeight'])) $delivery['now_weight'] = $params['nowWeight'];
            $deliveryId = $model->insertCommon('t_delivery_result', $delivery);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode(['insertDeliveryData' => $delivery], JSON_UNESCAPED_UNICODE), 'log');
            Cache::store('redis')->set(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $params['consumerId']), $deliveryId);

            (new BirthService())->toPregnancy($params['consumerId'], $deliveryId);

            if (!empty($params['nowWeight'])) {
                $this->recordConsumerWeight($params['consumerId'], $deliveryId, $params['nowWeight'], '', $model);
            }
            // 需要现在体重表里写入后再初始化孕期体重
            $this->initDeliveryWeight($params['consumerId'], $deliveryId, $params['height'], $params['pregnancyWeight'], $params['lastMenstrual'], $model);

            // 医学减重标签 去掉
            $tagId = $model->queryCommon('t_common_tags', ['name' => '医学减重'], 'id');
            if (!empty($tagId)) {
                try {
                    (new TagsService())->makeConsumerTag([
                        'consumerId' => $params['consumerId'],
                        'isAll' => 1,
                        'tagId' => $tagId['id'],
                        'type' => 1
                    ]);
                } catch (\Exception $e) {
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();
            Cache::store('redis')->set(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $params['consumerId']), 0);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => '', 'deliveryId' => $deliveryId];
    }


    private function initDeliveryWeight($consumerId, $deliveryId = 0, $height, $pregnancyWeight, $lastMenstrual = NULL, $model = NULL)
    {
        if (!$model) $model = new Weixin();

        $count = $model->countCommon('t_consumer_pregnancy_weight',
            ['consumer_id' => $consumerId, 'delivery_id' => $deliveryId, 'is_delete' => 0, 'op_status' => 0]);
        $bmi = CalculatUtil::bmi($height / 100, $pregnancyWeight);
        $weightService = new WeightService();
        if ($count == 0) {
            $weightService->resetCurve($consumerId, $bmi, FALSE, $deliveryId);
        } else {
            $weightService->resetCurve($consumerId, $bmi, TRUE, $deliveryId);
        }

        // 重置每周体重
        if ($deliveryId && $lastMenstrual) {
            $consumer = new WxConsumerInfoModel();
            $consumer->id = $consumerId;
            $consumer->last_menstrual = $lastMenstrual;
            $consumer->pregnancy_weight = $pregnancyWeight;
            $weightService->resetWeight($consumer, $deliveryId);
        }
    }

    private function recordConsumerWeight($consumerId = 0, $birthId = '', $weight = 0, $date = '', $model = NULL)
    {
        if (!$consumerId || !$birthId || !$weight) return FALSE;
        if (!$date) $date = date('Y-m-d');
        if (!$model) $model = new Weixin();

        $weightWhere = ['consumer_id' => $consumerId, 'delivery_id' => $birthId,
            'is_delete' => 0, 'record_date' => $date
        ];

        $weightInfo = $model->queryCommon('t_consumer_weight', $weightWhere, 'id, weight');
        if (!$weightInfo) {
            $weightWhere['weight'] = $weight;
            $model->insertCommon('t_consumer_weight', $weightWhere);
        } else if ($weightInfo['weight'] != $weight) {
            $model->updateCommon('t_consumer_weight', ['id' => $weightInfo['id']], ['weight' => $weight]);
        }
    }


    /**
     * 获取胎次工具记录日期
     */
    private function fetchDeliveryRecordDate($consumerId, $deliveryId = 0)
    {
        if (!$consumerId) return [];

        $model = new Weixin();

        $pregnancyDate = '';
        $deliveryDate = '';
        if ($deliveryId) {
            $deliveryWhere = ['id' => $deliveryId, 'is_delete' => 0];
            $delivery = $model->queryCommon('t_delivery_result', $deliveryWhere, 'pregnancy_date, delivery_time');
            if (!$delivery) return [];

            $pregnancyDate = $delivery['pregnancy_date'];
            $deliveryDate = $delivery['delivery_time'];
        }

        $tsql = " where r.consumer_id = {$consumerId} and r.delivery_id = {$deliveryId} and r.is_delete = 0 and r.record_date != '0000-00-00' ";
        if ($pregnancyDate) $tsql .= " and r.record_date >= '" . $pregnancyDate . "' ";
        if ($deliveryDate) $tsql .= " and r.record_date <= '" . $deliveryDate . "' ";
        $field = " r.record_date, r.delivery_id ";

        //体重
        $weightSql = "select {$field} from t_consumer_weight r " . $tsql;
        $dateRes = $model->queryBySql($weightSql);

        //膳食
        $dSql = "select {$field} from t_user_kcal_summary r " . $tsql;
        $dRes = $model->queryBySql($dSql);
        $dateRes = array_merge($dateRes, $dRes);

        //运动 & 血糖
        $urSql = "select {$field} from t_user_record_result r 
                    inner join t_user_indicator i on i.indicator_code = r.record_type " . $tsql . " 
                    and i.report_code in ('motion_record', 'blood_sugar_record') and r.op_status = 0 ";
        $urRes = $model->queryBySql($urSql);
        $dateRes = array_merge($dateRes, $urRes);

        //血压
        $bpSql = "select {$field} from t_consumer_blood_pressure_record r " . $tsql . " order by record_time";
        $bpRes = $model->queryBySql($bpSql);
        $dateRes = array_merge($dateRes, $bpRes);

        $recordDateArr = array_column($dateRes, 'record_date');
        $recordDateArr = array_unique($recordDateArr);
        sort($recordDateArr);

        return ['dateArr' => $recordDateArr];
    }


    /**
     * 获取胎次记录标签
     */
    private function fetchDeliveryLabel($consumerId = 0, $deliveryId = 0, $groupLabel = '')
    {
        if (!$consumerId) return [];

        $model = new Weixin();
        $initLabelArr = "('high_blood_pressure', 'diabetes')";
        $tsql = " where consumer_id = {$consumerId} and delivery_id = {$deliveryId} and is_delete = 0 ";

        //高危
        $riskSql = "select group_concat(illness) illnessStr, max(create_time) create_time, 1 type 
                    from t_risk_screening_illness " . $tsql . " 
                    and illness in {$initLabelArr} ";
        $riskRes = $model->queryBySql($riskSql);
        $riskResult = ($riskRes && $riskRes[0]['illnessStr']) ? $riskRes[0] : [];

        //gdm
        $gdmSql = "select illness_label, create_time, current_group, 2 type from  t_log_intervention " . $tsql . " 
                   and source_type = 'gdm' and op_status = 0 order by create_time desc limit 1";
        $gdmRes = $model->queryBySql($gdmSql);
        $gdmResult = ($gdmRes && $gdmRes[0]['illness_label']) ? $gdmRes[0] : [];

        if ($riskResult && $gdmResult) {
            $result = $riskResult['create_time'] > $gdmResult['create_time'] ? $riskResult : $gdmResult;
        } else {
            $result = $riskResult ? $riskResult : $gdmResult;
        }

        $labelRes = [];
        if ($result) {
            if ($result['type'] == 1) {
                if (!empty($result['illnessStr'])) {
                    $labelArr = explode(',', $result['illnessStr']);
                    foreach ($labelArr as $row) {
                        if ($row == 'high_blood_pressure') $labelRes[] = '高血压';
                        if ($row == 'diabetes') $labelRes[] = '糖尿病';
                    }
                }
            } else {
                $labelArr = json_decode($result['illness_label'], TRUE);
                foreach ($labelArr as $row) {
                    if (strrpos($row, '高血压')) $labelRes[] = '高血压';
                    if (strrpos($row, '糖尿病')) $labelRes[] = '糖尿病';
                }
                if ($groupLabel) {
                    $labelRes[] = Constant::GROUP_LIST[$groupLabel];
                } else if (!empty($result['current_group'])) {
                    $labelRes[] = Constant::GROUP_LIST[$result['current_group']];
                }
            }
        }

        return array_unique($labelRes);
    }

    /**
     * 获取指定胎次筛查报告
     */
    public function getReportListByDelivery(array $params)
    {
        try {
            if (empty($params['deliveryId']) || empty($params['consumerId'])) return [];

            $page = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;

            $where = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $params['deliveryId'],
                'is_delete' => 0
            ];
            $field = 'report_id reportId, report_date reportDate, type, is_send isSend, is_print isPrint, is_save isSave';
            $order = 'report_date desc, create_time desc';

            return (new Weixin())->selectCommon(
                't_common_consumer_report',
                $where, $field, $page, $pageSize, $order);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    public function getRecordsDateByDelivery(array $params)
    {
        try {
            if (empty($params['deliveryId']) || empty($params['consumerId'])) return [];

            return $this->fetchDeliveryRecordDate($params['consumerId'], $params['deliveryId']);

        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取指定胎次工具记录数据
     */
    public function getRecordsByDelivery(array $params)
    {
        try {
            if (empty($params['deliveryId']) || empty($params['consumerId'])) return [];

            $date = !empty($params['date']) ? $params['date'] : date('Y-m-d');

            return $this->fetchRecordsByDelivery($params['consumerId'], $params['deliveryId'], $date);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 指定胎次详情
     */
    public function findDelivery($consumerId, $deliveryId, $docInfo = [])
    {
        if (!$consumerId || !$deliveryId) return [];

        $model = new Weixin();

        $consumerWhere = ['id' => $consumerId, 'is_delete' => 0];
        $consumerField = 'height, pregnancy_weight, last_menstrual, group_label, registration_number, now_weight, births';
        $consumer = $model->queryCommon('t_wx_consumer_info', $consumerWhere, $consumerField);
        if (!$consumer) return [];

        $where = ['id' => $deliveryId, 'is_delete' => 0];
        $field = 'id deliveryId, delivery_method deliveryMethod, delivery_result deliveryResult, 
                        fasting_plasma_glucose fastingPlasmaGlucose, one_hour_blood_glucose oneHourBloodGlucose, 
                        two_hour_blood_glucose twoHourBloodGlucose, is_born isBorn, pregnancy_date pregnancyDate, 
                        delivery_time deliveryTime, group_label groupLabel, registration_number registrationNumber, 
                        pregnancy_weight pregnancyWeight, now_weight nowWeight, births';
        $deliveryInfo = $model->queryCommon('t_delivery_result', $where, $field);

        if (!$deliveryInfo) return [];

        $pregnancyWeight = floatval($deliveryInfo['pregnancyWeight']) > 0 ? $deliveryInfo['pregnancyWeight'] : $consumer['pregnancy_weight'];
        $nowWeight = floatval($deliveryInfo['nowWeight']) > 0 ? $deliveryInfo['nowWeight'] : $consumer['now_weight'];
        $birthStr = '';
        if (!empty($deliveryInfo['births']) && !empty(Constant::CONSUMER_BIRTHS_ENUM[$deliveryInfo['births']])) {
            $birthStr = Constant::CONSUMER_BIRTHS_ENUM[$deliveryInfo['births']];
        }
        $deliveryInfo['birthStr'] = $birthStr;
        $deliveryResultString = '';
        $deliveryMethodString = '';
        $gestationalWeek = '';
        $dueDate = '';

        $deliverySet = [];
        if (empty($deliveryInfo['pregnancyDate'])) {
            $deliverySet['pregnancy_date'] = $deliveryInfo['pregnancyDate'] = $consumer['last_menstrual'];
        }
        if (empty($deliveryInfo['groupLabel'])) {
            $deliverySet['group_label'] = $deliveryInfo['groupLabel'] = $consumer['group_label'];
        }
        if (empty($deliveryInfo['registrationNumber'])) {
            $deliverySet['registration_number'] = $deliveryInfo['registrationNumber'] = $consumer['registration_number'];
        }
        if (floatval($deliveryInfo['pregnancyWeight']) <= 0) {
            $deliverySet['pregnancy_weight'] = $deliveryInfo['pregnancyWeight'] = $pregnancyWeight;
        }
        if (floatval($deliveryInfo['nowWeight']) <= 0) {
            $deliverySet['now_weight'] = $deliveryInfo['nowWeight'] = $nowWeight;
        }
        if (empty($deliveryInfo['births'])) {
            $deliverySet['births'] = $deliveryInfo['births'] = $consumer['births'];
        }

        $deliveryInfo['groupLabelStr'] = !empty($deliveryInfo['groupLabel']) ? Constant::GROUP_LIST[$deliveryInfo['groupLabel']] : '';
        if ($deliverySet) $model->updateCommon('t_delivery_result', ['id' => $deliveryId], $deliverySet);

        if ($deliveryInfo['isBorn'] == 1) {
            if (!empty($deliveryInfo['deliveryResult'])) $deliveryResultString = Constant::CONSUMER_DELIVERY_RESULT_ENUM[$deliveryInfo['deliveryResult']];
            if (isset($deliveryInfo['deliveryMethod'])) $deliveryMethodString = Constant::CONSUMER_DELIVERY_METHOD_ENUM[$deliveryInfo['deliveryMethod']];
        } else {
            $gestationalWeek = gestationalWeek($deliveryInfo['pregnancyDate']);
            if (!empty($deliveryInfo['pregnancyDate'])) $dueDate = dueDate($deliveryInfo['pregnancyDate']);
        }
        $deliveryInfo['deliveryMethodString'] = $deliveryMethodString;
        $deliveryInfo['deliveryResultString'] = $deliveryResultString;
        $deliveryInfo['gestationalWeek'] = $gestationalWeek;
        $deliveryInfo['dueDate'] = $dueDate;
        $deliveryInfo['bmi'] = CalculatUtil::bmi($consumer['height'], $pregnancyWeight);

        $babyField = 'case gender when 1 then "男" when 2 then "女" else "未知" end as genderString, 
                                        gender, born_weight bornWeight';
        $deliveryInfo['babyList'] = $this->fetchBabyListByDelivery($deliveryId, $babyField);

        if ($docInfo) {
            $StudioModel = new StudioModel();
            $interventionNum = $StudioModel->countInterventionNum($consumerId, $docInfo['hospital_id'], $docInfo['department_id'], Constant::PREGNANCY_STATE[1], $deliveryId);
            $pregnantNum = $StudioModel->countInterventionNum($consumerId, $docInfo['hospital_id'], $docInfo['department_id'], Constant::PREGNANCY_STATE[0], $deliveryId);

            $deliveryInfo['interventionNum'] = $interventionNum;
            $deliveryInfo['pregnantNum'] = $pregnantNum;

            //临床诊断
            $deliveryInfo['clinicalList'] = (new ClinicalModel())->selectClinicalByDelivery($consumerId, $deliveryId);

            $warningWhere = ['is_delete' => 0, 'op_status' => 0, 'delivery_id' => $deliveryId];
            $weightWarning = $model->queryCommonOrder('t_consumer_warning', $warningWhere, 'weight_warning, operation_type', 'create_time desc');
            $deliveryInfo['weightWarning'] = $weightWarning ? ($weightWarning['operation_type'] == 1 ? 0 : $weightWarning['weight_warning']) : 0;

            $bloodSign = 0;
            $permissions = (new PermissionsService())->getUserPermissions($consumerId);
            if ($permissions['blood_suger_warning'] == 1) {
                $logBlood = $model->countCommon('t_log_blood_sugar',
                    ['consumer_id' => $consumerId, 'delivery_id' => $deliveryId, 'is_sign' => 1, 'is_delete' => 0, 'record_date' => date('Y-m-d', time())]);
                $deliveryInfo['bloodSign'] = $logBlood == 0 ? 0 : 1;
            }
            $deliveryInfo['bloodSign'] = $bloodSign;
        }

        //未处理报告数
        $deliveryInfo['untreatedReportCount'] = (new ReportCollectService())->fetchUnReportCount($consumerId, $deliveryId);

        return $deliveryInfo;
    }

    /**
     * 更新指定胎次信息
     */
    public function updateDelivery(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['deliveryId'])) return ['code' => 710001, 'msg' => '胎次信息传入失败'];

            $model = new Weixin();
            $where = [
                'id' => $params['deliveryId'],
                'is_delete' => 0
            ];
            $delivery = $model->queryCommon('t_delivery_result', $where, '*');
            if (!$delivery) return ['code' => 710002, 'msg' => '未找到对应的胎次信息'];

            $consumer = $model->queryCommon('t_wx_consumer_info', ['id' => $delivery['consumer_id']], 'height, births, id');
            if (!$consumer) return ['code' => 710002, 'msg' => '未找到对应的用户信息'];

            $isBorn = !empty($params['is_born']) ? $params['is_born'] : $delivery['is_born'];

            $set = [];
            $consumerSet = [];
            $isWeight = FALSE;
            if (isset($params['deliveryMethod'])) $set['delivery_method'] = $params['deliveryMethod'];
            if (isset($params['deliveryResult'])) $set['delivery_result'] = $params['deliveryResult'];
            if (isset($params['fastingPlasmaGlucose'])) $set['fasting_plasma_glucose'] = $params['fastingPlasmaGlucose'];
            if (isset($params['oneHourBloodGlucose'])) $set['one_hour_blood_glucose'] = $params['oneHourBloodGlucose'];
            if (isset($params['twoHourBloodGlucose'])) $set['two_hour_blood_glucose'] = $params['twoHourBloodGlucose'];
            if (isset($params['pregnancyDate'])) {
                $set['pregnancy_date'] = $params['pregnancyDate'];
                $consumerSet['last_menstrual'] = $params['pregnancyDate'];
                $isWeight = TRUE;
            }
            if (isset($params['deliveryTime'])) $set['delivery_time'] = date('Y-m-d', strtotime($params['deliveryTime']));
            if (isset($params['registrationNumber'])) {
                $set['registration_number'] = $params['registrationNumber'];
                $consumerSet['registration_number'] = $params['registrationNumber'];
            }
            if (isset($params['pregnancyWeight'])) {
                $set['pregnancy_weight'] = $params['pregnancyWeight'];
                $delivery['pregnancy_weight'] = $params['pregnancyWeight'];
                $consumerSet['pregnancy_weight'] = $params['pregnancyWeight'];
                $isWeight = TRUE;
            }
            if (isset($params['nowWeight'])) {
                $set['now_weight'] = $params['nowWeight'];
                $consumerSet['now_weight'] = $params['nowWeight'];
                $isWeight = TRUE;
            }
            if (isset($params['births'])) {
                $set['births'] = $params['births'];
                $delivery['births'] = $params['births'];
                $consumerSet['births'] = $params['births'];
            }

            $pregnancyDate = !empty($params['pregnancyDate']) ? $params['pregnancyDate'] : $delivery['pregnancy_date'];
            $deliveryTime = !empty($params['deliveryTime']) ? $params['deliveryTime'] : $delivery['delivery_time'];
            if (strtotime($deliveryTime) > time()) return ['code' => 710002, 'msg' => '分娩日期不能超过当天'];
            if ($pregnancyDate && $deliveryTime && strtotime($pregnancyDate) > strtotime($deliveryTime)) {
                return ['code' => 710002, 'msg' => '分娩时间必须在怀孕日期之后'];
            }
            if (!$isBorn) {
                $cbWhere = [
                    ['consumer_id', '=', $delivery['consumer_id']],
                    ['is_delete', '=', 0],
                    ['delivery_time', '>=', $params['pregnancyDate']],
                ];
                if ($model->queryCommon('t_delivery_result', $cbWhere, 'id')) {
                    return ['code' => 710002, 'msg' => '怀孕日期不能在上个胎次之前'];
                }
            }

            if (!empty($set['delivery_result'])) {
                $set['is_born'] = 1;
                $consumerSet['pregnancy_weight'] = NULL;
                $consumerSet['born_weight'] = NULL;
                $consumerSet['last_menstrual'] = NULL;
                $consumerSet['due_date'] = NULL;
                $consumerSet['is_evaluation'] = 0;
                $consumerSet['is_audit'] = 0;
                $consumerSet['pregnancy_state'] = Constant::PREGNANCY_STATE[0];
            }
            if ($set) $model->updateCommon('t_delivery_result', ['id' => $params['deliveryId']], $set);

            if (isset($params['babyInfo'])) {
                $lastMenstrual = isset($params['pregnancyDate']) ? $params['pregnancyDate'] : $delivery['pregnancy_date'];
                $deliveryTime = isset($params['deliveryTime']) ? $params['deliveryTime'] : $delivery['delivery_time'];

                $week = week($lastMenstrual, strtotime($deliveryTime));
                $model->updateCommon('t_delivery_baby_info', ['delivery_id' => $params['deliveryId']], ['is_delete' => 1]);
                list($babyInfo, $deliveryTotal, $macrosomiaNum, $prematureOrInfant) = $this->babyInfo($params['babyInfo'], $params['deliveryId'], $week);
                if ($babyInfo) $model->insertAllCommon('t_delivery_baby_info', $babyInfo);
                $model->updateCommon('t_delivery_result', ['id' => $params['deliveryId']],
                    [
                        'delivery_total' => $deliveryTotal,
                        'macrosomia_num' => $macrosomiaNum,
                        'premature_or_infant' => $prematureOrInfant,
                    ]);
            }

            $currentBirthId = findConsumerLastDeliveryId($delivery['consumer_id']);
            if ($params['deliveryId'] == $currentBirthId || $currentBirthId == 0) {
                if ($consumerSet) {
                    $model->updateCommon('t_wx_consumer_info', ['id' => $delivery['consumer_id']], $consumerSet);
                    isset($consumerSet['births']) && $consumer['births'] = $consumerSet['births'];
                    LogHandleModel::consumerUpdate($delivery['consumer_id'], __METHOD__, $params['deliveryId'], $consumer, $consumerSet);
                    if (!empty($consumerSet['pregnancy_state'])) {
                        Cache::store('redis')->set(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $delivery['consumer_id']), 0);
                    }
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        if ($isWeight) {
            $this->recordConsumerWeight($delivery['consumer_id'], $params['deliveryId'], $params['nowWeight'], '', $model);
            $this->initDeliveryWeight($delivery['consumer_id'], $params['deliveryId'], $consumer['height'], $params['pregnancyWeight'], $params['pregnancyDate'], $model);
            if ($delivery['births'] == 1) {
                $curveWeight = (new WeightService())->lastCurveWeight($delivery['consumer_id'], $params['deliveryId']);
                $consumerModel = new WxConsumerInfoModel();
                $consumerModel->id = $consumer['id'];
                $consumerModel->height = $consumer['height'];
                $consumerModel->pregnancy_weight = $delivery['pregnancy_weight'];
                (new EventService())->sendEvent('weight_warning', ['consumer' => $consumerModel, 'weightChange' => $curveWeight['weightChange'], 'gestationAge' => $curveWeight['gestationAge']], $params['deliveryId']);
            }
        }

        return ['code' => 200, 'msg' => ''];
    }

    //工具记录
    private function fetchRecordsByDelivery($consumerId, $deliveryId, $date)
    {
        $result = [];

        $model = new Weixin();
        $tsql = " where r.consumer_id = {$consumerId} and r.delivery_id = {$deliveryId} 
                    and r.record_date = '{$date}' and r.is_delete = 0";

        //体重
        $weightSql = "select weight from t_consumer_weight r " . $tsql;
        $weightRes = $model->queryBySql($weightSql);
        if ($weightRes) $result[] = ['type' => 'weight', 'data' => $weightRes, 'icon' => Constant::CONSUMER_DELIVERY_RECORD_ICON['weight']];

        //膳食
        $dSql = "select total_kcal totalKcal, target_kcal targetKcal from t_user_kcal_summary r " . $tsql;
        $dRes = $model->queryBySql($dSql);
        if ($dRes) $result[] = ['type' => 'kacl', 'data' => $dRes, 'icon' => Constant::CONSUMER_DELIVERY_RECORD_ICON['kacl']];

        //运动
        $sportSql = "select r.record_key recordKey, r.record_value recordValue from t_user_record_result r 
                    inner join t_user_indicator i on i.indicator_code = r.record_type " . $tsql . " 
                    and i.report_code = 'motion_record' and r.op_status = 0 order by r.create_time ";
        $sportRes = $model->queryBySql($sportSql);
        if ($sportRes) $result[] = ['type' => 'sport', 'data' => $sportRes, 'icon' => Constant::CONSUMER_DELIVERY_RECORD_ICON['sport']];

        //血糖
        $bsSql = "select r.record_value recordValue, r.value_unit valueUnit, i.indicator_name indicatorName, '毫摩尔/升' zhValueUnit 
                            from t_user_record_result r 
                            inner join t_user_indicator i on i.indicator_code = r.record_type  " . $tsql . "
                            and i.report_code = 'blood_sugar_record' and r.record_value is not null 
                            order by i.sort desc,  r.create_time";
        $bsRes = $model->queryBySql($bsSql);
        if ($bsRes) $result[] = ['type' => 'bloodSugar', 'data' => $bsRes, 'icon' => Constant::CONSUMER_DELIVERY_RECORD_ICON['bloodSugar']];

        //血压
        $bpSql = "select record_time time, high_pressure highPressure, low_pressure lowPressure  
                    from t_consumer_blood_pressure_record r " . $tsql . " order by record_time";
        $bpRes = $model->queryBySql($bpSql);
        if ($bpRes) $result[] = ['type' => 'bloodPressure', 'data' => $bpRes, 'icon' => Constant::CONSUMER_DELIVERY_RECORD_ICON['bloodPressure']];

        return $result;
    }


    public function findDeliveryCycle($deliveryId = 0)
    {
        $pregnancyDate = '';
        $deliveryDate = '';

        if ($deliveryId) {
            $deliveryWhere = ['id' => $deliveryId, 'is_delete' => 0];
            $delivery = (new Weixin())->queryCommon('t_delivery_result', $deliveryWhere, 'pregnancy_date, delivery_time');

            if ($delivery) {
                $pregnancyDate = $delivery['pregnancy_date'];
                $deliveryDate = $delivery['delivery_time'];
            }
        }

        return [$pregnancyDate, $deliveryDate];
    }


    public function fetchConsumerDeliveryStatus($consumerId = 0)
    {
        $haveDelivery = 0;
        $age = '非孕期';
        $deliveryDate = '';

        if ($consumerId) {
            $delivery = $this->findLastBirth($consumerId, 'is_born, pregnancy_date, delivery_time, delivery_result');
            if ($delivery) {
                $haveDelivery = 1;
                $deliveryDate = $delivery['delivery_time'];
                if ($delivery['is_born'] == 0 && $delivery['pregnancy_date']) {             //未出生 - 孕周
                    $age = gestationalWeek($delivery['pregnancy_date']);
                } else if ($delivery['is_born'] == 1 && $deliveryDate && $delivery['delivery_result'] < 4) {
                    $days = DateUtil::strDateDiff(date('Y-m-d'), $deliveryDate) + 1;
                    if ($days <= 42) $age = '产后' . $days . '天';
                }
            }
        }

        return [$haveDelivery, $age, $deliveryDate];
    }
}