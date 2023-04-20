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

// 测试
Route::rule('test/push/:id', 'test/Test/push', 'get');
Route::rule(':version/test/testseven', 'doctor/:version.test/testseven', 'get');
Route::rule(':version/test/delRedis', 'doctor/:version.test/delRedis', 'get');

//token
//获取系统时间
Route::rule(':version/doctor/token/getSystemTime', 'doctor/:version.token/getSystemTime');
//获取token
Route::rule(':version/doctor/token/getToken', 'doctor/:version.token/getToken');

// 后台登陆
Route::rule(':version/admin/api/login', 'admin/:version.adminLogin/login', 'post');

// 注销登陆
Route::rule(':version/admin/api/logout', 'admin/:version.adminLogin/logout', 'post');

// 记录查询数据
Route::rule(':version/admin/api/record', 'admin/:version.dataShow/record', 'post|options');

//获取省市区三级数据
Route::rule(':version/admin/api/regions', 'admin/:version.util/regions', 'get|options');

//后台登陆分组
Route::group(
    ':version/admin/api',
    function () {

        Route::group([], function () {

            //员工列表
            Route::rule("/user/list", "admin/:version.SysUser/listUser", "get|options");

            //员工选择角色列表
            Route::rule("/user/role", "admin/:version.SysUser/roleList", "get|options");
            //设置用户角色
            Route::rule("/user/role", "admin/:version.SysUser/saveUserRole", "post|options");

            //获取员工信息
            Route::rule("/user/:id", "admin/:version.SysUser/findUser", "get|options")->pattern(['id' => '\d+']);
            //获取用户信息
            Route::rule('/user', 'admin/:version.AdminUser/userInfo', 'get|options');
            //添加员工信息
            Route::rule("/user", "admin/:version.SysUser/addUser", "post|options");
            //修改员工信息
            Route::rule("/user", "admin/:version.SysUser/editUser", "put|options");
            //删除员工信息
            Route::rule("/user/:id", "admin/:version.SysUser/delUser", "delete|options")->pattern(['id' => '\d+']);

            Route::rule('/qrcode', 'admin/:version.Qrcode/patch', 'patch|options');
        })->middleware('admin', 'sys');

        Route::group([], function () {

            //角色列表
            Route::rule('/role/list', 'admin/:version.SysRole/listRole', 'get|options');
            // 获取资源信息
            Route::rule("/role/getResList", "admin/:version.SysRole/getResList", "get|options");
            //授权
            Route::rule("/role/authorization", "admin/:version.SysRole/authorization", "post|options");
            //新增角色
            Route::rule('/role', 'admin/:version.SysRole/addRole', 'post|options');
            //启用禁用角色
            Route::rule('/role/:roleId/enable/:roleState', 'admin/:version.SysRole/enableRole', 'put|options')->pattern(
                [
                    'consumerId' => '\d+',
                    'roleState'  => '\d+',
                ]
            );
            //更新角色
            Route::rule('/role', 'admin/:version.SysRole/editRole', 'put|options');
            //删除角色
            Route::rule('/role/:roleId', 'admin/:version.SysRole/delRole', 'delete|options')->pattern(['roleId' => '\d+']);
        })->middleware('admin', 'sys_user');

        Route::group([], function () {

            //字典附表查询
            Route::rule('/dict/item/list', 'admin/:version.Dict/dictItemList', 'get|options');
            //字典主表查询
            Route::rule('/dict/list', 'admin/:version.Dict/dictList', 'get|options');

            //新增字典明细信息
            Route::rule('/dict/item', 'admin/:version.Dict/addDictItem', 'post|options');
            //新增字典
            Route::rule('/dict', 'admin/:version.Dict/addDict', 'post|options');
            //修改字典明细信息
            Route::rule('/dict/item', 'admin/:version.Dict/editDictItem', 'put|options');
            //修改字典信息
            Route::rule('/dict', 'admin/:version.Dict/editDict', 'put|options');
            //删除字典明细信息
            Route::rule('/dict/item/:id', 'admin/:version.Dict/delDictItem', 'delete|options');
            //删除主表信息
            Route::rule('/dict/:id', 'admin/:version.Dict/delDict', 'delete|options');
        })->middleware('admin', 'sys_res');

        Route::group([], function () {

            //资源新增更新
            Route::rule("/res", "admin/:version.SysRes/addRes", "post|options");
            //资源列表
            Route::rule("/res/list", "admin/:version.SysRes/resList", "get|options");
            //资源树
            Route::rule("/res/tree", "admin/:version.SysRes/resTree", "get|options");
            //获取导航菜单列表
            Route::rule("/res/menuList", "admin/:version.SysRes/getMenuList", "get|options");

            //单条资源信息
            Route::rule("/res/:resId", "admin/:version.SysRes/geTrees", "get|options")->pattern(['resId' => '\d+']);
            //资源更新
            Route::rule("/res", "admin/:version.SysRes/editRes", "put|options");
            //删除资源信息
            Route::rule("/res/:id", "admin/:version.SysRes/delRes", "delete|options")->pattern(['id' => '\d+']);
        })->middleware('admin', 'sys_dict');

        Route::group([], function () {

            Route::rule('/hospital/outpatient', 'admin/:version.hospital/selectOutpatient', 'get|options');
            Route::rule('/hospital/addOutpatient', 'admin/:version.hospital/addOutpatient', 'post|options');
            //激活门诊
            Route::rule('/hospital/activation', 'admin/:version.hospital/activation', 'post|options');
            //取消门诊
            Route::rule('/hospital/disActivation', 'admin/:version.hospital/disActivation', 'delete|options');

            //更新/设置 医院门诊地址
            Route::rule('/hospital/setOpAddress', 'admin/:version.hospital/setOutpatientAddress', 'post|options');
            //选择医院信息
            Route::rule('/hospital/select', 'admin/:version.hospital/firstHospital', 'get|options');
            Route::rule('/hospital/list', 'admin/:version.hospital/hospitalList', 'get|options');

            Route::rule('/updatePermission', 'admin/:version.hospital/updatePermission', 'put|options');

            //删除医院信息
            Route::rule('/hospital/:id', 'admin/:version.hospital/del', 'delete|options')->pattern(['id' => '\d+']);
            //添加医院信息
            Route::rule('/hospital', 'admin/:version.hospital/add', 'post|options');
            //修改医院信息
            Route::rule('/hospital', 'admin/:version.hospital/edit', 'put|options');

            Route::rule('/centerPermissionLimit', 'admin/:version.hospital/centerPermissionLimit', 'post|options');

            Route::rule('/getPermissionLimit', 'admin/:version.hospital/getPermissionLimit', 'get|options');

            Route::rule('/getTimeLimitList', 'admin/:version.hospital/getTimeLimitList', 'get|options');

            //医院信息
            Route::rule('/hospital', 'admin/:version.hospital/get', 'get|options');

            // 医院角色授权
            Route::rule('/setHospitalRole', 'admin/:version.hospital/setHospitalRole', 'post|options');
        })->middleware('admin', 'sys_org');

        Route::group([], function () {

            Route::rule('/doctor/hospitalAll', 'admin/:version.DocInfo/hospitalAll', 'get|options');
            Route::rule('/doctor/pass', 'admin/:version.DocInfo/doctorPass', 'put|options');
            Route::rule('/doctor/reset', 'admin/:version.DocInfo/resetPassword', 'put|options');
            Route::rule('/doctor/refused', 'admin/:version.DocInfo/doctorRefused', 'put|options');

            Route::rule('/docinfo', 'admin/:version.DocInfo/get', 'get|options');
        })->middleware('admin', 'sys_role');

        Route::group([], function () {

            //门诊
            Route::rule('/outpatient/select', 'admin/:version.outpatient/firstOutpatient', 'get|options');
            Route::rule('/outpatient/list', 'admin/:version.outpatient/outpatientList', 'get|options');

            //删除医院信息
            Route::rule('/outpatient/:id', 'admin/:version.outpatient/outpatientDelete', 'delete|options')->pattern(
                ['id' => '\d+']
            );

            //添加门诊信息
            Route::rule('/outpatient', 'admin/:version.outpatient/outpatientAdd', 'post|options');
            //修改门诊信息
            Route::rule('/outpatient', 'admin/:version.outpatient/outpatientUpdate', 'put|options');
        })->middleware('admin', 'outpatient');

        Route::group([], function () {

            // 查询权限列表
            Route::rule('/getPermissionsList', 'admin/:version.permissions/getPermissionsList', 'get|options');

            // 查询权限列表
            Route::rule('/getPermissionsTree', 'admin/:version.permissions/getPermissionsTree', 'get|options');

            // 新增权限管理
            Route::rule('/insertPermissions', 'admin/:version.permissions/insertPermissions', 'post|options');

            // 新增权限管理
            Route::rule('/updatePermissions', 'admin/:version.permissions/updatePermissions', 'put|options');
        })->middleware('admin', 'permissions_list');

        Route::group([], function () {

            // 查询角色列表
            Route::rule('/getRoleList', 'admin/:version.permissions/getRoleList', 'get|options');
            Route::rule('/role/select', 'admin/:version.permissions/firstRole', 'get|options');

            // 查询角色权限列表
            Route::rule('/selectRolePermissionsList', 'admin/:version.permissions/selectRolePermissionsList', 'get|options');

            // 角色授权
            Route::rule('/assignPermissions', 'admin/:version.permissions/assignPermissions', 'post|options');

            // 新增角色
            Route::rule('/insertRole', 'admin/:version.permissions/insertRole', 'post|options');
        })->middleware('admin', 'role_list');

        Route::group([], function () {

            // 列表权限管理
            Route::rule('/getColumnPermissionsTree', 'admin/:version.hospital/getColumnPermissionsTree', 'get|options');

            // 删除列表节点
            Route::rule('/updateColumnPermissions', 'admin/:version.hospital/updateColumnPermissions', 'put|options');

            // 新增列表节点
            Route::rule('/insertColumnPermissions', 'admin/:version.hospital/insertColumnPermissions', 'post|options');

            // 获取列权限列表
            Route::rule('/getColumnPermissionsList', 'admin/:version.hospital/getColumnPermissionsList', 'get|options');

            // 获取医院列权限列表
            Route::rule('/selectHospitalPermissionsList', 'admin/:version.hospital/selectHospitalPermissionsList', 'get|options');

            // 为医院分配列权限
            Route::rule('/assignHospitalPermissions', 'admin/:version.hospital/assignHospitalPermissions', 'post|options');
        })->middleware(['admin']);

        //孕育科教
        Route::group(['name' => '/pregnant/teach/hospital'], function () {
            Route::rule('category/set', 'admin/:version.PregnantTeach/setHospitalCategory', 'post|options');
            Route::rule('schema/set', 'admin/:version.PregnantTeach/setHospitalSchema', 'post|options');
        });

        //当前用户菜单信息
        Route::rule("/res/getCurUserMenu", "admin/:version.SysRes/getCurUserMenu", "get|options")->middleware(['admin']);

        // 查询数据
        Route::rule('/getDataShow', 'admin/:version.dataShow/getDataShow', 'get|options')->middleware(['admin']);

        Route::rule('/dataShow/export', 'admin/:version.dataShow/export', 'get|options')->middleware(['admin']);
    }
)->middleware(['log']);
