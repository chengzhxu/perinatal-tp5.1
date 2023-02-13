<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: yunwuxin <448901948@qq.com>
// +----------------------------------------------------------------------

return [

    // 孕妇端推送 获取体重推送数据
    \app\consumer\command\WeightPushDataCommand::class,

    // 医生端 微信推送
    \app\doctor\command\SendWxTemplateMsg::class,

    // 重置老用户的中线曲线
    \app\consumer\command\MidlineCommand::class,

    // 重置消费者的体重曲线
    \app\consumer\command\ResetWeightCurveCommand::class,

    // 初始化用户胎次信息
    \app\consumer\command\InitConsumerBirthCommand::class,

    // 初始化微信用户标签信息
    \app\consumer\command\WechatUserTag::class,
];
