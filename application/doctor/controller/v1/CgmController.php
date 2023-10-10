<?php

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\doctor\service\DeviceService;
use app\utils\Send;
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
        $appId = $request->header('appId','');
        $nonce = $request->header('nonce','');
        $signatureApp = $request->header('signature-app','');

        $type = $request->param('type',0);
        $content = $request->param('content');

        $result = 'FAIL';
        if (!empty($content) && $type == 201) {
            $cgmConfig = config('app.cgm_config')['sisensing'];
            $mySignature = md5($appId . $nonce . json_encode(["content" => $content, "type" => 201]) . $cgmConfig['sign_secret']);
            //校验签名
            if (strtoupper($mySignature) == $signatureApp && $content['isAuthorized']) {
                $result = 'SUCCESS';
                (new Weixin())->insertCommon('t_glucometer_bind',
                    ['consumer_id' => $content['thirdBizId'], 'type' => 'sisensing', 'biz_id' => $content['bizIds'][0]]);
                // 成功后需要同步历史数据
            }
        }

        $response = self::getinstance();
        $response->create($result, 'string', 200)->send();
    }

    public function syncAllData(Request $request) {

    }

    public function glucometerSync(Request $request) {
        $userId = $request->param('userId','');
        $dataList = $request->param('dataList',array());

        $result = (new DeviceService())->glucometerDataSync($userId, $dataList);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}