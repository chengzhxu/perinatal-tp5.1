<?php

namespace app\doctor\service;

use app\admin\model\HospitalModel;
use app\common\model\LogHandleModel;
use app\common\model\Weixin;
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
            if ( !$doctorInfo) $doctorInfo = $this->findDoctorInfo($data['hospitalCode'], FALSE);

            if ( !$doctorInfo) return ['code' => 710003, 'msg' => '未找到对应的账户信息'];

            $consumerField = ['consumer.id'];
            $consumer      = (new HospitalModel())->findHospitalConsumer($data['mobile'], $data['hospitalCode'], $consumerField);

            if ( !$consumer) return ['code' => 710004, 'msg' => '没有找到对应的患者信息'];

            $model     = new Weixin();
            $flagWhere = ['hospital_id' => $data['hospitalCode'], 'is_enable' => 1];
            $storeFlag = $model->queryCommon('t_hospital_store_config', $flagWhere, 'id'); //商城标识
            $cageFlag  = $model->queryCommon('t_hospital_cage_config', $flagWhere, 'id'); //驾驶舱标识

            $result = [
                'doctorInfo'   => [
                    'token'          => $doctorInfo['token'],
                    'openid'         => $doctorInfo['openid'],
                    'unionid'        => $doctorInfo['unionid'],
                    'nickname'       => $doctorInfo['realName'],
                    'headImgUrl'     => $doctorInfo['headImgUrl'],
                    'accountType'    => $doctorInfo['accountType'],
                    'hospitalId'     => $data['hospitalCode'],
                    'doctorId'       => $doctorInfo['doctorId'],
                    'hospitalName'   => $doctorInfo['hospitalName'],
                    'outpatientId'   => $doctorInfo['departmentId'],
                    'outpatientName' => $doctorInfo['outpatientName'],
                    'realName'       => $doctorInfo['realName'],
                ],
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
	            doctorInfo.department_id departmentId, outpatient.outpatient_name outpatientName";

        $sql = "SELECT {$field} from `t_wx_doctor_info` doctorInfo 
                  JOIN `t_wx_user_info` userInfo ON doctorInfo.user_id = userInfo.id 
                  left join t_hospital hospital on doctorInfo.hospital_id = hospital.id and hospital.is_delete = 0 and hospital.op_status = 0
                  left join t_outpatient outpatient on outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0
                  left join t_hospital_outpatient  houtpatient on houtpatient.outpatient_id = outpatient.id and 
                        doctorInfo.department_id = houtpatient.outpatient_id and houtpatient.hospital_id = hospital.id and houtpatient.is_delete = 0 
                    left join t_log_token token on token.openid = userInfo.openid 
                WHERE doctorInfo.is_delete = 0 
                  AND userInfo.is_delete = 0 
                  AND userInfo.user_type = 0 
                    AND token.is_admin = 1 and token.user_type = 0 AND hospital.id = {$hospitalId} and token.create_time > '{$date}' ";

        if ($isPrincipal) $sql .= " and doctorInfo.positional_id = 'principal' ";

        $sql .= " order by token.create_time desc limit 1";

        $res = (new Weixin())->queryBySql($sql);

        return $res ? $res[0] : [];
    }
}