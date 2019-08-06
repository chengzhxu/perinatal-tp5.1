<?php
/**
 * Author: sen
 * CreateTime: 2019/7/24 17:45
 */


namespace app\admin\controller\v1;


use app\utils\Send;
use think\Controller;
use think\Request;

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
            ['twdi.hospital_id', 'in', $hospitalArr]
        ];
        if ($name || $mobile || $type || $hospital || $startTime) {
            if ($name) {
                array_push($where, ['twdi.real_name', 'like', "%" . $name . "%"]);
            }

            if ($mobile) {
                array_push($where, ['twdi.mobile', 'like', "%" . $mobile . "%"]);
            }

            if ($type) {
                array_push($where, ['twdi.verify_status', '=', $type]);
            }

            if ($hospital) {
                array_push($where, ['th.name ', 'like', "%" . $hospital . "%"]);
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
    public function doctorPass($doctorId) {

        $doc = model('DocinfoModel')->getDoctorInfo($doctorId);
        if (empty($doc) || $doc['verify_status'] == null) {
            self::returnMsg(4410);
        }
        if ($doc['verify_status'] != 2) {
            self::returnMsg(4409);
        }
        model('Weixin')->updateCommon('t_wx_doctor_info',['id' => $doctorId,'is_delete' => 0],['verify_status' => 3]);
        $content = querySendMsg($doc['openid'],['push_type' => 4,'wechat_code' => 1]);
        trace($content);
        $res = subSendCustomMsg($doc['openid'],$content,0);
        trace('认证通过发送客服消息...');
        trace($res);

        self::returnMsg();
    }
}