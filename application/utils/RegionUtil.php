<?php

namespace app\utils;

use app\common\model\Weixin;
use think\facade\Cache;
use think\facade\Log;

class RegionUtil
{
    private $table = 't_system_region';

    /**
     * 获取所有地区
     */
    public function getAllRegions()
    {
        try {
            $redisKey = 'region:all';
            $result   = Cache::store('redis')->get($redisKey);
            if ( !$result) {
                $sql        = "select name as label, region_code as value, parent_region_code as parentRegionCode from " . $this->table;
                $allRegions = (new Weixin())->queryBySql($sql);
                $result     = $this->tree($allRegions);

                Cache::store('redis')->set($redisKey, $result, 2592000);        //一个月
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }

        return [];
    }

    public function findRegionNameByCode($regionCode)
    {
        if ( !$regionCode) return '';

        $region = (new Weixin())->queryCommon($this->table, ['region_code' => $regionCode], 'name');

        return $region ? $region['name'] : '';
    }


    private function tree($array, $pid = 0)
    {
        $tree = [];
        foreach ($array as $key => $value) {
            if ($value['parentRegionCode'] == $pid) {
                $value['children'] = $this->tree($array, $value['value']);
                if ( !$value['children']) {
                    unset($value['children']);
                }
                unset($value['parentRegionCode']);
                $tree[] = $value;
            }
        }

        return $tree;
    }
}