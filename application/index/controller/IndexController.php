<?php
namespace app\index\controller;

use app\common\exception\BaseException;
use app\common\exception\FailureException;
use think\exception\ValidateException;

class IndexController
{
    public function index()
    {
        // 抛出 HTTP 异常
        //        throw new \think\exception\HttpException(404, '异常消息');
        //        abort(404, '异常消息');

        // 使用think自带异常类抛出异常
        //        throw new \think\Exception('异常消息', 10006);

        // 使用助手函数抛出异常
        //        exception('异常消息', 10006);

        //        throw new HttpException(500, '参数错误');

//        throw new FailureException(['code' => 500, 'errorCode' => '10000011', 'msg' =>'错误信息']);

        return '<style type="text/css">*{ padding: 0; margin: 0; } div{ padding: 4px 48px;} a{color:#2E5CD5;cursor: pointer;text-decoration: none} a:hover{text-decoration:underline; } body{ background: #fff; font-family: "Century Gothic","Microsoft yahei"; color: #333;font-size:18px;} h1{ font-size: 100px; font-weight: normal; margin-bottom: 12px; } p{ line-height: 1.6em; font-size: 42px }</style><div style="padding: 24px 48px;"> <h1>:) </h1><p> ThinkPHP V5.1<br/><span style="font-size:30px">12载初心不改（2006-2018） - 你值得信赖的PHP框架</span></p></div><script type="text/javascript" src="https://tajs.qq.com/stats?sId=64890268" charset="UTF-8"></script><script type="text/javascript" src="https://e.topthink.com/Public/static/client.js"></script><think id="eab4b9f840753f8e7"></think>';
    }

    public function hello($name = 'ThinkPHP5')
    {
        return 'hello,' . $name;
    }
}
