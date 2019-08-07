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

Route::rule('v1/doctor/wx', 'v1/Weixin/index');


//消费者测评
Route::rule(':version/consumer/evaluations', 'consumer/:version.evaluation/add', 'post');
Route::rule(':version/consumer/evaluations', 'consumer/:version.evaluation/edit', 'put');
Route::rule(':version/consumer/evaluations/:name', 'consumer/:version.evaluation/index', 'get');
Route::rule(':version/consumer/evaluations/:id', 'consumer/:version.evaluation/delete', 'delete');

//
//Route::rule(':version/doctor/index', 'doctor/:version.Weixin/index');


// 测试
Route::rule('test/push/:id', 'test/Test/push', 'get');
Route::rule(':version/test/testseven', 'doctor/:version.test/testseven', 'get');

//后台
Route::rule(':version/admin/hospital', 'admin/:version.hospital/get', 'get');
Route::rule(':version/admin/docinfo', 'admin/:version.docinfo/get', 'get');
Route::rule(':version/admin/qrcode', 'admin/:version.qrcode/patch', 'patch');
Route::rule(':version/admin/doctorPass', 'admin/:version.docinfo/doctorPass', 'put');
Route::rule(':version/admin/doctorRefused', 'admin/:version.docinfo/doctorRefused', 'put');


//token
//获取系统时间
Route::rule(':version/doctor/token/getSystemTime', 'doctor/:version.token/getSystemTime');
//获取token
Route::rule(':version/doctor/token/getToken', 'doctor/:version.token/getToken');
