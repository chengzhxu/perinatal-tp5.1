<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/1/27
 * Time: 11:33
 */

namespace app\doctor\controller\v1;

use app\admin\model\DocInfoModel;
use app\admin\model\HospitalModel;
use app\common\model\TeachHospitalModel;
use app\common\model\Weixin;
use app\doctor\model\LoginModel;
use app\doctor\validate\LoginValidate;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use app\utils\SendSmsUtil;
use think\facade\Cache;
use think\Request;

/**
 * Class LoginController
 * @package app\doctor\controller\v1
 * 医生登录
 */
class LoginController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 医生登录
     *
     * @param    $request
     * @author   zhd
     * @date     2020-1-27 11:39:30
     */
    public function login(Request $request)
    {

        $param         = $request->post();
        $loginValidate = new LoginValidate();

        if ( !$loginValidate->scene('scene')->check($param)) {
            self::returnMsg(4400, [], $loginValidate->getError());
        }

        $count = Cache::store('redis')->get(sprintf(Constant::REDIS_CLIENT_LOGIN, md5($param['mobile'])));
        if ($count != FALSE && $count == Constant::LOGIN_ERROR_COUNT) {
            self::returnMsg(4400, [], '账户已被锁定，请于30分钟后尝试操作');
        }

        $loginModel = new LoginModel();

        // loginType === 1 账号登陆 else 手机号登陆
        if ( !$this->checkMobile($param['mobile'])) {
            $where = [
                'doctorInfo.account' => $param['mobile'],
            ];
        } else {
            $where = [
                'doctorInfo.mobile' => $param['mobile'],
            ];
        }

        $field = 'doctorInfo.real_name realName, doctorInfo.account_type, 
                doctorInfo.account_password, userInfo.openid, userInfo.unionid, doctorInfo.password, doctorInfo.salt, 
                doctorInfo.verify_status, userInfo.head_img_url, userInfo.nickname, hospital.name hospitalName, 
                outpatient.outpatient_name outpatientName, doctorInfo.id doctorId, hospital.id hospitalId, 
                hospital.service_expire_time serviceExpireTime, hospital.version_type, doctorInfo.department_id';
        $data  = $loginModel->queryUserInfo($where, $field);
        if (empty($data)) {
            self::returnMsg(4411);
        }

        if ($data['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(5002);
        }

        $medicalCommunityId   = 0;                //医共体ID
        $medicalCommunityName = '';                //医共体名称
        if ( !empty($data['account_type']) && $data['account_type'] == Constant::MEDICAL_COMMUNITY_DEFAULT_CODE) {
            $mc = (new Weixin())->queryCommon(
                't_hospital_medical_community_record',
                ['doctor_id' => $data['doctorId']], 'id, name');
            if ($mc) {
                $medicalCommunityId   = $mc['id'];
                $medicalCommunityName = $mc['name'];
            }
            $serviceRes = $this->hospitalServiceRemind();       //医共体不提醒
        } else {
            $serviceRes = $this->hospitalServiceRemind($data['hospitalId'], $data['doctorId'], $data['serviceExpireTime']);
        }
        $serviceExpireFlag       = $serviceRes['expireFlag'];           //服务是否即将到期标识
        $serviceExpireRemindFlag = $serviceRes['remindFlag'];           //服务到期是否提醒标识
        $serviceExpireDate       = $serviceRes['expireDate'];           //服务到期日期
        $serviceRemindDate       = $serviceRes['remindDate'];           //服务到期提醒日期

        //医院 续费/延期 提醒
        $renewRemindRes = $this->hospitalRenewRemind($data['hospitalId']);

        //孕育科教
        $pregnantTeachFlag = (new TeachHospitalModel())->checkHospitalFlag($data['hospitalId']);

        //服务关闭
        if ($data['version_type'] == HospitalModel::VERSION_TYPE_CLOSE) self::returnMsg(10000);

        if ($param['password'] && $param['password'] != config('app.doctor_pc_general_password')) {       //非万能密码
            $password = md5($param['password'] . $data['salt']);

            $source = !$this->checkMobile($param['mobile']) ? $data['account_password'] : $data['password'];
            if ($password != $source) {

                if ($count != FALSE) {
                    Cache::store('redis')->set(
                        sprintf(Constant::REDIS_CLIENT_LOGIN, md5($param['mobile'])),
                        $count + 1,
                        1800
                    );
                } else {
                    Cache::store('redis')->set(
                        sprintf(Constant::REDIS_CLIENT_LOGIN, md5($param['mobile'])),
                        1,
                        1800
                    );
                }
                self::returnMsg(4400, [], '您的账号或密码错误');
            }

            Cache::store('redis')->rm(sprintf(Constant::REDIS_CLIENT_LOGIN, md5($param['mobile'])));
        }

        $uuid = str_replace('-', '', uuid());
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_DOCTOR_TOKEN, $uuid),
            $data['openid'],
            86395
        );

        // 插入token分配表中
        $weiXin = new Weixin();
        $weiXin->insertCommon(
            't_log_token',
            ['token' => $uuid, 'openid' => $data['openid'], 'user_type' => 0, 'is_admin' => 1]
        );

        $flagWhere = ['hospital_id' => $data['hospitalId'], 'is_enable' => 1];
        $storeFlag = $weiXin->queryCommon('t_hospital_store_config', $flagWhere, 'id'); //商城标识
        $cageFlag  = $weiXin->queryCommon('t_hospital_cage_config', $flagWhere, 'id'); //驾驶舱标识

        // 返回相关信息
        self::returnMsg(
            200,
            [
                'token'                   => $uuid,
                'unionid'                 => isset($data['unionid']) ? $data['unionid'] : "",
                'openid'                  => $data['openid'],
                'nickname'                => $data['realName'],
                'headImgUrl'              => $data['head_img_url'],
                'accountType'             => $data['account_type'],
                'hospitalId'              => $data['hospitalId'],
                'doctorId'                => $data['doctorId'],
                'hospitalName'            => $data['hospitalName'],
                'outpatientId'            => $data['department_id'],
                'outpatientName'          => $data['outpatientName'],
                'realName'                => $data['realName'],
                'serviceExpireFlag'       => $serviceExpireFlag,
                'serviceExpireRemindFlag' => $serviceExpireRemindFlag,
                'serviceExpireDate'       => $serviceExpireDate,
                'serviceRemindDate'       => $serviceRemindDate,
                'hospitalRenewRemindRes'  => $renewRemindRes,
                'medicalCommunityId'      => $medicalCommunityId,
                'medicalCommunityName'    => $medicalCommunityName,
                'pregnantTeachFlag'       => $pregnantTeachFlag ? 1 : 0,
                'storeFlag'               => $storeFlag ? 1 : 0,
                'cageFlag'                => $cageFlag ? 1 : 0,
            ]
        );
    }

    /**
     * 方法描述 忘记密码 短信修改密码
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-08-04 16:06:30
     * @name time
     */
    public function forgetPassword(Request $request)
    {
        $param         = $request->post();
        $loginValidate = new LoginValidate();

        if ( !$loginValidate->scene('forgetPassword')->check($param)) {
            self::returnMsg(4400, [], $loginValidate->getError());
        }

        // 密码长度校验
        if (strlen($param['password']) > 20 || strlen($param['password']) < 5) {
            self::returnMsg(4400);
        }

        // 校验密码中是否存在汉字
        if (preg_match(Constant::CHECK_CHINESE, $param['password']) != 0) {
            self::returnMsg(4413);
        }

        /** 校验手机号 */
        if ( !$this->checkMobile($param['mobile'])) {
            self::returnMsg(4401);
        }

        $weiXin = new Weixin();
        $count  = $weiXin->countCommon('t_operation_validate', ['validate' => $param['sign'], 'is_use' => 0, 'is_delete' => 0]);
        if ($count == 0) {
            self::returnMsg(4400, [], '校验失败');
        }

        $loginModel = new LoginModel();
        $data       = $loginModel->queryUserInfo(['doctorInfo.mobile' => $param['mobile']], 'userInfo.openid, doctorInfo.id doctorId, userInfo.unionid, doctorInfo.password, doctorInfo.salt');
        if (empty($data)) {
            self::returnMsg(4411);
        }

        /** 校验签名 */
        self::checkLog(
            $data['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__)
        );

        if (md5($param['password'] . $data['salt']) == $data['password']) {
            self::returnMsg(4400, [], '修改前后密码不能一致');
        }

        $obj      = $weiXin->queryDataDict('msg_code');
        $objArray = $obj->toArray();
        if ($objArray['data'][0]['item_value'] != $param['validateCode']) {
            $code = Cache::store('redis')->get(
                sprintf(Constant::REDIS_MOBILE_PREFIX, $param['mobile'], $data['openid'])
            );
            if ($code == NULL) {
                self::returnMsg(4402);
            }
            if ($code != $param['validateCode']) {
                self::returnMsg(4403);
            }
        }

        // 生成密码的盐
        $salt               = randomkeys(8);
        $update['password'] = md5($param['password'] . $salt);
        $update['salt']     = $salt;

        $weiXin->updateCommon('t_wx_doctor_info', ['id' => $data['doctorId']], $update);
        $weiXin->updateCommon('t_operation_validate', ['validate' => $param['sign']], ['is_use' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述 发送不校验sign和token的短信验证码
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-08-04 16:07:30
     * @name time
     */
    public function sendLogSms(Request $request)
    {
        $mobile = $request->post('mobile', '');
        if ($mobile == '') {
            self::returnMsg(4400);
        }

        /** 校验手机号 */
        if ( !$this->checkMobile($mobile)) {

            self::returnMsg(4401);
        }

        $loginModel = new LoginModel();
        $data       = $loginModel->queryUserInfo(['doctorInfo.mobile' => $mobile], 'userInfo.openid, doctorInfo.id doctorId, userInfo.unionid');
        if (empty($data)) {
            self::returnMsg(4411);
        }

        /** 校验签名 */
        self::checkLog(
            $data['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            1,
            5
        );

        $randNum = randomkeys(4, TRUE);
        $obj     = new SendSmsUtil();
        $content = $obj->sendSms($mobile, Constant::TEMPLATE_ID, ['code' => $randNum]);

        Cache::store('redis')->set(
            sprintf(Constant::REDIS_MOBILE_PREFIX, $mobile, $data['openid']),
            $randNum,
            300
        );
        $weiXin = new  Weixin();
        $weiXin->insertCommon(
            't_log_sms',
            [
                'mobile'         => $mobile,
                'validate_code'  => $randNum,
                'sms_type'       => 0,
                'result_content' => json_encode($content),
                'ip'             => request()->ip(),
                'openid'         => $data['openid'],
                'user_type'      => 0,
            ]
        );
    }

    /**
     * 方法描述 获取操作sign
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-08-05 19:10:30
     * @name time
     */
    public function operationValidate(Request $request)
    {

        $param         = $request->post();
        $loginValidate = new LoginValidate();

        if ( !$loginValidate->scene('operationValidate')->check($param)) {
            self::returnMsg(4400, [], $loginValidate->getError());
        }

        $this->sourceSwitch($param['validateSource'], $param['sourceValue']);

        $weiXin = new Weixin();
        $data   = date('Y-m-d', time());
        $last   = $weiXin->queryCommonOrder('t_operation_validate',
            [
                ['source_value', '=', $param['sourceValue']],
                ['source', '=', $param['validateSource']],
                ['is_delete', '=', 0],
                ['create_time', '>=', $data . ' 00:00:00'],
                ['create_time', '<=', $data . ' 23:59:59']
            ], 'create_time createTime', 'id desc');

        if ( !empty($last) && (time() - strtotime($last['createTime']) < 60)) {
            self::returnMsg(4400, [], '操作频繁');
        }

        if ( !empty($last)) {
            $count = $weiXin->countCommon('t_operation_validate',
                [
                    ['source_value', '=', $param['sourceValue']],
                    ['source', '=', $param['validateSource']],
                    ['is_delete', '=', 0],
                    ['create_time', '>=', $data . ' 00:00:00'],
                    ['create_time', '<=', $data . ' 23:59:59']
                ]);
            if ($count >= Constant::LIMIT_NUM) {
                self::returnMsg(4400, [], '今日该类操作过于频繁');
            }
        }

        $sign = str_replace('-', '', uuid());
        $weiXin->insertCommon('t_operation_validate',
            [
                'source'       => $param['validateSource'],
                'validate'     => $sign,
                'source_value' => $param['sourceValue']
            ]);

        self::returnMsg(200, ['sign' => $sign]);
    }

    private function sourceSwitch($source, $sourceValue)
    {

        $weiXIn = new Weixin();
        switch ($source) {
            case 'forget_password' :
                /** 校验手机号 */
                if ( !$this->checkMobile($sourceValue)) {
                    self::returnMsg(4401);
                }
                $count = $weiXIn->countCommon('t_wx_doctor_info', ['mobile' => $sourceValue, 'is_delete' => 0, 'verify_status' => DocInfoModel::DOCTOR_STATUS_SUC]);
                if ($count == 0) {
                    self::returnMsg(4400, [], '手机号不存在或未完成认证');
                }
                break;
            default :

        }
    }


    /**
     * 医院服务到期提醒
     */
    public function hospitalServiceRemind($hospitalId = 0, $doctorId = 0, $expireTime = NULL)
    {
        $expireFlag = 0;                //是否即将到期
        $remindFlag = 0;                //是否已提醒
        $expireDate = '';               //服务到期日期
        $remindDate = '';               //服务提醒日期

        $expireTimes = strtotime($expireTime);
        if ($hospitalId && $expireTime && $expireTimes > 0) {
            $expireDate = date('Y年m月d日', $expireTimes);
            $remindTime = strtotime('-45 days', $expireTimes);
            $remindDate = date('Y-m-d', $remindTime);

            if ($remindTime && $remindTime < time()) $expireFlag = 1;

            $where = [
                ['hospital_id', '=', $hospitalId],
                ['remind_time', '>', date('Y-m-d H:i:s', $remindTime)]
            ];
            if ($doctorId) $where[] = ['doctor_id', '=', $doctorId];

            $remind = (new Weixin())->queryCommon('t_hospital_service_remind_log', $where, 'id');
            if ( !empty($remind)) $remindFlag = 1;
        }

        return [
            'expireFlag' => $expireFlag,
            'remindFlag' => $remindFlag,
            'expireDate' => $expireDate,
            'remindDate' => $remindDate
        ];
    }


    /**
     * 医院服务续费提醒
     */
    public function hospitalRenewRemind($hospitalId)
    {
        if ( !$hospitalId) return [];

        $remindCount = config('app.hospital_renew_remind_count');
        if ( !$remindCount) $remindCount = 3;

        $model = new Weixin();
        $table = 't_hospital_renew_remind_log';

        $renewWhere = [
            ['hospital_id', '=', $hospitalId],
            ['is_delete', '=', 0],
            ['remind_count', '<', $remindCount],
            ['renew_day', '>', 0]
        ];
        $renewField = 'id, type, renew_day, remind_date, remind_count';
        $renewLog   = $model->queryCommonOrder($table, $renewWhere, $renewField, 'id desc');
        if ( !$renewLog) return [];
        if ($renewLog['remind_date'] && $renewLog['remind_date'] != date('Y-m-d')) return [];

        //次数+1
        $renewSet = ['remind_count' => $renewLog['remind_count'] + 1];
        if ( !$renewLog['remind_date']) $renewSet['remind_date'] = date('Y-m-d');
        $model->updateCommon($table, ['id' => $renewLog['id']], $renewSet);

        return ['hospitalRenewType' => $renewLog['type'], 'hospitalRenewDays' => $renewLog['renew_day']];
    }
}