<?php

namespace app\common\service;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use think\facade\Env;
use think\facade\Log;

class MiddleService
{
    private $host;
    private $clientId;
    private $appId;

    public function __construct()
    {
        $config         = config('app.middle_config');
        $this->host     = !empty($config['host']) ? $config['host'] : Env::get('MIDDLE_HOST');
        $this->clientId = !empty($config['client_id']) ? $config['client_id'] : Env::get('MIDDLE_CLIENT_ID');
        $this->appId    = !empty($config['app_id']) ? $config['app_id'] : Env::get('MIDDLE_APP_ID');
    }

    /**
     * 同步用户到中台
     */
    public function syncConsumerToMiddle($mobile = '', $data = [])
    {
        if ( !$data && !$mobile) return FALSE;

        if ( !$data) {
            $consumer = (new WxConsumerInfoModel())->item(['mobile' => $mobile]);
            if ( !$consumer) return FALSE;

            $model  = new Weixin();
            $wxUser = $model->queryCommon(
                't_wx_user_info',
                ['id' => $consumer['user_id']], '*');

            $data = [
                'phone'        => $mobile,
                'babyBirth'    => $consumer['due_date'],
                'consumerName' => $consumer['real_name'],
                'sex'          => $consumer['sex'],
                'avatar'       => $wxUser ? $wxUser['head_img_url'] : '',
                'province'     => $wxUser ? $wxUser['province'] : '',
                'city'         => $wxUser ? $wxUser['city'] : '',
                'address'      => $wxUser ? $wxUser['area'] : '',
                'birthday'     => $consumer['birth_date'],
                'babyInfoList' => []
            ];

            $currentBabyInfo = [];
            if ( !empty($consumer['due_date'])) {
                $currentBabyInfo = [
                    'babyBirth'  => $consumer['due_date'],
                    'birthIndex' => 1
                ];
            }

            $isPregnancy = 0;               //是否孕期
            if ( !empty($consumer['due_date']) && strtotime($consumer['due_date']) > time()) {
                $isPregnancy            = 1;
                $data['babyInfoList'][] = $currentBabyInfo;
            }

            //获取宝宝信息
            $babyRes = $model->selectCommon(
                't_delivery_result',
                ['consumer_id' => $consumer['id'], 'is_delete' => 0],
                '*', 1, 999,
                'delivery_time desc');

            if (count($babyRes)) {
                if ( !$isPregnancy) {
                    $data['babyInfoList'][0]['babyBirth']  = $babyRes[0]['delivery_time'];              //宝宝生日
                    $data['babyInfoList'][0]['birthIndex'] = count($babyRes);                           //分娩胎数

                    $babyInfo = $model->queryCommon(
                        't_delivery_baby_info',
                        ['delivery_id' => $babyRes[0]['id'], 'is_delete' => 0], '*');
                    if ($babyInfo) {
                        $data['babyInfoList'][0]['sex']         = $babyInfo['gender'];
                        $data['babyInfoList'][0]['birthWeight'] = $babyInfo['born_weight'] / 1000;
                    }
                } else {
                    $data['babyInfoList'][0]['birthIndex'] = count($babyRes) + 1;                       //分娩胎数
                }
            }

            if ( !$data['babyInfoList'] && !empty($currentBabyInfo['babyBirth'])) $data['babyInfoList'][] = $currentBabyInfo;
        }

        $paramsData = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($data && !empty($data['babyInfoList']) && !empty($data['babyInfoList'][0]['babyBirth'])) {
            $header = ['clientId:' . $this->clientId, 'appId:' . $this->appId, 'Content-Type:application/json'];
            $url    = $this->host . '/yly-user/v1/syncUser/syncConsumerFromPerinatal';
            $res    = curlPost($url, $paramsData, $header, "", 1);

            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "url:" . $url . ";header:" . json_encode($header) . ";param:" . $paramsData . ";return:" . $res, 'log');

            $res = json_decode($res, TRUE);
            if ( !empty($res['code']) && $res['code'] == 200) return TRUE;
        } else {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . $paramsData, 'log');
        }

        return FALSE;
    }


    /**
     * 预支付下单
     */
    public function payOrder(array $params)
    {
        if ( !$params) return FALSE;

        $paramsData = json_encode($params, JSON_UNESCAPED_UNICODE);
        $header     = ['clientId:' . $this->clientId, 'appId:' . $this->appId, 'Content-Type:application/json'];
        $url        = $this->host . config('app.middle_pay_order_url');

        $res = curlPost($url, $paramsData, $header);

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "url:" . $url . ";header:" . json_encode($header) . ";param:" . $paramsData . ";return:" . $res, 'log');

        $res = json_decode($res, TRUE);

        if ( !$res || empty($res['code']) || $res['code'] != 200 || empty($res['data'])) return FALSE;

        return $res['data'];
    }
}