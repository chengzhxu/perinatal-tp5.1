<?php

namespace app\admin\controller\v1;

use app\utils\AdminSend;
use app\utils\RegionUtil;
use think\Request;

class UtilController
{
    use AdminSend;

    /**
     * 获取省市区三级联动数据
     */
    public function regions()
    {
        $result = (new RegionUtil())->getAllRegions();

        self::returnMsg(200, $result, '');
    }
}