<?php

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\doctor\service\CgmService;
use think\Request;
use \think\Controller;
use app\utils\Send;

class CgmController extends Controller
{
    use Send;

    public function dataByDate(Request $request)
    {
        $date = $request->param('date', date('Y-m-d'));
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $result = (new CgmService())->getDataByDate($consumerId, $date);
        self::returnMsg($result['code'], $result['data'], $result['msg']);
    }

    public function brandList(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $wx = new Weixin();
        $result = $wx->queryCommonsOrder('t_glucometer_bind', ['consumer_id' => $consumerId], 'consumer_id consumerId, type, biz_id bizId, state', 'state asc');
        self::returnMsg(200, $result, 'success');
    }

    public function addFingertipBlood(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $date = $request->param('date', '');
        $value = $request->param('value', '');
        $id = $request->param('id', '');

        // 记录时间不能大于当前时间
        if (strtotime($date) > time()) {
            self::returnMsg(4400, [], '记录时间不能大于当前时间');
        }
        if (!(0 < $value && $value <= 50)) {
            self::returnMsg(4400, [], '参数值必须在' . 0 . '-' . 50 . '之间');
        }
        $wx = new Weixin();
        if (!empty($id)) {
            $wx->updateCommon('t_cgm_fingertip_record', ['id' => $id], ['value' => $value, 'record_time' => $date]);
        } else {
            $wx->insertCommon('t_cgm_fingertip_record', ['consumer_id' => $consumerId, 'value' => $value, 'record_time' => $date]);
        }
        self::returnMsg(200, [], 'success');
    }

    public function deleteFingertipBlood(Request $request)
    {
        $id = $request->param('id', '');
        if (empty($id)) {
            self::returnMsg(4400, [], 'id参数有问题');
        }
        (new Weixin())->updateCommon('t_cgm_fingertip_record', ['id' => $id], ['is_delete' => 1]);
        self::returnMsg(200, [], 'success');
    }

    public function deleteGrant(Request $request)
    {
        $type = $request->param('type', '');
        $bizId = $request->param('bizId', '');
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $result = (new CgmService())->deleteGrant($consumerId, $type, $bizId);
        self::returnMsg($result['code'], [], $result['msg']);
    }
}