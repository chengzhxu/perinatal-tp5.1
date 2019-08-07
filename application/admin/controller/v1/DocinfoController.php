<?php
/**
 * Author: sen
 * CreateTime: 2019/7/24 17:45
 */


namespace app\admin\controller\v1;


use app\utils\Send;
use think\Controller;
use think\Request;
use think\Validate;

class DocinfoController extends Controller
{
    use Send;

    public function get(Request $request)
    {
        $name = $request->param('name');
        //$name = '张厚德';
        $mobile = $request->param('mobile');
        $type = $request->param('type');
        $hospital = $request->param('hospital');
        //$hospital = "人民医院";
        $hospitalId = $request->param('hospitalId');
        $hospitalId = 1;
        $startTime = $request->param('startTime');
        //$startTime = '2019-07-01';
        $endTime = $request->param('endTime');
        //$endTime = '2019-08-31';
        $pages = $request->param('page');
        $pages = $pages ? $pages : 1;
        $pageSize = $request->param('pageSize');
        $pageSize = $pageSize ? $pageSize : 10;
        $hospitalArr = model("HospitalModel")->hospitalInfo($hospitalId, 2);
        $where = [
            ['twdi.is_delete', '=', 0],
            ['twdi.hospital_id', 'in', $hospitalArr],
        ];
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
            $data = model("DocinfoModel")->get($where, $pages, $pageSize);
        } else {
            $data = model("DocinfoModel")->get($where, $pages, $pageSize);
        }
        return self::returnMsg(200, $data);
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-08-05 19:27:30
     * @param    * @param $doctorId 医生id
     * @name  time
     * @param $doctorId
     */
    public function doctorPass()
    {
        $data = [
            'doctorId' => input('doctorId'),
            'createBy'  => input('createBy')
        ];
        $doc = model('DocinfoModel')->getDoctorInfo($data['doctorId']);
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
    public function doctorRefused()
    {

        $data = [
            'doctorId'      => input('doctorId'),
            'refusedString' => input('refusedString'),
            'create_by'     => input('createBy'),
        ];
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