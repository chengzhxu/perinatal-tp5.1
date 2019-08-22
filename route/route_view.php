<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    route_view.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/15 21:09
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

use think\facade\Route;

Route::view('admin/login','admin@login');
Route::view('admin/main','admin@main');

//医生管理
Route::view('admin/doctor/list','admin@doctor/list');
Route::view('admin/doctor/refuse','admin@doctor/template/refuse');
Route::view('admin/doctor/qrcode','admin@doctor/template/qrcode');

Route::view('admin/newsAdd','admin@newsAdd');

//字典列表
Route::view('admin/dict/list','admin@dict/leftList');
//字典添加页面
Route::view('admin/dict/add','admin@dict/template/add');
//字典编辑页面
Route::view('admin/dict/edit','admin@dict/template/edit');
//字典明细添加页面
Route::view('admin/dictItem/add','admin@dict/template/itemadd');
//字典明细编辑页面
Route::view('admin/dictItem/edit','admin@dict/template/itemedit');


/**员工*/
Route::view('admin/user/list','admin@user/list');
Route::view('admin/user/add','admin@user/template/add');
Route::view('admin/user/edit','admin@user/template/edit');

//医院信息
Route::view('admin/hospital/list','admin@hospital/list');


//角色管理
Route::view('admin/role/list','admin@role/list');

Route::view('admin','admin@index');

