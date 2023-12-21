<?php
/**
 * Author: sen
 * CreateTime: 2019/7/24 17:45
 */


namespace app\admin\controller\v1;


use app\admin\model\DocInfoModel;
use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\MiddleService;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use think\Controller;
use think\Request;
use think\Validate;

class DocInfoController extends Controller
{
    use AdminSend;

    public function get(Request $request)
    {
        //        var_dump($request -> get());exit;
        $userInfo = $request->adminUserInfo;
        // 获取医院信息
        $name = $request->param('name');
        //$name = '张厚德';
        $mobile = $request->param('mobile');
        $type = $request->param('status');
        $hospital = $request->param('hospital');
        // $hospital = "人民医院";
        // $hospitalId = $request->param('hospitalId');
        $hospitalId = $userInfo['hospitalId'];
        $startTime = $request->param('startTime');
        //$startTime = '2019-07-01';
        $endTime = $request->param('endTime');
        //$endTime = '2019-08-31';
        $pages = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);
        $hospitalModel = new HospitalModel();
        if ($hospitalId == 0) {
            $where = [
                ['twdi.is_delete', '=', 0],
            ];
        } else {

//            var_dump($hospitalId);exit;
            //$hospitalArr = $hospitalModel->hospitalInfoByDoctor($hospitalId, 2);
            $hospitalArr = self::tree(self::hospitalAll(), $hospitalId);
            array_push($hospitalArr, $hospitalId);
//            var_dump($hospitalArr);exit;
            $where = [
                ['twdi.is_delete', '=', 0],
                ['twdi.hospital_id', 'in', $hospitalArr],
            ];
        }

        $docInfoModel = new DocInfoModel();

        if ($name || $mobile || $type || $hospital || $startTime) {
            if ($name) {
                array_push($where, ['twdi.real_name', 'like', "%" . $name . "%"]);
            }

            if ($mobile) {
                array_push($where, ['twdi.mobile', 'like', "%" . $mobile . "%"]);
            }

            if ($type && $type != -1) {
                array_push($where, ['twdi.verify_status', '=', $type]);
            }

            if ($hospital) {
                array_push($where, ['th.name ', 'like', "%" . $hospital . "%"]);
            }

            if ($startTime && $endTime) {
                array_push($where, ['twui.subscribe_time', '>=', $startTime]);
                array_push($where, ['twui.subscribe_time', '<=', $endTime]);
            }

            $data = $docInfoModel->get($where, $pages, $pageSize);
        } else {
            $data = $docInfoModel->get($where, $pages, $pageSize);
        }

        return self::returnMsgToCamelCase(200, CommonUtil::camelCase($data));
    }

    /**
     * 方法描述
     *
     * @param Request $request
     * @author   zhd
     * @date     2019-08-05 19:27:30
     */
    public function doctorPass(Request $request)
    {
        $userInfo = $request->adminUserInfo;

        $param = $request->param();

        $data = [
            'doctorId' => $param['doctorId'],
            'createBy' => $userInfo['userId'],
        ];

        $docInfoModel = new DocInfoModel();
        $doc = $docInfoModel->getDoctorInfo($data['doctorId']);
        if (empty($doc) || $doc['verify_status'] == null) {
            self::returnMsg(4410);
        }
        if ($doc['verify_status'] != DocInfoModel::DOCTOR_STATUS_ING) {
            self::returnMsg(4409);
        }
        // 修改医生认证记录
        model('Weixin')->updateCommon(
            't_doctor_verify_record',
            ['doctor_id' => $data['doctorId'], 'is_delete' => 0],
            ['verify_time' => date('Y-m-d H:i:s', time()), 'verify_by' => $data['createBy']]
        );
        // 修改医生info记录
        model('Weixin')->updateCommon(
            't_wx_doctor_info',
            ['id' => $data['doctorId'], 'is_delete' => 0],
            ['verify_status' => DocInfoModel::DOCTOR_STATUS_SUC]
        );
        $content = querySendMsg($doc['openid'], ['push_type' => 4, 'wechat_code' => 1]);
        trace($content);
        $res = subSendCustomMsg($doc['openid'], $content, 0);
        trace('认证通过发送客服消息...');
        trace($res);
        //注册布谷医生
        (new MiddleService())->registerDocToMid($doc['mobile']);
        self::returnMsg();
    }

    /**
     * 方法描述 医生认证被拒绝
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-06 20:27:30
     */
    public function doctorRefused(Request $request)
    {
        $userInfo = $request->adminUserInfo;
        $data = $request->param();
        $data['create_by'] = $userInfo['userId'];
        $validate = new Validate(
            [
                'doctorId' => 'require',
                'refusedString' => 'require',
                'create_by' => 'require',
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }
        $docInfoModel = new DocInfoModel();
        $doc = $docInfoModel->getDoctorInfo($data['doctorId']);
        if ($doc['verify_status'] != DocInfoModel::DOCTOR_STATUS_ING) {
            self::returnMsg(4409);
        }
        model('Weixin')->updateCommon(
            't_wx_doctor_info',
            [
                'id' => $data['doctorId'],
                'is_delete' => 0,
            ],
            ['verify_status' => DocInfoModel::DOCTOR_STATUS_FAIL]
        );
        // 修改医生认证记录
        model('Weixin')->updateCommon(
            't_doctor_verify_record',
            [
                'doctor_id' => $data['doctorId'],
                'is_delete' => 0,
            ],
            [
                'refuse_time' => date('Y-m-d H:i:s', time()),
                'refuse_string' => $data['refusedString'],
                'refuse_by' => $data['create_by'],
            ]
        );
        $content = querySendMsg($doc['openid'], ['push_type' => 5, 'wechat_code' => 1]);
        trace($content);
        $res = subSendCustomMsg($doc['openid'], sprintf($content, $data['refusedString']), 0);
        trace('医生拒绝发送客服消息...');
        trace($res);
        self::returnMsg();
    }

    private function tree($array, $pid)
    {
        $tree = array();
        foreach ($array as $key => $value) {
            if ($value['sup_hospital_id'] == $pid) {
                $value['child'] = self::tree($array, $value['id']);
                if (!$value['child']) {
                    unset($value['child']);
                }
                $tree[] = $value['id'];
            }
        }

        return $tree;
    }

    /**
     * 方法描述 : 医院信息
     *
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/27 20:29
     *
     */
    public function hospitalAll()
    {
        $hospital = new HospitalModel();
        $data = $hospital->hospitalAll();

        return $data;
    }

    /**
     * 方法描述 : 重置密码为123456
     *
     * @author   zhd
     * @datetime 2020/4/23 17:22:30
     *
     */
    public function resetPassword(Request $request)
    {

        $doctorId = $request->put('doctorId', '');
        if ($doctorId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $doctorInfo = $weiXin->queryCommon('t_wx_doctor_info', ['id' => $doctorId], 'salt, verify_status verifyStatus');
        if (empty($doctorInfo)) {
            self::returnMsg(4411);
        }

        if ($doctorInfo['verifyStatus'] == 0) {
            self::returnMsg(5001);
        }

        $newPassword = md5('123456' . $doctorInfo['salt']);
        $weiXin->updateCommon('t_wx_doctor_info', ['id' => $doctorId], ['password' => $newPassword]);

        self::returnMsg();
    }
}