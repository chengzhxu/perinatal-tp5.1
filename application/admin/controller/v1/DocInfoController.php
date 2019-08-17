<?php
/**
 * Author: sen
 * CreateTime: 2019/7/24 17:45
 */


namespace app\admin\controller\v1;


use app\admin\model\DocInfoModel;
use app\admin\model\HospitalModel;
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
        $userInfo = $request->adminUserInfo;
        // 获取医院信息
        $name = $request->param('name');
        //$name = '张厚德';
        $mobile = $request->param('mobile');
        $type = $request->param('type');
        $hospital = $request->param('hospital');
        //$hospital = "人民医院";
//        $hospitalId = $request->param('hospitalId');
        $hospitalId = $userInfo['hospitalId'];
        $startTime = $request->param('startTime');
        //$startTime = '2019-07-01';
        $endTime = $request->param('endTime');
        //$endTime = '2019-08-31';
        $pages = $request->param('page',1);
        $pageSize = $request->param('pageSize', 10);
        $hospitalModel =  new HospitalModel();
        $hospitalArr = $hospitalModel->hospitalInfo($hospitalId, 2);
        $where = [
            ['twdi.is_delete', '=', 0],
//            ['twdi.hospital_id', 'in', $hospitalArr],
        ];
        $docInfoModel = new DocInfoModel();
        if ($name || $mobile || $type || $hospital || $startTime) {
            if ($name) {
                array_push($where, ['twdi.real_name', 'like', "%".$name."%"]);
            }

            if ($mobile) {
                array_push($where, ['twdi.mobile', 'like', "%".$mobile."%"]);
            }

            if ($type) {
                array_push($where, ['twdi.verify_status', '=', $type]);
            }

            if ($hospital) {
                array_push($where, ['th.name ', 'like', "%".$hospital."%"]);
            }

            if ($startTime && $endTime) {
                array_push($where, ['twui.subscribe_time', '>=', $startTime]);
                array_push($where, ['twui.subscribe_time', '<=', $endTime]);
            }

            $data = $docInfoModel -> get($where, $pages, $pageSize);
        } else {

            $data = $docInfoModel ->get($where, $pages, $pageSize);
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

        $param = $request -> param();

        $data = [
            'doctorId' => $param['doctorId'],
            'createBy'  => $userInfo['userId']
        ];

        $docInfoModel =  new DocInfoModel();
        $doc =$docInfoModel -> getDoctorInfo($data['doctorId']);
        if (empty($doc) || $doc['verify_status'] == null) {
            self::returnMsg(4410);
        }
        if ($doc['verify_status'] != 2) {
            self::returnMsg(4409);
        }
        // 修改医生认证记录
        model('Weixin')->updateCommon(
            't_doctor_verify_record',
            ['doctor_id' => $data['doctorId'], 'is_delete' => 0],
            ['verify_time' => date('Y-m-d H:i:s', time()),'verify_by' => $data['createBy']]
        );
        // 修改医生info记录
        model('Weixin')->updateCommon(
            't_wx_doctor_info',
            ['id' => $data['doctorId'], 'is_delete' => 0],
            ['verify_status' => 3]
        );
        $content = querySendMsg($doc['openid'], ['push_type' => 4, 'wechat_code' => 1]);
        trace($content);
        $res = subSendCustomMsg($doc['openid'], $content, 0);
        trace('认证通过发送客服消息...');
        trace($res);

        self::returnMsg();
    }

    /**
     * 方法描述 医生认证被拒绝
     *
     * @author   zhd
     * @date     2019-08-06 20:27:30
     * @param
     * @name time
     */
    public function doctorRefused(Request $request)
    {

        $userInfo = $request->adminUserInfo;

        $data = $request -> param();
//        $data = [
//            'doctorId'      => input('doctorId'),
//            'refusedString' => input('refusedString'),
//            'create_by'     => input('createBy'),
//        ];

        $data['create_by'] = $userInfo['userId'];

        $validate = new Validate(
            [
                'doctorId'      => 'require',
                'refusedString' => 'require',
                'create_by'     => 'require',
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }
        $doc = model('DocinfoModel')->getDoctorInfo($data['doctorId']);
        if ($doc['verify_status'] != 2) {
            self::returnMsg(4409);
        }
        model('Weixin')->updateCommon(
            't_wx_doctor_info',
            [
                'id'        => $data['doctorId'],
                'is_delete' => 0,
            ],
            ['verify_status' => 1]
        );
        // 修改医生认证记录
        model('Weixin')->updateCommon(
            't_doctor_verify_record',
            [
                'doctor_id' => $data['doctorId'],
                'is_delete' => 0,
            ],
            [
                'refuse_time'   => date('Y-m-d H:i:s', time()),
                'refuse_string' => $data['refusedString'],
                'refuse_by'     => $data['create_by'],
            ]
        );
        $content = querySendMsg($doc['openid'], ['push_type' => 5, 'wechat_code' => 1]);
        trace($content);
        $res = subSendCustomMsg($doc['openid'], sprintf($content,$data['refusedString']), 0);
        trace('医生拒绝发送客服消息...');
        trace($res);
        self::returnMsg();
    }
}