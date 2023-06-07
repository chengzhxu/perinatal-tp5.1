<?php

namespace app\doctor\service;

use app\admin\model\HospitalModel;
use app\common\model\LogHandleModel;
use app\common\model\Weixin;
use app\doctor\model\HisSyncModel;
use think\Db;
use think\facade\Log;

class HisService
{
    private $hisConfig;

    public function __construct()
    {
        $this->hisConfig = config('app.his_config');
    }


    /**
     * check & 解析 参数
     */
    public function check(array $params)
    {
        try {
            Log::info(__METHOD__ . " - params:" . json_encode($params, JSON_UNESCAPED_UNICODE));

            $data = $this->decryptParams($params);
            Log::info(__METHOD__ . " - decryptParams:" . json_encode($data, JSON_UNESCAPED_UNICODE));
            if ( !$data) return ['code' => 710001, 'msg' => '参数解析失败'];

            if (empty($data['hospitalCode'])) return ['code' => 710002, 'msg' => '医院Code不能为空'];
            if (empty($data['mobile'])) return ['code' => 710002, 'msg' => '患者手机号不能为空'];
            $channel  = !empty($data['channel']) ? $data['channel'] : NULL;
            $pageType = !empty($data['pageType']) ? $data['pageType'] : NULL;

            LogHandleModel::his($data['hospitalCode'], $channel, $pageType, $data);

            $doctorInfo = $this->findDoctorInfo($data['hospitalCode']);
            if ( !$doctorInfo || empty($doctorInfo['token'])) $doctorInfo = $this->findDoctorInfo($data['hospitalCode'], FALSE);

//            if ( !$doctorInfo) return ['code' => 710003, 'msg' => '未找到对应的账户信息'];

            $consumerField = ['consumer.id'];
            $consumer      = (new HospitalModel())->findHospitalConsumer($data['mobile'], $data['hospitalCode'], $consumerField);

            if ( !$consumer) return ['code' => 710004, 'msg' => '没有找到对应的患者信息'];

            $model     = new Weixin();
            $flagWhere = ['hospital_id' => $data['hospitalCode'], 'is_enable' => 1];
            $storeFlag = $model->queryCommon('t_hospital_store_config', $flagWhere, 'id'); //商城标识
            $cageFlag  = $model->queryCommon('t_hospital_cage_config', $flagWhere, 'id'); //驾驶舱标识

            $doctorInfo['nickname'] = !empty($doctorInfo['realName']) ? $doctorInfo['realName'] : '';

            $result = [
                'doctorInfo'   => $doctorInfo,
                'consumerInfo' => $consumer,
                'jumpPage'     => $pageType,
                'storeFlag'    => $storeFlag ? 1 : 0,
                'cageFlag'     => $cageFlag ? 1 : 0,
            ];

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            $err = [
                'params'  => json_encode($params, JSON_UNESCAPED_UNICODE),
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    //解析参数
    public function decryptParams(array $params)
    {
        if (empty($params['data'])) return FALSE;

        $decryptData = aesDecrypt($params['data'], $this->hisConfig['cfEncryptKey']);
        if ( !$decryptData) return FALSE;

        return json_decode($decryptData, TRUE);
    }

    //获取医院主任登录信息
    public function findDoctorInfo($hospitalId = 0, $isPrincipal = TRUE)
    {
        if ( !$hospitalId) return [];

        $date = date('Y-m-d');

        $field = "userInfo.openid, userInfo.unionid, token.token, doctorInfo.real_name realName, hospital.id hospitalId, 
                hospital.name hospitalName, userInfo.head_img_url headImgUrl, doctorInfo.account_type accountType,
	            doctorInfo.id doctorId, hospital.service_expire_time serviceExpireTime, hospital.version_type versionType,
	            doctorInfo.department_id outpatientId, outpatient.outpatient_name outpatientName";

        $sql = "SELECT {$field} from `t_wx_doctor_info` doctorInfo 
                  INNER JOIN `t_wx_user_info` userInfo ON doctorInfo.user_id = userInfo.id 
                  INNER JOIN t_hospital hospital on doctorInfo.hospital_id = hospital.id and hospital.is_delete = 0 and hospital.op_status = 0
                  INNER JOIN t_outpatient outpatient on outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0
                  INNER JOIN t_hospital_outpatient  houtpatient on houtpatient.outpatient_id = outpatient.id and 
                        doctorInfo.department_id = houtpatient.outpatient_id and houtpatient.hospital_id = hospital.id and houtpatient.is_delete = 0 
                  LEFT JOIN t_log_token token on token.openid = userInfo.openid and token.is_admin = 1 and token.user_type = 0 and token.create_time > '{$date}' 
                WHERE doctorInfo.is_delete = 0 
                  AND userInfo.is_delete = 0 
                  AND userInfo.user_type = 0 
                    AND hospital.id = {$hospitalId} ";

        if ($isPrincipal) $sql .= " and doctorInfo.positional_id = 'principal' ";

        $sql .= " order by token.create_time desc limit 1";

        $res = (new Weixin())->queryBySql($sql);

        return $res ? $res[0] : [];
    }


    /**
     * 同步基础信息
     */
    public function syncConsumerBase($params)
    {
        try {
            Log::info(__METHOD__ . " - params:" . json_encode($params, JSON_UNESCAPED_UNICODE));
            if ( !$params) return FALSE;

            $data = $this->decryptParams($params);
            Log::info(__METHOD__ . " - decryptParams:" . json_encode($data, JSON_UNESCAPED_UNICODE));
            if ( !$data) return FALSE;

            if (empty($data['hospitalCode']) || empty($data['mobile'])) return FALSE;

            $field        = 'hospital.id hospitalId, consumer.id consumerId';
            $hospitalInfo = (new HospitalModel())->findHospitalByMobile($data['mobile'], $field);
            Log::info(__METHOD__ . " - hospitalInfo:" . json_encode($hospitalInfo, JSON_UNESCAPED_UNICODE));
            $model      = new Weixin();
            $hisModel   = new HisSyncModel();
            $consumer   = $this->tranceConsumer($data);
            $isUse      = HisSyncModel::USE_OFF;
            $isDone     = HisSyncModel::DONE_OFF;
            $consumerId = 0;
            if ($hospitalInfo && $hospitalInfo['hospitalId'] == $data['hospitalCode'] && $consumer) {        //匹配到医院的用户信息 - 更新
                $consumerId = $hospitalInfo['consumerId'];
                $where      = ['id' => $hospitalInfo['consumerId']];
                $flag       = $model->updateCommon('t_wx_consumer_info', $where, $consumer);
                $isUse      = HisSyncModel::USE_ON;
                if ($flag) $isDone = HisSyncModel::DONE_ON;
            }

            $hisData = [
                'consumer_id' => $consumerId,
                'params'      => json_encode($data, JSON_UNESCAPED_UNICODE),
                'type'        => HisSyncModel::TYPE_BASE,
                'is_use'      => $isUse,
                'is_done'     => $isDone
            ];
            if ( !empty($data['name'])) $hisData['real_name'] = $data['name'];
            if ( !empty($data['registrationNumber'])) $hisData['registration_number'] = $data['registrationNumber'];

            $hisWhere = [
                'mobile'      => $data['mobile'],
                'hospital_id' => $data['hospitalCode']
            ];
            $hisRow   = $hisModel->fetchRow($hisWhere);
            if ($hisRow) {
                $hisModel->updateData($hisWhere, $hisData);
            } else {
                $hisData['hospital_id'] = $data['hospitalCode'];
                $hisData['mobile']      = $data['mobile'];

                $hisModel->addData($hisData);
            }

            Log::info(__METHOD__ . " - DONE");
        } catch (\Exception $e) {
            $err = [
                'params'  => $params,
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));
        }

        return TRUE;
    }

    private function tranceConsumer($data)
    {
        if ( !$data) return [];

        $consumer = [];

        if ( !empty($data['registrationNumber'])) $consumer['registration_number'] = $data['registrationNumber'];
        if ( !empty($data['gender'])) $consumer['sex'] = $data['gender'];
        if ( !empty($data['pregnancyWeight'])) $consumer['pregnancy_weight'] = $data['pregnancyWeight'];
        if ( !empty($data['height'])) $consumer['height'] = $data['height'];
        if ( !empty($data['lastMenstrual'])) {
            $consumer['last_menstrual'] = $data['lastMenstrual'];
        } else if ( !empty($data['dueDate'])) {
            $days                       = 42 * 7;
            $consumer['last_menstrual'] = date('Y-m-d', strtotime("- {$days} days", strtotime($data['dueDate'])));
        }

        return $consumer;
    }

    private function tranceOgtt($data, $consumerId = 0, $birthId = NULL)
    {
        if ( !$data || empty($data['data']) || !is_array($data['data'])) return [];

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $ogttCode  = [1001, 1002, 1003];
        $ogttWhere = [
            ['consumer_id', '=', $consumerId],
            ['indicator_code', 'in', $ogttCode],
            ['is_delete', '=', 0],
            ['op_status', '=', 0]
        ];
        $ogttField = 'indicator_code, report_date';
        $ogttRes   = (new Weixin())->queryCommonsOrder('t_biochemical_results', $ogttWhere, $ogttField, 'report_date desc');
        $ogttArr   = [];
        foreach ($ogttRes as $o) {
            $ogttArr[$o['report_date']][] = $o['indicator_code'];
        }

        $ogttData = [];
        foreach ($data['data'] as $date => $row) {
            $ogttRows = !empty($ogttArr[$date]) ? $ogttArr[$date] : [];
            foreach ($row as $code => $val) {
                if (in_array($code, $ogttCode)) {
                    if ($ogttRows || !in_array($code, $ogttRows)) {
                        $ogttData[] = [
                            'consumer_id'       => $consumerId,
                            'delivery_id'       => $birthId,
                            'indicator_code'    => $code,
                            'report_date'       => $date,
                            'user_result_value' => $val,
                            'value_unit'        => 'mmol/L'
                        ];
                    }
                }
            }
        }

        return $ogttData;
    }


    /**
     * 同步OGTT
     */
    public function syncConsumerOgtt($params)
    {
        try {
            Log::info(__METHOD__ . " - params:" . json_encode($params, JSON_UNESCAPED_UNICODE));
            if ( !$params) return FALSE;

            $data = $this->decryptParams($params);
            Log::info(__METHOD__ . " - decryptParams:" . json_encode($data, JSON_UNESCAPED_UNICODE));
            if ( !$data) return FALSE;

            if (empty($data['hospitalCode']) || empty($data['mobile'])) return FALSE;

            $field        = 'hospital.id hospitalId, consumer.id consumerId';
            $hospitalInfo = (new HospitalModel())->findHospitalByMobile($data['mobile'], $field);
            Log::info(__METHOD__ . " - hospitalInfo:" . json_encode($hospitalInfo, JSON_UNESCAPED_UNICODE));
            $model    = new Weixin();
            $hisModel = new HisSyncModel();

            $isUse      = HisSyncModel::USE_OFF;
            $isDone     = HisSyncModel::DONE_OFF;
            $consumerId = 0;
            if ($hospitalInfo && $hospitalInfo['hospitalId'] == $data['hospitalCode']) {        //匹配到医院的用户信息 - 更新
                $consumerId = $hospitalInfo['consumerId'];
                $isUse      = HisSyncModel::USE_ON;
                $isDone     = HisSyncModel::DONE_ON;
                $ogttData   = $this->tranceOgtt($data, $consumerId);
                Log::info(__METHOD__ . " - ogttData:" . json_encode($ogttData, JSON_UNESCAPED_UNICODE));
                if ($ogttData) {
                    $flag = $model->insertAllCommon('t_biochemical_results', $ogttData);
                    if ( !$flag) $isDone = HisSyncModel::DONE_OFF;
                }
            }

            $hisData = [
                'consumer_id' => $consumerId,
                'hospital_id' => $data['hospitalCode'],
                'mobile'      => $data['mobile'],
                'params'      => json_encode($data, JSON_UNESCAPED_UNICODE),
                'type'        => HisSyncModel::TYPE_OGTT,
                'is_use'      => $isUse,
                'is_done'     => $isDone
            ];
            if ( !empty($data['name'])) $hisData['real_name'] = $data['name'];
            if ( !empty($data['registrationNumber'])) $hisData['registration_number'] = $data['registrationNumber'];

            $hisModel->addData($hisData);

            Log::info(__METHOD__ . " - DONE");
        } catch (\Exception $e) {
            $err = [
                'params'  => $params,
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));
        }

        return TRUE;
    }

    private function tranceBp($data, $consumerId = 0, $birthId = NULL)
    {
        if ( !$data || empty($data['data']) || !is_array($data['data'])) return [];

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $sql     = "select record_date from t_consumer_blood_pressure_record 
                where consumer_id = {$consumerId} and is_delete = 0 group by record_date ";
        $res     = (new Weixin())->queryBySql($sql);
        $dateArr = $res ? array_column($res, 'record_date') : [];

        $bpData = [];
        foreach ($data['data'] as $date => $row) {
            if ( !in_array($date, $dateArr) && !empty($row['highVal']) && !empty($row['lowVal'])) {
                $bpData[] = [
                    'consumer_id'   => $consumerId,
                    'delivery_id'   => $birthId,
                    'record_date'   => $date,
                    'record_time'   => $date . ' 16:00:00',
                    'high_pressure' => $row['highVal'],
                    'low_pressure'  => $row['lowVal'],
                ];
            }
        }

        return $bpData;
    }

    /**
     * 同步血压数据
     */
    public function syncConsumerBp($params)
    {
        try {
            Log::info(__METHOD__ . " - params:" . json_encode($params, JSON_UNESCAPED_UNICODE));
            if ( !$params) return FALSE;

            $data = $this->decryptParams($params);
            Log::info(__METHOD__ . " - decryptParams:" . json_encode($data, JSON_UNESCAPED_UNICODE));
            if ( !$data) return FALSE;

            if (empty($data['hospitalCode']) || empty($data['mobile'])) return FALSE;

            $field        = 'hospital.id hospitalId, consumer.id consumerId';
            $hospitalInfo = (new HospitalModel())->findHospitalByMobile($data['mobile'], $field);
            Log::info(__METHOD__ . " - hospitalInfo:" . json_encode($hospitalInfo, JSON_UNESCAPED_UNICODE));
            $model    = new Weixin();
            $hisModel = new HisSyncModel();

            $isUse      = HisSyncModel::USE_OFF;
            $isDone     = HisSyncModel::DONE_OFF;
            $consumerId = 0;
            if ($hospitalInfo && $hospitalInfo['hospitalId'] == $data['hospitalCode']) {        //匹配到医院的用户信息 - 更新
                $consumerId = $hospitalInfo['consumerId'];
                $isUse      = HisSyncModel::USE_ON;
                $isDone     = HisSyncModel::DONE_ON;
                $bpData     = $this->tranceBp($data, $consumerId);
                Log::info(__METHOD__ . " - bpData:" . json_encode($bpData, JSON_UNESCAPED_UNICODE));
                if ($bpData) {
                    $flag = $model->insertAllCommon('t_consumer_blood_pressure_record', $bpData);
                    if ( !$flag) $isDone = HisSyncModel::DONE_OFF;
                }
            }

            $hisData = [
                'consumer_id' => $consumerId,
                'hospital_id' => $data['hospitalCode'],
                'mobile'      => $data['mobile'],
                'params'      => json_encode($data, JSON_UNESCAPED_UNICODE),
                'type'        => HisSyncModel::TYPE_BP,
                'is_use'      => $isUse,
                'is_done'     => $isDone
            ];
            if ( !empty($data['name'])) $hisData['real_name'] = $data['name'];
            if ( !empty($data['registrationNumber'])) $hisData['registration_number'] = $data['registrationNumber'];

            $hisModel->addData($hisData);

            Log::info(__METHOD__ . " - DONE");
        } catch (\Exception $e) {
            $err = [
                'params'  => $params,
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));
        }

        return TRUE;
    }

    /**
     * 注册数据完善
     */
    public function registerHisPerfect($consumerId, $mobile)
    {
        try {
            if ( !$consumerId || !$mobile) return FALSE;

            $field        = 'hospital.id hospitalId, consumer.id consumerId';
            $hospitalInfo = (new HospitalModel())->findHospitalByMobile($mobile, $field);
            Log::info(__METHOD__ . " - hospitalInfo:" . json_encode($hospitalInfo, JSON_UNESCAPED_UNICODE));

            if ($hospitalInfo) {
                $model    = new Weixin();
                $hisModel = new HisSyncModel();
                $hisWhere = [
                    'mobile'      => $mobile,
                    'hospital_id' => $hospitalInfo['hospitalId'],
                    'is_use'      => HisSyncModel::USE_OFF
                ];
                $hisRows  = $hisModel->fetchRows($hisWhere);
                Log::info(__METHOD__ . " - hisRows:" . json_encode($hisRows, JSON_UNESCAPED_UNICODE));
                foreach ($hisRows as $row) {
                    $hisSet = [];
                    $data   = json_decode($row['params'], TRUE);
                    switch ($row['type']) {
                        case HisSyncModel::TYPE_BASE:
                            $consumer = $this->tranceConsumer($data);
                            if ($consumer) {
                                $hisSet['is_use'] = HisSyncModel::USE_ON;
                                $flag             = (new Weixin())->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumer);
                                if ($flag) $hisSet['is_done'] = HisSyncModel::DONE_ON;
                            }
                            break;
                        case HisSyncModel::TYPE_OGTT:
                            $ogttData          = $this->tranceOgtt($data, $consumerId);
                            $hisSet['is_use']  = HisSyncModel::USE_ON;
                            $hisSet['is_done'] = HisSyncModel::DONE_ON;
                            if ($ogttData) {
                                $flag = $model->insertAllCommon('t_biochemical_results', $ogttData);
                                if ( !$flag) $hisSet['is_done'] = HisSyncModel::DONE_OFF;
                            }
                            break;
                        case HisSyncModel::TYPE_BP:
                            $bpData            = $this->tranceBp($data, $consumerId);
                            $hisSet['is_use']  = HisSyncModel::USE_ON;
                            $hisSet['is_done'] = HisSyncModel::DONE_ON;
                            if ($bpData) {
                                $flag = $model->insertAllCommon('t_consumer_blood_pressure_record', $bpData);
                                if ( !$flag) $hisSet['is_done'] = HisSyncModel::DONE_OFF;
                            }
                            break;
                    }
                    if ($hisSet) $hisModel->updateData(['id' => $row['id']], $hisSet);
                }
            }
        } catch (\Exception $e) {
            $err = [
                'params'  => $mobile,
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * 同步重试
     */
    public function againSyncConsumer()
    {
        try {
            $list = (new HisSyncModel())->fetchAgainList();

            $model    = new Weixin();
            $hisModel = new HisSyncModel();
            $hisIdArr = [];
            foreach ($list as $row) {
                $data = json_decode($row['params'], TRUE);
                if ($data) {
                    switch ($row['type']) {
                        case HisSyncModel::TYPE_BASE:
                            $consumer = $this->tranceConsumer($data);
                            if ($consumer) {
                                $flag = $model->updateCommon('t_wx_consumer_info', ['id' => $row['consumer_id']], $consumer);
                                if ($flag) $hisIdArr[] = $row['id'];
                            }
                            break;
                        case HisSyncModel::TYPE_OGTT:
                            $hisIdArr[] = $row['id'];
                            $ogttData   = $this->tranceOgtt($data, $row['consumer_id']);
                            if ($ogttData) {
                                $model->insertAllCommon('t_biochemical_results', $ogttData);
                            }
                            break;
                        case HisSyncModel::TYPE_BP:
                            $hisIdArr[] = $row['id'];
                            $bpData     = $this->tranceBp($data, $row['consumer_id']);
                            if ($bpData) {
                                $model->insertAllCommon('t_consumer_blood_pressure_record', $bpData);
                            }
                            break;
                    }
                }
            }

            if ($hisIdArr) {
                $where = [['id', 'in', $hisIdArr]];
                $hisModel->updateData($where, ['is_done' => HisSyncModel::DONE_ON]);
            }
        } catch (\Exception $e) {
            $err = [
                'errMsg'  => $e->getMessage(),
                'errLine' => $e->getLine()
            ];
            Log::error(__METHOD__ . " - err: " . json_encode($err, JSON_UNESCAPED_UNICODE));
        }
    }
}