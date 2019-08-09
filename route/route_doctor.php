<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    route_evaluation.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/31 15:33
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

//随访
// 微信相关 + 注册认证
use think\facade\Route;

Route::group(':version/doctor',function (){
    //随访日历
    Route::rule('/visit/calendar', 'doctor/:version.visit/getVisitCalendar', 'get|options');
    // 随访历史
    Route::rule('/visit/history', 'doctor/:version.visit/getVisitHistory', 'get|options');
    // 随访预约
    Route::rule('/visit/future', 'doctor/:version.visit/getVisitFuture', 'get|options');
    // 添加随访
    Route::rule('/visit', 'doctor/:version.visit/addVisit', 'post|options');
    //删除随访
    Route::rule('/visit/:id','doctor/:version.visit/delete','delete|options' ) -> pattern(['consumerId' => '\d+']);
    //修改随访
    Route::rule('/visit','doctor/:version.visit/editVisit','put|options' );

    Route::rule('/getWeixinCode', 'doctor/:version.wechat/getWeixinCode'); //获取code
    Route::rule('/getWeixinUserInfo/:code', 'doctor/:version.wechat/getWeixinUserInfo'); //获取微信userInfo
    Route::rule('/index', 'doctor/:version.weixin/index'); //微信事件接入

    //注册
    Route::rule('/register', 'doctor/:version.register/register', 'post|options');
    //认证
    Route::rule('/approve', 'doctor/:version.approvecs/approve', 'post|options');
    //查询医院列表
    Route::rule('/selectHospital', 'doctor/:version.select/selectHospital', 'get|options');
    //查询职务列表
    Route::rule('/selectDictItem/:subType', 'doctor/:version.select/selectDictItem', 'get|options');
    //发送验证码
    Route::rule('/sendsms', 'doctor/:version.sendsms/sendSms', 'post|options');
});

//个人中心
Route::group(':version/doctor/my',function (){
    // 获取医生个人资料
    Route::rule('/getDoctorUserInfo', 'doctor/:version.my/getDoctorUserInfo', 'get|options');
    // 获取当前医生的认证状态
    Route::rule('/chechStatus', 'doctor/:version.my/chechStatus', 'get|options');
    // 获取医生的二维码
    Route::rule('/myQrCode', 'doctor/:version.my/myQrCode', 'get|options');
    // 医生修改密码
    Route::rule('/updatePassword', 'doctor/:version.my/updatePassword', 'put|options');
});

// 测评问卷
Route::group(':version/doctor/evaluation',function (){
    //查询测评问卷
    Route::rule('/consumer/:consumerId', 'doctor/:version.evaluation/question', 'get')->pattern(['consumerId' => '\d+']);
    //测评问卷测试
    Route::rule('/:bmi', 'doctor/:version.evaluation/getBmi', 'get')->pattern(['bmi' => '\d+']);
    //测评问卷
    Route::rule('/consumer', 'doctor/:version.evaluation/edit', 'put|post');
    //医生查看妈妈体重曲线
    Route::rule('/consumer/weightcurve/:consumerId', 'doctor/:version.evaluation/weightcurve', 'get')->pattern(['consumerId' => '\d+']);
})->middleware('log');

// 工作室
Route::group(':version/doctor/studio',function (){
    //转组
    Route::rule('/updateGroupLabel/:consumerId/:itemKey', 'doctor/:version.studio/updateGroupLabel','put');
    //确认就诊
    Route::rule('/confirmDiagnosis', 'doctor/:version.studio/confirmDiagnosis','post');
    // 工作室列表
    Route::rule('/motherlist', 'doctor/:version.studio/motherList', 'get');
    //count组人数
    Route::rule('/countGroupNum', 'doctor/:version.studio/countGroupNum', 'get');
    //查看消费者个人信息
    Route::rule('/selectConsumerInfo/:consumerId', 'doctor/:version.studio/selectConsumerInfo', 'get');
})->middleware('log');

//微信jssdk
Route::group(':version/doctor/wxbaseinterface',function (){
    //获取医护端jssdk
    Route::rule('/jsSdk', 'doctor/:version.wxbaseinterface/jsSdk', 'get|options');
});
