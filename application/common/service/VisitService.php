<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/7 14:35
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\VisitModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\VisitGroupHospitalModel;
use app\doctor\model\VisitGroupModel;
use app\doctor\model\WxPushnoticebatchModel;
use app\utils\BaseUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\Send;
use think\facade\Cache;
use think\facade\Env;
use think\facade\Log;

class VisitService
{

    use Send;

    public function checkVisitLimit($relOutpatientId, $appointmentDate, $type)
    {
        $flag = (new EventService())->sendEvent('check_visit_limit',
            [
                'outpatientId'    => $relOutpatientId,
                'appointmentDate' => $appointmentDate,
                'type'            => $type
            ]
        );

        if ( !$flag) {
            self::returnMsg(5009);
        }
    }

    /**
     * 方法描述 : 随访预约日期
     *
     * @param $num : 比较大小
     * @param $strDate : 当前日期
     * @return array : 返回数组
     * @author   zhd
     * @datetime 2021-01-07 15:44:30
     */
    public function appointmentArray($num, $strDate)
    {
        $date = [];

        if ($num >= 7) {
            $date[0] = DateUtil::dateBefore($strDate, 1);
            $date[1] = DateUtil::dateBefore($strDate, 3);
            $date[2] = DateUtil::dateBefore($strDate, 7);
        } else if ($num >= 3 && $num < 7) {
            $date[0] = DateUtil::dateBefore($strDate, 1);
            $date[1] = DateUtil::dateBefore($strDate, 3);
        } else if ($num >= 0 && $num < 3) {

            $date[0] = DateUtil::dateBefore($strDate, 1);
        }

        return $date;
    }

    /**
     * 方法描述 : 添加随访通知信息
     *
     * @param $pushModelArray : 随访数组
     * @param $param : 入参
     * @author   zhd
     * @datetime 2021-01-07 15:46:30
     */
    public function addPushNoticeBatch($pushModelArray, $param)
    {
        //添加随访通知
        for ($i = 0; $i < count($pushModelArray); $i++) {
            $wxPushnoticebatchModel                 = new WxPushnoticebatchModel();
            $wxPushnoticebatchModel->visit_id       = $param['visitId'];
            $wxPushnoticebatchModel->target_id      = $param['consumer_id'];
            $wxPushnoticebatchModel->user_type      = 1;
            $wxPushnoticebatchModel->operate_remark = "添加随访记录";
            $wxPushnoticebatchModel->temp_id        = "visit_template";
            $wxPushnoticebatchModel->push_time      = $pushModelArray[$i];

            $wxPushnoticebatchModel->save();
        }
    }

    public function switchTime($visitType)
    {
        switch ($visitType) {
            case 1:
                return '09:00:00';
                break;
            case 2:
                return '14:00:00';
                break;
            default:
                return '';
                break;
        }
    }

    public function getVisitNum($relOutpatient, $date)
    {
        $result = [
            1 => ['todayNum' => 0],
            2 => ['todayNum' => 0],
        ];

        // 查询随访预约信息
        $visitModel = new VisitModel();
        $data       = $visitModel->countVisitNum($relOutpatient, $date);
        if ( !empty($data)) {
            foreach ($data as $item => $value) {
                if ($value['visitType'] === 0 || $value['visitType'] === 1) {
                    $result[1]['todayNum'] += $value['num'];
                }
                if ($value['visitType'] === 2) {
                    $result[2]['todayNum'] += $value['num'];
                }
            }
        }

        // 查询随访人数限制信息
        $weiXin = new Weixin();
        $limit  = $weiXin->queryCommon('t_visit_limit', ['hospital_outpatient_id' => $relOutpatient, 'is_open' => 0, 'is_delete' => 0], 'am_num amNum, pm_num pmNum, num');

        if ( !empty($limit)) {
            $result[1]['limitNum'] = $limit['amNum'] == NULL ? '∞' : $limit['amNum'];
            $result[2]['limitNum'] = $limit['pmNum'] == NULL ? '∞' : $limit['pmNum'];
        } else {
            $result[1]['limitNum'] = '∞';
            $result[2]['limitNum'] = '∞';
        }

        $res = [
            'num'      => $result[1]['todayNum'] + $result[2]['todayNum'],
            'limitNum' => $limit['num'] ? $limit['num'] : 0,
        ];

        return $res;
    }


    /**
     * 清空群发随访筛选项
     *
     * @param int $type 类型 - 0：全部；1：基础筛选；2：追加筛选
     *
     */
    public function clearGroupOption($doctorId = 0, $type = 0)
    {
        if ( !$doctorId) return FALSE;

        $clearArr = [
            sprintf(Constant::VISIT_GROUP_PARAMS, $doctorId),
            sprintf(Constant::VISIT_GROUP_BASE_CONSUMER, $doctorId),
            sprintf(Constant::VISIT_GROUP_BASE_OPENID, $doctorId),
            sprintf(Constant::VISIT_GROUP_ADD_CONSUMER, $doctorId),
            sprintf(Constant::VISIT_GROUP_ADD_OPENID, $doctorId)
        ];

        switch ($type) {
            case 1:
                unset($clearArr[3]);
                unset($clearArr[4]);
                break;
            case 2:
                unset($clearArr[0]);
                unset($clearArr[1]);
                unset($clearArr[2]);
                break;
        }

        if ($clearArr) {
            foreach ($clearArr as $k) {
                Cache::store('redis')->rm($k);
            }
        }

        return TRUE;
    }


    /**
     * 获取群发随访记录
     */
    public function getGroupList(array $params)
    {
        if (empty($params['hospitalId']) || empty($params['doctorId'])) return [];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;
        $table    = 't_group_visit_record';
        $field    = 'id, content, param, add_consumer addConsumer, send_count sendCount, send_date sendDate, create_time';
        $order    = 'create_time desc';
        $where    = [
            'hospital_id' => $params['hospitalId'],
//            'doctor_id'   => $params['doctorId']
        ];

        $model = new Weixin();
        $res   = $model->selectCommon($table, $where, $field, $page, $pageSize, $order)->toArray();
        if ( !empty($res['data'])) {
            $consumerArr = [];
            foreach ($res['data'] as &$d) {
                if ($d['addConsumer']) {
                    $addConsumer         = explode(',', $d['addConsumer']);
                    $d['addConsumerArr'] = $addConsumer;
                    $consumerArr         = array_merge($consumerArr, $addConsumer);
                }
                unset($d['addConsumer']);
            }

            $consumerNameRes = [];
            if ($consumerArr) {
                $consumerIds = implode(',', array_unique($consumerArr));

                $cSql = "select id, real_name from t_wx_consumer_info where id in ({$consumerIds})";
                $cRes = $model->queryBySql($cSql);
                foreach ($cRes as $r) {
                    $consumerNameRes[$r['id']] = $r['real_name'];
                }
            }

            foreach ($res['data'] as &$row) {
                $row['param']    = !empty($row['param']) ? json_decode($row['param'], TRUE) : [];
                $row['sendTime'] = date('H:i', strtotime($row['create_time']));
                $row['sendDate'] = date('Y年m月d日', strtotime($row['sendDate']));
                unset($row['create_time']);
                $nameArr = [];
                if ( !empty($row['addConsumerArr'])) {
                    foreach ($row['addConsumerArr'] as $r) {
                        if ( !empty($consumerNameRes[$r])) $nameArr[] = $consumerNameRes[$r];
                    }
                }
                unset($row['addConsumerArr']);
                $row['addConsumerNameArr'] = $nameArr;
            }
        }

        //获取医院发送剩余次数
        $surplusSendCount = (new VisitGroupHospitalModel())->getSurplusCount($params['hospitalId']);
        //获取今日剩余发送用户数
        //$surplusDayNum = (new VisitGroupModel())->getSurplusDayNum($params['hospitalId']);

        return ['list' => $res, 'surplusSendCount' => $surplusSendCount];
    }


    /**
     * 随访群发筛选
     */
    public function fetchGroupConsumer(array $params, $hospitalId = 0, $doctorId = 0)
    {
        try {
            if ( !$hospitalId || !$doctorId) return 0;

            $model = new Weixin();
            $flag  = 0;

            $whereSql = " where consumer.register_status = 1 and consumer.is_delete = 0 
             and wu.is_delete = 0 and wu.subscribe_status = 1 and wu.user_type = 1 
             and hospital.id = {$hospitalId}";
            $sql      = "select consumer.id, wu.openid from t_wx_consumer_info consumer
                    inner join t_wx_user_info  wu on wu.id = consumer.user_id 
                    inner join t_attention attention on attention.attention_user = consumer.id and attention.is_delete = 0 
                    inner join t_hospital_outpatient hospitalOutpatient on hospitalOutpatient.id = attention.attention_source and hospitalOutpatient.is_delete = 0 
                    inner join t_hospital hospital on hospital.id = hospitalOutpatient.hospital_id ";

            //疾病(标签)分组
            if ( !empty($params['illnessGroup'])) {
                $sql          .= " left join t_consumer_illness illness on illness.consumer_id = consumer.id 
                                and illness.op_status = 0 and  illness.is_delete = 0 
                                and illness.delivery_id = (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1)";
                $illnessSql   = "";
//                $illnessRes   = Constant::ILLNESS_GROUP;
                $illnessGroup = !is_array($params['illnessGroup']) ? json_decode($params['illnessGroup'], TRUE) : $params['illnessGroup'];
                foreach ($illnessGroup as $k => $v) {
                    if ( !$v) continue;

                    $groupSql = "";
                    if ($k == 'risk') {
                        $rSql = "";
                        $sql  .= " inner join t_risk_screening_result risk on risk.consumer_id = consumer.id and risk.is_delete = 0
                            and risk.delivery_id = (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1) ";
                        foreach ($v as $v1) {
                            $rp = $rSql ? " or " : "";

                            if ( !empty($v1['illnessLabel'])) {
                                $illnessLabel = is_array($v1['illnessLabel']) ? implode("','", $v1['illnessLabel']) : $v1['illnessLabel'];
                                $rSql         .= " $rp illness.illness_label in ('{$illnessLabel}')";
                                continue;
                            }
                            if ($v1['type'] == Constant::ALL) {
                                $rSql .= " $rp risk.id > 0 ";
                                continue;
                            } else if ($v1['type'] == Constant::LOW_RISK_GROUP) {
                                $rSql .= " $rp risk.group_label = '" . Constant::LOW_RISK_GROUP . "'";
                                continue;
                            } else if ($v1['type'] == Constant::OTHER_DISEASE_GROUP) {
                                $rSql .= " $rp risk.group_label = '" . Constant::OTHER_DISEASE_GROUP . "'";
                            } else if ($v1['type'] == Constant::DISEASE_GROUP) {
                                $rSql .= " $rp risk.group_label = '" . Constant::DISEASE_GROUP . "'";
                            } else if ($v1['type'] == Constant::HIGH_RISK_GROUP) {
                                $rSql .= " $rp risk.group_label = '" . Constant::HIGH_RISK_GROUP . "'";
                                //if ($highIllnessLabs) $groupSql .= " and illness.illness_label in ('{$highIllnessLabs}')";
                                continue;
                            }
                        }
                        if ($rSql) {
                            $rSql     = " and ( " . $rSql . ")";
                            $groupSql .= $rSql;
                        }
                    } else {
                        if ($k == 'ffq') {
                            $sql .= " left join t_ffq_questionnaire_result ffq on ffq.consumer_id = consumer.id 
                                and ffq.is_delete = 0 
                                and ffq.delivery_id = (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1)";
                        }
                        $fSql = "";
                        foreach ($v as $v1) {
                            $rp = $fSql ? " or " : "";

                            if ( !empty($v1['illnessLabel'])) {
                                $illnessLabel = is_array($v1['illnessLabel']) ? implode("','", $v1['illnessLabel']) : $v1['illnessLabel'];
                                $fSql         .= " $rp illness.illness_label in ('{$illnessLabel}')";
                                continue;
                            }
                            if ($v1['type'] == Constant::ALL) {
                                if ($k == 'ffq') {
                                    $fSql .= " $rp ffq.id > 0";
                                } else {
                                    $fSql = "";
                                }
                                continue;
                            } else if ($v1['type'] == Constant::LOW_RISK_GROUP) {
                                $fSql .= " $rp consumer.group_label = '" . Constant::LOW_RISK_GROUP . "'";
                                //if ($highIllnessLabs) $groupSql .= " and illness.illness_label not in ('{$highIllnessLabs}')";                                continue;
                            } else if ($v1['type'] == Constant::OTHER_DISEASE_GROUP) {
                                $fSql .= " $rp consumer.group_label = '" . Constant::OTHER_DISEASE_GROUP . "'";
                            } else if ($v1['type'] == Constant::DISEASE_GROUP) {
                                $fSql .= " $rp consumer.group_label = '" . Constant::DISEASE_GROUP . "'";
                            } else if ($v1['type'] == Constant::HIGH_RISK_GROUP) {
                                $fSql .= " $rp consumer.group_label = '" . Constant::HIGH_RISK_GROUP . "'";
                                //if ($highIllnessLabs) $groupSql .= " and illness.illness_label in ('{$highIllnessLabs}')";
                                continue;
                            }
                        }
                        if ($fSql) {
                            $fSql     = " and (" . $fSql . ")";
                            $groupSql .= $fSql;
                        }
                    }

                    if ($groupSql) $illnessSql .= $groupSql;
                }
                if ($illnessSql) {
                    $whereSql .= $illnessSql;
                    $flag     = 1;
                }
            }
//            print_r($whereSql);exit();
            //孕育状态
            $pregnancyState    = Constant::PREGNANCY_STATE;
            if ( !empty($params['pregnancyState'])) {
                $pregnancyStateArr = explode(',', $params['pregnancyState']);
                $pSql              = "";
                foreach ($pregnancyStateArr as $p) {
                    if ($p == 4) {            //非孕期
                        if ($pSql) {
                            $pSql .= " or consumer.pregnancy_state = '{$pregnancyState[0]}'";
                        } else {
                            $pSql .= " and ( consumer.pregnancy_state = '{$pregnancyState[0]}' ";
                        }
                    } else {
                        list($s, $e) = pregnancyPhase($p);
                        if ($pSql) {
                            $pSql .= " or ( consumer.pregnancy_state = '{$pregnancyState[1]}' 
                                and consumer.last_menstrual > '{$s}' and consumer.last_menstrual <= '{$e}' ) ";
                        } else {
                            $pSql .= " and ( (consumer.pregnancy_state = '{$pregnancyState[1]}' 
                                and consumer.last_menstrual > '{$s}' and consumer.last_menstrual <= '{$e}') ";
                        }
                    }
                }
                if ($pSql) {
                    $whereSql .= $pSql . " )";
                    $flag     = 1;
                }
            } else {
                // 过滤所有超过42周的患者
                $start = 7 * 42;
                $s = date('Y-m-d', strtotime("- {$start} days", time()));
                $whereSql .= " and (consumer.pregnancy_state = '{$pregnancyState[0]}' or
                 (consumer.pregnancy_state = '{$pregnancyState[1]}' and consumer.last_menstrual > '{$s}'))";
            }

            //患者标签
            if ( !empty($params['tags'])) {
                $sql .= " inner join t_consumer_tags tags on tags.consumer_id = consumer.id and tags.tag_id in ({$params['tags']})";
                $flag     = 1;
            }

            //增重状态
            if ( !empty($params['weightState'])) {
                switch ($params['weightState']) {
                    case 1:                         //增重异常未处理
                        $sql      .= " inner join t_consumer_warning warning on warning.consumer_id = consumer.id and warning.is_delete = 0 and warning.op_status = 0
                                AND  `warning`.delivery_id = (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1) 
                                inner join t_log_warning_push warningPush on warningPush.consumer_id = consumer.id AND warningPush.is_delete = 0 
                AND  `warningPush`.delivery_id = (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1) 
                AND TIMESTAMPDIFF(WEEK,consumer.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),'%Y-%m-%d')) = warningPush.gestational_week";
                        $whereSql .= " and warning.weight_warning = 1 and (warningPush.is_push = 0 OR warningPush.is_push IS NULL)";
                        break;
                    case 2:                         //当前孕周未记录
                        $sql      .= " inner join t_consumer_pregnancy_weight weight on weight.consumer_id = consumer.id 
                        and weight.op_status = 0 and weight.is_delete = 0 
                        AND  weight.delivery_id = (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1)";
                        $whereSql .= " and weight.gestation_age = TIMESTAMPDIFF(WEEK,consumer.last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),'%Y-%m-%d')) 
                            and weight.weight_change IS NULL";
                        break;
                    case 3:                         //未记录
                        $weightSql = "select GROUP_CONCAT(DISTINCT(w.consumer_id)) consumerId from t_wx_consumer_info consumer
                                    inner join t_wx_user_info  wu on wu.id = consumer.user_id 
                                    inner join t_attention attention on attention.attention_user = consumer.id and attention.is_delete = 0 
                                    inner join t_hospital_outpatient hospitalOutpatient on hospitalOutpatient.id = attention.attention_source and hospitalOutpatient.is_delete = 0 
                                    inner join t_hospital hospital on hospital.id = hospitalOutpatient.hospital_id 
                                    inner join t_consumer_weight w on w.consumer_id = consumer.id and w.delivery_id = 
                                     (select id from t_delivery_result where consumer_id = consumer.id and is_delete = 0 order by is_born asc, delivery_time desc, pregnancy_date desc, id desc limit 1) 
                                    where hospital.id = {$hospitalId} and w.is_delete = 0 
                                        and wu.is_delete = 0 and wu.subscribe_status = 1 and wu.user_type = 1 ";
                        $weightRes = $model->queryBySql($weightSql);
                        if ($weightRes) $whereSql .= " and consumer.id not in ({$weightRes[0]['consumerId']})";
                        break;
                }
                $flag = 1;
            }

            //注册时间
            if ( !empty($params['regStartTime']) && !empty($params['regEndTime'])) {
                $whereSql .= " and consumer.reg_time >= '{$params['regStartTime']}' and consumer.reg_time <= '{$params['regEndTime']}'";
                $flag     = 1;
            }

            //check追加用户
            $addConsumers   = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_ADD_CONSUMER, $doctorId), '');
            $addConsumerArr = $addConsumers ? explode(',', $addConsumers) : [];
            $sendCount      = count($addConsumerArr);

            if ( !$flag) {
                $this->clearGroupOption($doctorId, 1);

                return $sendCount;
            }

            $sql .= $whereSql . " group by consumer.id";
            $res = $model->queryBySql($sql);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";visitGroupBaseSql:" . $sql, 'log');

            if ($res) {              //写入 redis， 等待发送时使用
                $baseConsumerArr = array_column($res, 'id');
                foreach ($baseConsumerArr as $k) {
                    if ( !in_array($k, $addConsumerArr)) $sendCount++;
                }
                Cache::store('redis')->set(
                    sprintf(Constant::VISIT_GROUP_PARAMS, $doctorId),
                    json_encode($params, JSON_UNESCAPED_UNICODE),
                    1800
                );
                Cache::store('redis')->set(
                    sprintf(Constant::VISIT_GROUP_BASE_CONSUMER, $doctorId),
                    implode(',', $baseConsumerArr),
                    1800
                );
                Cache::store('redis')->set(
                    sprintf(Constant::VISIT_GROUP_BASE_OPENID, $doctorId),
                    implode(',', array_column($res, 'openid')),
                    1800
                );
            }

            return $sendCount;
        } catch (\Exception $e) {
            print_r($e);
            exit();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return 0;
        }
    }

    /**
     * 追加随访群发用户
     */
    public function addGroupConsumer(array $params, $doctorId = 0)
    {
        try {
            if ( !$doctorId) return 0;

            $baseConsumers   = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_BASE_CONSUMER, $doctorId), '');
            $baseConsumerArr = $baseConsumers ? explode(',', $baseConsumers) : [];

            $baseCount = count($baseConsumerArr);

            if (empty($params['consumerIds'])) {
                $this->clearGroupOption($doctorId, 2);

                return $baseCount;
            }

            $sql              = "select consumer.id, wu.openid from t_wx_consumer_info consumer
                    inner join t_wx_user_info  wu on wu.id = consumer.user_id 
                    where consumer.id in({$params['consumerIds']}) 
                    group by consumer.id ";
            $res              = (new Weixin())->queryBySql($sql);
            $addConsumerIdRes = array_column($res, 'id');
            if ($res) {
                Cache::store('redis')->set(
                    sprintf(Constant::VISIT_GROUP_ADD_CONSUMER, $doctorId),
                    implode(',', $addConsumerIdRes),
                    1800
                );
                Cache::store('redis')->set(
                    sprintf(Constant::VISIT_GROUP_ADD_OPENID, $doctorId),
                    implode(',', array_column($res, 'openid')),
                    1800
                );
            }

            foreach ($addConsumerIdRes as $id) {
                if ( !in_array($id, $baseConsumerArr)) $baseCount++;
            }

            return $baseCount;
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return 0;
        }
    }

    /**
     * 发送群发随访
     */
    public function sendVisitGroup(array $params, $hospitalId = 0, $doctorId = 0, $hospitalName = '', $outpatientName = '')
    {
        try {
            if ( !$doctorId) return ['code' => 810001, 'msg' => '医生信息获取失败'];
            if (empty($params['content'])) return ['code' => 810002, 'msg' => '发送内容不能为空'];

            $groupParams   = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_PARAMS, $doctorId));
            $baseConsumers = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_BASE_CONSUMER, $doctorId));
            $baseOpenids   = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_BASE_OPENID, $doctorId));
            $addConsumers  = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_ADD_CONSUMER, $doctorId));
            $addOpenids    = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_ADD_OPENID, $doctorId));

            if ($baseConsumers || $addConsumers) {
                $baseConsumerArr = $baseConsumers ? explode(',', $baseConsumers) : [];
                $addConsumerArr  = $addConsumers ? explode(',', $addConsumers) : [];
                $sendConsumerArr = array_unique(array_merge($baseConsumerArr, $addConsumerArr));
                $sendCount       = count($sendConsumerArr);

                //加入发送记录
                $sendContent = json_encode($params['content'], JSON_UNESCAPED_UNICODE);
                $record      = [
                    'hospital_id'  => $hospitalId,
                    'doctor_id'    => $doctorId,
                    'content'      => $sendContent,
                    'param'        => $groupParams,
                    'consumer'     => $baseConsumers,
                    'add_consumer' => $addConsumers,
                    'send_count'   => $sendCount,
                    'send_date'    => date('Y-m-d')
                ];
                (new VisitGroupModel())->addData($record);

                //记录站内消息
//                $vsContent = Constant::VISIT_GROUP_TEMPLATE_CONTENT;
                $msgData = [];
                $msgRow  = [
                    'message_type'    => Constant::VISIT_GROUP_TEMPLATE,
                    'message_title'   => '随访提醒',
                    'message_content' => $sendContent,
                    'message_url'     => ''
                ];
                foreach ($sendConsumerArr as $cid) {
                    if ($cid) {
                        $msgRow['consumer_id'] = $cid;
                        $msgRow['delivery_id'] = findConsumerLastDeliveryId($cid);

                        $msgData[] = $msgRow;
                    }
                }
                (new Weixin())->insertAllCommon('t_message_center', $msgData);

                $baseOpenidArr = $baseOpenids ? explode(',', $baseOpenids) : [];
                $addOpenidArr  = $addOpenids ? explode(',', $addOpenids) : [];
                $allOpenidArr  = array_unique(array_merge($baseOpenidArr, $addOpenidArr));
                if ($allOpenidArr) {             //异步推送
                    $host       = Env::get('APP_ADMIN_URL') . '/v1/doctor/tools/visit/group/send';
                    $asyncParam = [
                        'openids'        => implode(',', $allOpenidArr),
                        'outpatientName' => $outpatientName,
                        'hospitalName'   => $hospitalName,
                        ''
                    ];

                    $return = curlByPost($host, $asyncParam, [], 1);
                    Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . json_encode($asyncParam) . ";return:" . $return, 'log');
                }
            }

            (new VisitGroupHospitalModel())->subSurplusCount($hospitalId);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 随访群发（再来一次）
     */
    public function sendAgain($id = 0, $hospitalId = 0, $doctorId = 0)
    {
        if ( !$id || !$hospitalId || !$doctorId) return ['code' => 810001, 'msg' => '参数传入失败'];

        $model = new Weixin();

        $where    = ['id' => $id];
        $field    = 'content, param, add_consumer addConsumer';
        $sendItem = $model->queryCommon('t_group_visit_record', $where, $field);
        if ( !$sendItem) return ['code' => 810002, 'msg' => '发送记录获取失败'];

        $fetchParam = !empty($sendItem['param']) ? json_decode($sendItem['param'], TRUE) : [];
        $sendCount  = $this->fetchGroupConsumer($fetchParam, $hospitalId, $doctorId);

        $baseConsumers   = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_BASE_CONSUMER, $doctorId), '');
        $baseConsumerArr = $baseConsumers ? explode(',', $baseConsumers) : [];

        $addConsumerArr = [];
        $cRes           = [];
        if ( !empty($sendItem['addConsumer'])) {
            $addConsumerArr = explode(',', $sendItem['addConsumer']);

            $cSql = "select c.id, c.real_name, w.openid 
                    from t_wx_consumer_info c 
                    inner join t_wx_user_info w on w.id = c.user_id 
                        where c.id in ({$sendItem['addConsumer']})";
            $cRes = $model->queryBySql($cSql);

            Cache::store('redis')->set(
                sprintf(Constant::VISIT_GROUP_ADD_CONSUMER, $doctorId),
                $sendItem['addConsumer'],
                1800
            );
            Cache::store('redis')->set(
                sprintf(Constant::VISIT_GROUP_ADD_OPENID, $doctorId),
                implode(',', array_column($cRes, 'openid')),
                1800
            );
        }

        foreach ($addConsumerArr as $aid) {
            if ( !in_array($aid, $baseConsumerArr)) $sendCount++;
        }

        $result = [
            'content'         => !empty($sendItem['content']) ? json_decode($sendItem['content'], TRUE) : [],
            'sendCount'       => $sendCount,
            'param'           => $fetchParam,
            'addConsumerInfo' => array_column($cRes, 'real_name')
        ];

        return ['code' => 200, 'msg' => '', 'data' => $result];
    }
}