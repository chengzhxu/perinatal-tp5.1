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

use think\facade\Route;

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


// 后台登陆
Route::rule(':version/admin/api/login', 'admin/:version.adminLogin/login', 'post');

//后台登陆分组
Route::group(':version/admin/api', function () {
    //获取用户信息
    Route::rule('/user', 'admin/:version.AdminUser/userInfo', 'get|option');
    //字典主表查询
    Route::rule('/dict/list', 'admin/:version.Dict/dictList', 'get|option');
    //字典附表查询
    Route::rule('/dict/item/list', 'admin/:version.Dict/dictItemList', 'get|option');
    //新增字典明细信息
    Route::rule('/dict/item', 'admin/:version.Dict/addDictItem', 'post|option');
    //新增字典
    Route::rule('/dict', 'admin/:version.Dict/addDict', 'post|option');
    //修改字典明细信息
    Route::rule('/dict/item', 'admin/:version.Dict/editDictItem', 'put|option');
    //修改字典信息
    Route::rule('/dict', 'admin/:version.Dict/editDict', 'put|option');
    //删除字典明细信息
    Route::rule('/dict/item/:id', 'admin/:version.Dict/delDictItem', 'delete|option');
    //删除主表信息
    Route::rule('/dict/:id', 'admin/:version.Dict/delDict', 'delete|option');


    //角色列表
    Route::rule('/role/list', 'admin/:version.SysRole/listRole', 'get|option');
    //新增角色
    Route::rule('/role', 'admin/:version.SysRole/addRole', 'post|option');
    //启用禁用角色
    Route::rule('/role/:roleId/enable/:roleState', 'admin/:version.SysRole/enableRole', 'put|option') ->pattern(
        [
            'consumerId' => '\d+',
            'roleState' => '\d+'
        ]);
    //更新角色
    Route::rule('/role', 'admin/:version.SysRole/editRole', 'put|option');
    //删除角色
    Route::rule('/role/:roleId', 'admin/:version.SysRole/delRole', 'delete|option') ->pattern(['consumerId' => '\d+']);
    //资源新增更新
    Route::rule("/res", "admin/:version.SysRes/addRes", "post|option");
    //资源列表
    Route::rule("/res/list", "admin/:version.SysRes/resList", "get|option");
    //资源树
    Route::rule("/res/tree", "admin/:version.SysRes/resTree", "get|option");
    //单条资源信息
    Route::rule("/res/:resId", "admin/:version.SysRes/geTrees", "get|option") ->pattern(['consumerId' => '\d+']);
    //获取导航菜单列表
    Route::rule("/res/menuList", "admin/:version.SysRes/getMenuList", "get|option") ->pattern(['consumerId' => '\d+']);
}) ->middleware(['log', 'cors', 'admin']);
