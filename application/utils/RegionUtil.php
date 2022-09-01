<?php

namespace app\utils;

use app\common\model\Weixin;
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
            $sql        = "select name, region_code as regionCode, parent_region_code as parentRegionCode from " . $this->table;
            $allRegions = (new Weixin())->queryBySql($sql);

            return $this->tree($allRegions);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }

        return [];
    }


    private function tree($array, $pid = 0)
    {
        $tree = [];
        foreach ($array as $key => $value) {
            if ($value['parentRegionCode'] == $pid) {
                $value['child'] = $this->tree($array, $value['regionCode']);
                if ( !$value['child']) {
                    unset($value['child']);
                }
                $tree[] = $value;
            }
        }

        return $tree;
    }
}