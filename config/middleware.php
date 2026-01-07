<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------

// +----------------------------------------------------------------------
// | 中间件配置
// +----------------------------------------------------------------------
return [
    // 自定义日志
    'log'   => 'app\\common\\middleware\\LogMiddleware',

    // 微信token
    'token' => 'app\\common\\middleware\\TokenMiddleware',

    // sign
    'sign' => \app\common\middleware\SignMiddleware::class,

    // 跨域
    'cors' => 'app\\common\\middleware\\CorsMiddleware',

    // 后台
    'admin' => 'app\\common\\middleware\\AdminMiddleware',
//    'adminHeader' => 'app\\common\\middleware\\AdminHeaderMiddleware',
];
