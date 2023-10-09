<?php

namespace app\consumer\controller\v1;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\TagsService;
use app\utils\Send;
use think\Exception;
use think\Request;

class DeviceController extends \think\Controller
{
    use Send;

    public function boundList(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $type = $request->param('type','');

        if (empty($type)) {
            self::returnMsg(4400,[],'参数错误');
        }

        $weiXin = new Weixin();
        $data = $weiXin->queryCommonsOrder('t_device_bind_list',
            ['consumer_id' => $consumerId, 'type' => $type, 'is_delete' => 0],
            'id, device_id deviceId, model, mac, sn, params', 'create_time DESC');

        self::returnMsg(200, $data);
    }

    public function bind(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];
        $type = $request->param('type', '');

        $data = [
            'consumer_id' => $consumerId,
            'device_id' => $request->param('deviceId', ''),
            'model' => $request->param('model', ''),
            'mac' => $request->param('mac', ''),
            'sn' => $request->param('sn', ''),
            'type' => $type,
            'manufacture' => $request->param('manufacture', ''),
            'params' => $request->param('params', ''),
        ];

        $weiXin = new Weixin();
        $row = $weiXin->queryCommon('t_device_bind_list',
            ['consumer_id' => $consumerId,
            'device_id' => $data['device_id'], 'is_delete' => 0],'id');
        if (empty($row)) {
            $weiXin->insertCommon('t_device_bind_list',$data);
        }

        //给用户打上 体重秤 的标签  环境不同id不同 先查
        $tagId = $weiXin->queryCommon('t_common_tags', ['name' => '智能体重秤'], 'id');
        if (!empty($tagId)) {
            $hospital      = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], 'hospital.id');
            try {
                (new TagsService())->makeConsumerTag([
                    'consumerId' => $consumerId,
                    'hospitalId' => $hospital['id'],
                    'tagId' => $tagId['id'],
                    'type' => 0
                ]);
            } catch (\Exception $e) {}
        }
        self::returnMsg(200, [],'');
    }

    public function delete(Request $request)
    {
        $rowId = $request->param('id', '');
        if (empty($rowId)) {
            self::returnMsg(4400, [],'参数错误');
        }
        $weiXin = new Weixin();
        $weiXin->updateCommon('t_device_bind_list', ['id' => $rowId], ['is_delete' => 1]);
        self::returnMsg(200, [],'');
    }
}