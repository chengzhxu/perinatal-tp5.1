<?php

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\doctor\service\DeviceService;
use app\utils\Send;
use think\facade\Log;
use think\Request;

class CgmController extends UserInfoController
{
    use Send;

    /**
     * 硅基授权回调
     */
    public function callback(Request $request)
    {
        $appId = $request->header('appId','');
        $nonce = $request->header('nonce','');
        $signatureApp = $request->header('signature-app','');

        $type = $request->param('type',0);
        $content = $request->param('content');

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ":" . json_encode($content) , 'log');

        $result = 'FAIL';
        if (!empty($content) && $type == 201) {
            $cgmConfig = config('app.cgm_config')['sisensing'];
            $mySignature = md5($appId + $nonce + json_encode($content) + $cgmConfig['sign_secret']);
            //校验签名
            if ($mySignature == $signatureApp && $content['isAuthorized']) {
                $wx = new Weixin();
                $row = $wx->queryCommon('t_wx_consumer_info',
                    ['mobile' => $content['thirdBizId'], 'is_delete' => 0],
                    'id');
                if (!empty($row)) {
                    $result = 'SUCCESS';
                    $wx->insertCommon('t_glucometer_bind',
                        ['consumer_id' => $row['id'], 'type' => 'sisensing', 'biz_id' => $content['bizIds'][0]]);
                }
            }
        }

        $response = self::getinstance();
        $response->create($result, 'string', 200)->send();
    }

    public function glucometerSync(Request $request) {
        $userId = $request->param('userId','');
        $dataList = $request->param('dataList',array());

        $result = (new DeviceService())->glucometerDataSync($userId, $dataList);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}