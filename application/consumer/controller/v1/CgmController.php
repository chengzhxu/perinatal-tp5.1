<?php

namespace app\consumer\controller\v1;

use think\Request;

class CgmController extends \think\Controller
{
    public function dataByDate(Request $request) {
        $date = $request->param('date','');
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        // 返回内容
        // 用户手机号
        // 从硅基获取最新数据
        // 获取指尖血糖数据
        // 获取老的血糖数据 正常异常次数
        // 获取cgm血糖数据
        // 授权的品牌数组

        // insert ignore into
    }
}