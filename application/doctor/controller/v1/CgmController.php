<?php

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\doctor\service\CgmService;
use app\doctor\service\DeviceService;
use app\utils\Send;
use think\facade\Env;
use think\facade\Log;
use think\Request;

class CgmController
{
    use Send;

    /**
     * 硅基授权回调
     */
    public function callback(Request $request)
    {
        $appId = $request->header('appId', '');
        $nonce = $request->header('nonce', '');
        $signatureApp = $request->header('signature-app', '');

        $type = $request->param('type', 0);
        $content = $request->param('content');

        $result = 'FAIL';
        if (!empty($content) && $type == 201) {
            $cgmConfig = config('app.cgm_config')['sisensing'];
            $mySignature = md5($appId . $nonce . json_encode(["content" => $content, "type" => 201]) . $cgmConfig['sign_secret']);
            //校验签名
            if (strtoupper($mySignature) == $signatureApp && $content['isAuthorized']) {
                $result = 'SUCCESS';
                $wx = new Weixin();
                $row = $wx->queryCommon('t_glucometer_bind',
                    ['consumer_id' => $content['thirdBizId'], 'type' => 'sisensing', 'biz_id' => $content['bizIds'][0]],
                    '*');
                if (empty($row)) {
                    $wx->insertCommon('t_glucometer_bind',
                        ['consumer_id' => $content['thirdBizId'], 'type' => 'sisensing', 'biz_id' => $content['bizIds'][0]]);
                    // 成功后需要同步历史数据
                    curlByPost(config('app.location.api_host') . '/v1/doctor/cgm/syncAllData',
                        ['consumerId' => $content['thirdBizId'], 'type' => 'sisensing', 'bizId' => $content['bizIds'][0]], [], 1);
                }
            }
        }

        $response = self::getinstance();
        $response->create(['code' => 200, 'msg' => $result, 'timestamp' => time(), 'data' => $result], 'json', 200)->send();
    }

    public function syncAllData(Request $request)
    {
        $consumerId = $request->param('consumerId');
        $type = $request->param('type', 'sisensing');
        $bizId = $request->param('bizId');

        $result = (new CgmService())->syncAllData($consumerId, $type, $bizId);
        self::returnMsg($result['code'], [], $result['msg']);
    }

    public function glucometerSync(Request $request)
    {
        $userId = $request->param('userId', '');
        $dataList = $request->param('dataList', array());

        $result = (new DeviceService())->glucometerDataSync($userId, $dataList);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}