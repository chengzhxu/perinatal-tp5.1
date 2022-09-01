<?php

namespace app\admin\controller\v1;

use app\utils\AdminSend;
use think\Request;

class UtilController
{
    use AdminSend;

    /**
     * 获取省市区三级联动数据
    */
    public function regions(Request $request){
        $params = $this->request->param();


    }
}