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

use think\facade\Request;
use think\facade\Route;

//登陆
Route::view('admin/login', 'admin@login');

Route::group(
    [],
    function () {

        Route::view('admin/main', 'admin@main');

        //医生管理
        Route::view('admin/doctor/list', 'admin@doctor/list');
        Route::view('admin/doctor/refuse', 'admin@doctor/template/refuse');
        Route::view('admin/doctor/qrcode', 'admin@doctor/template/qrcode');

        Route::view('admin/newsAdd', 'admin@newsAdd');

        //字典列表
        Route::view('admin/dict/list', 'admin@dict/leftList');
        //字典添加页面
        Route::view('admin/dict/add', 'admin@dict/template/add');
        //字典编辑页面
        Route::view('admin/dict/edit', 'admin@dict/template/edit');
        //字典明细添加页面
        Route::view('admin/dictItem/add', 'admin@dict/template/itemadd');
        //字典明细编辑页面
        Route::view('admin/dictItem/edit', 'admin@dict/template/itemedit');


        /**员工*/
        Route::view('admin/user/list', 'admin@user/list');
        Route::view('admin/user/add', 'admin@user/template/add');
        Route::view('admin/user/edit', 'admin@user/template/edit');
        Route::view('admin/user/setUserRole', 'admin@user/template/setuserrole');

        Route::view('admin/user/userInfo', 'admin@user/template/userInfo');

        //医院信息
        Route::view('admin/hospital/list', 'admin@hospital/list');
        //医院信息添加
        Route::view('admin/hospital/add', 'admin@hospital/template/add');
        //含有上级医院的信息
        Route::view('admin/hospital/subAdd', 'admin@hospital/template/subadd');

        //添加账号
        Route::view('admin/hospital/account', 'admin@hospital/template/account');

        //设置门诊地址
        Route::view('admin/hospital/outpatient_address', 'admin@hospital/template/outpatient_address');

        Route::view('admin/hospital/template/center', 'admin@hospital/template/center');

        //修改
        Route::view('admin/hospital/edit', 'admin@hospital/template/edit');
        Route::view('admin/hospital/outpatientList', 'admin@hospital/template/outpatient_list');

        //资源管理
        Route::view('admin/res/list', 'admin@res/list');
        //新增
        Route::view('admin/res/add', 'admin@res/template/add');
        //编辑
        Route::view('admin/res/edit', 'admin@res/template/edit');

        //角色管理
        Route::view('admin/role/list', 'admin@role/list')->middleware(['admin']);
        Route::view('admin/role/add', 'admin@role/template/add');
        Route::view('admin/role/edit', 'admin@role/template/edit');
        Route::view('admin/role/authorization', 'admin@role/template/authorization');

        Route::view('admin/outpatient/list', 'admin@outpatient/list')->middleware(['admin']);
        Route::view('admin/outpatient/add', 'admin@outpatient/template/add');
        Route::view('admin/outpatient/edit', 'admin@outpatient/template/edit');
        Route::view('admin/permissions/list', 'admin@permissions/list');
        Route::view('admin/permissions/add', 'admin@permissions/template/add');
        Route::view('admin/permissionsrole/list', 'admin@permissionsrole/list');
        Route::view('admin/permissionsrole/template/authorization', 'admin@permissionsrole/template/authorization');
        Route::view('admin/permissionsrole/add', 'admin@permissionsrole/template/add');
        Route::view('admin/hospital/sethospitalrole', 'admin@hospital/template/sethospitalrole');

        Route::view('/admin/column/list', 'admin@column/list');
        Route::view('admin/column/add', 'admin@column/template/add');
        Route::view('admin/column/template/authorization', 'admin@column/template/authorization');

        Route::view('admin', 'admin@index');
    }
)->middleware(['log', 'admin']);



