<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/2/1
 * Time: 11:50
 */

namespace app\doctor\controller\v1;

use app\admin\model\DocInfoModel;
use app\common\model\Weixin;
use app\doctor\model\LoginModel;
use app\doctor\validate\AccountValidate;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\Send;
use think\Request;

/**
 * Class AccountController
 * @package app\doctor\controller\v1
 * 医生账号管理
 */
class AccountController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 医生登录
     *
     * @author   zhd
     * @date     2020-1-27 11:39:30
     * @param    $request
     */
    public function createAccount(Request $request)
    {
        $param = $request->post();

        $accountValidate = new AccountValidate();
        if (!$accountValidate->check($param)) {
            self::returnMsg(4400, [], $accountValidate->getError());
        }

        $weiXin = new Weixin();
        $query = [
            'hospital_id'   => $param['hospitalId'],
            'outpatient_id' => $param['departmentId'],
            'is_delete'     => 0,
            'op_status'     => 0,
        ];
        $res = $weiXin->queryCommon('t_hospital_outpatient', $query, 'id');
        if (empty($res) || $res['id'] == null) {
            self::returnMsg(4400, [], '该医院门诊未激活，无法添加账号');
        }

        $loginModel = new LoginModel();
        $where = [
            'doctorInfo.account' => $param['username'],
        ];
        $data = $loginModel->queryUserInfo($where, 'doctorInfo.account_password, userInfo.openid, userInfo.unionid, doctorInfo.password, doctorInfo.salt');
        if (!empty($data)) {
            self::returnMsg(5008);
        }

        /** 校验手机号 */
        if ($this->checkMobile($param['username'])) {
            self::returnMsg(4401, [], '账号用户名不能为手机号');
        }

        $userInfo = [
            'nickname' => $param['accountName'],
            'openid' => str_replace('-', '', $this->uuid28()),
            'unionid' => str_replace('-', '', $this->uuid28()),
            'user_type' => 0,
            'country' => $param['country'],
            'city' => $param['city'],
            'province' => $param['province'],
            'area' => $param['area'],
            'subscribe_status' => 1,
            'subscribe_time' => date('Y-m-d H:i:s', time()),
            'head_img_url' => Constant::DOCTOR_CHAT_HEAD_IMAGE,
        ];

        $userInfoId = $weiXin->insertCommon('t_wx_user_info', $userInfo);

        $salt = randomkeys(8);
        $doctorInfo = [
            'real_name' => $param['accountName'],
            'hospital_id' => $param['hospitalId'],
            'department_id' => $param['departmentId'],
            'salt' => $salt,
            'verify_status' => DocInfoModel::DOCTOR_STATUS_SUC,
            'user_id' => $userInfoId,
            'account' => $param['username'],
            'account_password' => md5($param['password'] . $salt),
            'account_type'  => $param['accountType']
        ];

        $weiXin->insertCommon('t_wx_doctor_info', $doctorInfo);

        self::returnMsg();
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-27 14:59:30
     * @param    * @param null $subType
     * @name       time
     * @param null $subType 字典目录code
     * @return \think\response\Json
     */
    public function selectAdminDictItem($subType = null)
    {
        if (request()->isGet()) {
            $data = [
                'page'     => input('page'),
                'pageSize' => input('pageSize'),
            ];
            if ($subType == null || !isset($subType)) {
                self::returnMsg(4400);
            }

            if ($data['page'] == null) {
                $data['page'] = 1;
            }
            if ($data['pageSize'] == null) {
                $data['pageSize'] = 15;
            }

            $res = model('Weixin')->queryDataDict($subType, $data['page'], $data['pageSize']);

            self::returnMsg(200, $res);
        } elseif (request()->isOptions()) {

            self::returnMsg();
        } else {

            self::returnMsg(405);
        }
    }

    private function uuid28()
    {
        $chars = md5(uniqid(mt_rand(), true).time());
        $uuid = substr($chars, 0, 8).'-';
        $uuid .= substr($chars, 8, 4).'-';
        $uuid .= substr($chars, 12, 4).'-';
        $uuid .= substr($chars, 16, 4).'-';
        $uuid .= substr($chars, 20, 8);

        return $uuid;
    }
}