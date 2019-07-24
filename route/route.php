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

Route::rule('v1/doctor/wx','v1/Weixin/index');

// 测试
Route::rule('test/push/:id','test/Test/push', 'get');

//消费者测评
Route::rule(':version/evaluations/add','consumer/:version.evaluation/add', 'post');
Route::rule(':version/evaluations/edit','consumer/:version.evaluation/edit', 'put');
Route::rule(':version/evaluations/:name','consumer/:version.evaluation/index', 'get');
