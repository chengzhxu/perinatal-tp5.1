<?php

namespace app\doctor\controller\v1;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\TagsService;
use app\doctor\service\CgmService;
use app\doctor\service\TokenService;
use app\utils\Send;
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
                $wx->queryBySql("INSERT INTO t_glucometer_bind (consumer_id, `type`, biz_id, `state`) VALUES ({$content['thirdBizId']}, 'sisensing', '{$content['bizIds'][0]}', 0) ON DUPLICATE KEY UPDATE `state` = VALUES(`state`), `biz_id` = VALUES(`biz_id`)");
                // 成功后需要同步历史数据
                curlByPost(config('app.location.api_host') . '/v1/doctor/cgm/syncAllData',
                    ['consumerId' => $content['thirdBizId'], 'type' => 'sisensing', 'bizId' => $content['bizIds'][0]], [], 1);
                // 给用户打CGM 标签
                $tagId = $wx->queryCommon('t_common_tags', ['name' => 'CGM'], 'id');
                if (!empty($tagId)) {
                    $hospital = (new HospitalModel())->findConsumerHospitalIfo($content['thirdBizId'], 'hospital.id');
                    try {
                        (new TagsService())->makeConsumerTag([
                            'consumerId' => $content['thirdBizId'],
                            'hospitalId' => $hospital['id'],
                            'tagId' => $tagId['id'],
                            'type' => 0
                        ]);
                    } catch (\Exception $e) {
                    }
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

    public function dataByRange(Request $request)
    {
        $tokenRes = (new TokenService())->checkToken();
        if (empty($tokenRes['data'])) {
            self::returnMsg($tokenRes['code'], [], 'token不正确');
        }
        $hospitalId = $tokenRes['data']['hospitalId'];
        if (empty($hospitalId)) {
            self::returnMsg(4400, [], 'token不正确');
        }
        $consumerId = $request->param('consumerId', '');
        $beginDate = $request->param('beginDate', '');
        $endDate = $request->param('endDate', '');

        $result = (new CgmService())->dataByRange($consumerId, $hospitalId, $beginDate, $endDate);
        self::returnMsg($result['code'], $result['data'], $result['msg']);
    }

    public function lastSync(Request $request)
    {
        $consumerId = $request->param('consumerId', '');
        (new CgmService())->ayncLastData($consumerId);
        self::returnMsg(200, [], 'success');
    }

    public function setBounds(Request $request)
    {
        $tokenRes = (new TokenService())->checkToken();
        if (empty($tokenRes['data'])) {
            self::returnMsg($tokenRes['code'], [], 'token不正确');
        }
        $hospitalId = $tokenRes['data']['hospitalId'];
        $type = $request->param('type', -1);
        if (empty($hospitalId) || $type < 0 || $type > 1) {
            self::returnMsg(4400, [], '参数不正确');
        }
        $lowerLimit = $request->param('lowerLimit', 0);
        $upperLimit = $request->param('upperLimit', 0);
        $warning = $request->param('warning', 0);
        $warningLower = $request->param('warningLower', 0);
        $warningUpper = $request->param('warningUpper', 0);
        (new Weixin())->queryBySql("INSERT INTO t_hospital_cgm_bound (hospital_id, lower_limit, upper_limit, `type`, warning, warning_lower, warning_upper) VALUES ({$hospitalId}, {$lowerLimit}, {$upperLimit}, {$type},{$warning}, {$warningLower}, {$warningUpper}) ON DUPLICATE KEY UPDATE lower_limit=VALUES(lower_limit), upper_limit=VALUES(upper_limit), warning=VALUES(warning), warning_lower=VALUES(warning_lower), warning_upper=VALUES(warning_upper)");
        self::returnMsg(200, [], 'success');
    }

    public function bounds(Request $request)
    {
        $tokenRes = (new TokenService())->checkToken();
        if (empty($tokenRes['data'])) {
            self::returnMsg($tokenRes['code'], [], 'token不正确');
        }
        $hospitalId = $tokenRes['data']['hospitalId'];
        if (empty($hospitalId)) {
            self::returnMsg(4400, [], 'token不正确');
        }
        $result = (new CgmService())->getHospitalBounds($hospitalId);
        self::returnMsg(200, $result, 'success');
    }
}