<?php

namespace app\utils;

use app\common\model\Weixin;
use think\facade\Log;

class RegionUtil
{
    private $table = 't_sys_region';

    /**
     * 获取所有地区
    */
    public function getAllRegions(){
        try {
            $sql = "select * from " . $this->table;
            $allRegions = (new Weixin())->queryBySql($sql);


        }catch (\Exception $e){
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }

        return [];
    }



    private function tree($array, $pid = 0)
    {
        $tree = [];
        foreach ($array as $key => $value) {
            if ($value['region_parent_id'] == $pid) {
                $value['child'] = self::tree($array, $value['id']);
                if (!$value['child']) {
                    unset($value['child']);
                }
                $tree[] = $value['id'];
            }
        }

        return $tree;
    }
}