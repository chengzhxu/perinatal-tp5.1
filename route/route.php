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

//医生端
//获取授权code
Route::rule(':version/doctor/getWeixinCode', 'doctor/:version.wechat/getWeixinCode');
//获取授权userInfo
Route::rule(':version/doctor/getWeixinUserInfo/:code', 'doctor/:version.wechat/getWeixinUserInfo');
//微信事件接入
Route::rule(':version/doctor/index', 'doctor/:version.weixin/index');
//注册
Route::rule(':version/doctor/register', 'doctor/:version.register/register', 'post');
//查询医生列表
Route::rule(':version/doctor/selectHospital', 'doctor/:version.select/selectHospital', 'get');
//查询医生列表
Route::rule(':version/doctor/selectDictItem/:subType', 'doctor/:version.select/selectDictItem', 'get');
//认证
Route::rule(':version/doctor/approve', 'doctor/:version.approvecs/approve', 'post');
// 工作室列表
Route::rule(':version/doctor/studio/motherlist', 'doctor/:version.studio/motherList', 'get');
//count组人数
Route::rule(':version/doctor/studio/countGroupNum', 'doctor/:version.studio/countGroupNum', 'get');
//count组人数
Route::rule(':version/doctor/studio/selectConsumerInfo/:consumerId', 'doctor/:version.studio/selectConsumerInfo', 'get');
//孕妇病例
Route::rule(':version/doctor/pregnantcase', 'doctor/:version.women/pregnantcase', 'post');
//测评结果
Route::rule(':version/doctor/evaluations', 'doctor/:version.evaluations/result', 'get');
//随访安排
Route::rule(':version/doctor/follow/arrangements', 'doctor/:version.follow/arrangements', 'post');
//随访日期设置
Route::rule(':version/doctor/follow/settingdate', 'doctor/:version.follow/settingdate', 'post');
//转组
Route::rule(':version/doctor/studio/updateGroupLabel/:consumerId/:itemId', 'doctor/:version.studio/updateGroupLabel','put');
//确认就诊
Route::rule(':version/doctor/studio/confirmDiagnosis', 'doctor/:version.studio/confirmDiagnosis','post');

//随访
Route::group(':version/doctor',function (){
    Route::rule('/visit/calendar', 'doctor/:version.visit/getVisitCalendar', 'get'); //随访日历
    Route::rule('/visit/history', 'doctor/:version.visit/getVisitHistory', 'get');   // 随访历史
    Route::rule('/visit/future', 'doctor/:version.visit/getVisitFuture', 'get');   // 随访预约
    Route::rule('/visit', 'doctor/:version.visit/addVisit', 'post');    // 添加随访F
    Route::rule('/visit/:id','doctor/:version.visit/delete','delete' ); //删除随访
});

//消费者测评
Route::rule(':version/consumer/evaluations', 'consumer/:version.evaluation/add', 'post');
Route::rule(':version/consumer/evaluations', 'consumer/:version.evaluation/edit', 'put');
Route::rule(':version/consumer/evaluations/:name', 'consumer/:version.evaluation/index', 'get');
Route::rule(':version/consumer/evaluations/:id', 'consumer/:version.evaluation/delete', 'delete');


//
Route::rule(':version/doctor/index', 'doctor/:version.Weixin/index');


// 测试
Route::rule('test/push/:id', 'test/Test/push', 'get');
Route::rule(':version/test/testseven', 'doctor/:version.test/testseven', 'get');

//后台
Route::rule(':version/admin/hospital', 'admin/:version.hospital/get', 'get');
Route::rule(':version/admin/docinfo', 'admin/:version.docinfo/get', 'get');
Route::rule(':version/admin/qrcode', 'admin/:version.qrcode/patch', 'patch');

//发送验证码
Route::rule(':version/doctor/sendsms', 'doctor/:version.sendsms/sendSms', 'post');


//token
//获取系统时间
Route::rule(':version/doctor/token/getSystemTime', 'doctor/:version.token/getSystemTime');
//获取token
Route::rule(':version/doctor/token/getToken', 'doctor/:version.token/getToken');
