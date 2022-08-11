<?php

namespace app\common\service;

use app\common\model\Weixin;
use app\utils\Constant;
use think\facade\Log;

class DoctopiaService
{
    /**
     * 同步用户运动数据到业务端
     */
    public function syncConsumerSportsData(array $params)
    {
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";params:" . json_encode($params), 'log');

        $validateParam = ['mobile', 'sportsName', 'startTime', 'endTime'];
        foreach ($validateParam as $param) {
            if (empty($params[$param])) return FALSE;
        }

        if (empty($params['icon'])) {
            $sportWay = (new Weixin())->queryCommon('t_consumer_sport_way',
                ['name' => $params['sportsName']], 'icon');

            $params['icon'] = !empty($sportWay['icon']) ? $sportWay['icon'] : Constant::CONSUMER_SPORTS_DEFAULT_ICON;
        }

        $data = [
            'mobile'     => $params['mobile'],
            'sportsName' => $params['sportsName'],
            'startTime'  => $params['startTime'],
            'endTime'    => $params['endTime'],
            'icon'       => $params['icon'],
            'source'     => 1
        ];
        if ( !empty($params['recordDate'])) $data['dwDate'] = $params['recordDate'];
        if ( !empty($params['resultId'])) $data['sourceId'] = $params['resultId'];
        if ( !empty($params['isUpdate'])) $data['isUpdate'] = $params['isUpdate'];

        $header     = ['Content-Type:application/json'];
        $syncData = json_encode($data);
        $config   = config('app.doctopia_config');
        $host     = !empty($config['studioapi_host']) ? $config['studioapi_host'] : '';

        $url = $host . '/tools/sports/sync';
        $res = curlPost($url, $syncData, $header, '', 1);

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "url:" . $url . ";param:" . $syncData . ";return:" . $res, 'log');

//        $res = json_decode($res, TRUE);

        return TRUE;
    }
}