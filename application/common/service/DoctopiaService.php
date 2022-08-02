<?php

namespace app\common\service;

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

        $data = [
            'mobile'     => $params['mobile'],
            'sportsName' => $params['sportsName'],
            'startTime'  => $params['startTime'],
            'endTime'    => $params['endTime'],
            'source'     => 1
        ];
        if ( !empty($params['recordDate'])) $data['dwDate'] = $params['recordDate'];
        if ( !empty($params['resultId'])) $data['sourceId'] = $params['resultId'];

        $syncData = json_encode($data);
        $config   = config('app.doctopia_config');
        $host     = !empty($config['studioapi_host']) ? $config['studioapi_host'] : '';

        $url = $host . '/sports/sync';
        $res = curlPost($url, $syncData);

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . "url:" . $url . ";param:" . $syncData . ";return:" . $res, 'log');

//        $res = json_decode($res, TRUE);

        return TRUE;
    }
}