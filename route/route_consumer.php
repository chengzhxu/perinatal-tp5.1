<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    route_consumer.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-31 14:37
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

use think\facade\Route;

/**
 * 孕妇端（消费者）
 */

Route::group(['name' => ':version/consumer/register'], function () {
    //北京妇产公众号导流用户
    Route::rule('frompartner', 'consumer/:version.auth/partnerRegister', 'get');
    Route::rule('gettestdata', 'consumer/:version.auth/getTestData', 'get');

})->middleware(['log']);

//
Route::group(':version/consumer', function () {

    // auth
    Route::group([], function () {
        // 判断用户状态
        Route::rule('status', 'consumer/:version.auth/status', 'post|options');
        // 发送短信
        Route::rule('sendsms', 'consumer/:version.auth/sendsms', 'post|options');
        // 注册
        Route::rule('register', 'consumer/:version.auth/register', 'get|post|options');
        // 完善信息
        Route::rule('perfect', 'consumer/:version.auth/perfect', 'put|options');

        Route::rule('protocolCoincide', 'consumer/:version.auth/protocolCoincide', 'get|options');

        Route::rule('recodeProtocolCoincide', 'consumer/:version.auth/recodeProtocolCoincide', 'post|options');
        // 注销用户
        Route::rule('cancel-account', 'consumer/:version.auth/cancelAccount', 'post|options');
    });

    // evaluation
    Route::group([], function () {
        // 测评信息
        Route::rule('evaluation', 'consumer/:version.evaluation/index', 'post|options');
        // 测评结果
        Route::rule('evaluation-result', 'consumer/:version.evaluation/indexResult', 'get|options');

        // 查询测评拒绝原因
        Route::rule('queryRejectedReason', 'consumer/:version.evaluation/queryRejectedReason', 'get|options');

        // 获取测评信息
        Route::rule('getEvaluationInfo', 'consumer/:version.evaluation/getEvaluationInfo', 'get|options');
    });

    // index
    Route::group(['name' => 'index', 'method' => 'post|options'], function () {
        // 根据生日获得年龄
        Route::rule('age', 'consumer/:version.index/age');
        // 根据末次月经获取孕周
        Route::rule('gestational-week', 'consumer/:version.index/gestationalWeek');
        // 根据末次月经获取预产期
        Route::rule('expected-date', 'consumer/:version.index/expectedDate');

    });
    // health
    Route::group(['name' => 'health'], function () {
        // 健康中心首页
        Route::rule('/', 'consumer/:version.health/index', 'get|options');

        // 健康中心首页
        Route::rule('/store', 'consumer/:version.health/getHospitalStore', 'get|options');
        Route::rule('/goodsList', 'consumer/:version.health/getHospitalGoodsList', 'get|options');

        // 健康中心列表
        Route::rule('/getHealthCenterList', 'consumer/:version.health/getHealthCenterList', 'get|options');

        // 获取健康中心状态
        Route::rule('/getHealthCenterStatus', 'consumer/:version.health/getHealthCenterStatus', 'get|options');

        //最近一次随访
        Route::rule('/findNextVisit', 'consumer/:version.health/findNextVisit', 'get|options');
        //指定日期数据记录
        Route::rule('/getRecordByDate', 'consumer/:version.health/getRecordByDate', 'get|options');
        //获取用户工具列表
        Route::rule('/tools', 'consumer/:version.health/getToolList', 'get|options');
        //获取用户记录列表
        Route::rule('/records', 'consumer/:version.health/getConsumerRecords', 'get|options');
        //设置所有通知为已读
        Route::rule('/readAllMsg', 'consumer/:version.health/readAllMsg', 'post|options');
    });

    // weight
    Route::group(['name' => 'weight'], function () {
        // 体重首页
        Route::rule('/', 'consumer/:version.weight/index', 'get|options');
        // 每天体重
        Route::rule('day', 'consumer/:version.weight/day', 'post|options');
        // 体重曲线
        Route::rule('curve', 'consumer/:version.weight/curve', 'get|options');

        // 获取体重记录列表
        Route::rule('getWeightReportList', 'consumer/:version.weight/getWeightReportList', 'get|options');

        // 查询体重报告详情
        Route::rule('getWeightReportInfo', 'consumer/:version.weight/getWeightReportInfo', 'get|options');

        //体重优化 2.0
        //检查当前孕育阶段是否有数据记录
        Route::rule('checkGestateRecord', 'consumer/:version.weight/checkGestateRecord', 'post|options');
        //更新用户身高/体重信息
        Route::rule('updateWeight', 'consumer/:version.weight/updateWeight', 'post|options');
        //获取指定日期增重情况
        Route::rule('getRecordByDate', 'consumer/:version.weight/getRecordByDate', 'get|options');
        //获取增重折线图数据
        Route::rule('getChartData', 'consumer/:version.weight/getChartData', 'get|options');
        //获取增重记录
        Route::rule('getRecords', 'consumer/:version.weight/getRecords', 'get|options');
        //删除体重记录
        Route::rule('del', 'consumer/:version.weight/delRecord', 'post|options');

        //减重相关接口
        // 获取体重记录列表
        Route::rule('getLoseWeightReportList', 'consumer/:version.weight/getLoseWeightReportList', 'get|options');
        Route::rule('getLoseWeightReportDetail', 'consumer/:version.weight/getLoseWeightReportDetail', 'get|options');
    });

    // device
    Route::group(['name' => 'device'], function () {
        // 我的绑定的设备
        Route::rule('boundList', 'consumer/:version.device/boundList', 'get|options');
        // 绑定设备
        Route::rule('bind', 'consumer/:version.device/bind', 'post|options');
        // 删除设备
        Route::rule('delete', 'consumer/:version.device/delete', 'post|options');
    });

    // my
    Route::group(['name' => 'my'], function () {
        // 我的首页
        Route::rule('/', 'consumer/:version.my/index', 'get|options');
        // 我的-个人资料
        Route::rule('info', 'consumer/:version.my/info', 'get|post|options');
        // 健康报告列表
        Route::rule('selectInterventionList', 'consumer/:version.my/selectInterventionList', 'get|options');

        Route::rule('myReportState', 'consumer/:version.my/myReportState', 'get|options');

        Route::rule('reportIsReady', 'consumer/:version.my/reportIsReady', 'get');
        Route::rule('saveBaseInfo', 'consumer/:version.my/saveBaseInfo', 'post');
        Route::rule('baseInfo', 'consumer/:version.my/getBaseInfo', 'get');

        //推送开关控制
        Route::rule('pushControl', 'consumer/:version.my/getPushControl', 'get|options');
        Route::rule('setPushControl', 'consumer/:version.my/setPushControl', 'post|options');

        //更新为孕期状态
        Route::rule('pregnancy', 'consumer/:version.my/pregnancy', 'post|options');
    });

    // util
    Route::group(['name' => 'util'], function () {
        // 商城日志
        Route::rule('store/log', 'consumer/:version.util/storeLog', 'post|options');
        // 商品点击日志
        Route::rule('goods/click', 'consumer/:version.util/goodsClick', 'post|options');
    });

    //微信jssdk
    Route::group(['name' => 'jsjdk'], function () {
        //微信jssdk
        Route::rule('/', 'consumer/:version.jsjdk/index', 'get|options');
    });

    //干预指导页面
    Route::group(['name' => 'intervention'], function () {
        //interventionController
        Route::rule('queryConsumerInterventionInfo', 'consumer/:version.intervention/queryConsumerInterventionInfo', 'get|options');
    });

})->middleware(['log', 'cors', 'token', 'sign']);

// 生化指标
Route::group(':version/consumer/biochemical', function () {
    // 修改生化报告
    Route::rule('updateIndicatorInfo', 'consumer/:version.biochemical/updateBiochemicalIndicatorInfo', 'put|options');
    // 新增生化报告
    Route::rule('insertIndicatorInfo', 'consumer/:version.biochemical/insertBiochemicalIndicatorInfo', 'post|options');
    // 查询生化报告列表
    Route::rule('selectBiochemicalList', 'consumer/:version.biochemical/selectBiochemicalList', 'get|options');
    // 查询生化报告详情
    Route::rule('selectBiochemicalInfo', 'consumer/:version.biochemical/selectBiochemicalIndicatorInfo', 'get|options');
    // 删除生化报告详情
    Route::rule('deleteBiochemicalInfo', 'consumer/:version.biochemical/deleteBiochemicalIndicatorInfo', 'put|options');
    // 查询报告类型列表
    Route::rule('selectReportList', 'consumer/:version.biochemical/selectReportList', 'get|options');
})->middleware(['log', 'cors', 'token']);

// 血糖记录
Route::group(':version/consumer/bloodsugar', function () {

    // 获取血糖记录信息
    Route::rule('queryRecodeInfo', 'consumer/:version.bloodSugar/queryRecodeInfo', 'get|options');
    // 获取最后一次血糖记录，可能是cgm或新的指尖血
    Route::rule('queryLastRecode', 'consumer/:version.bloodSugar/queryLastRecode', 'get|options');

    // 操作血糖记录信息
    Route::rule('operationBloodSugarInfo', 'consumer/:version.bloodSugar/operationBloodSugarInfo', 'post|options');

    // 查询血糖记录表格数据
    Route::rule('queryBloodSugarTable', 'consumer/:version.bloodSugar/queryBloodSugarTable', 'get|options');

    // 查询血糖记录曲线图
    Route::rule('queryBloodSugarCurve', 'consumer/:version.bloodSugar/queryBloodSugarCurve', 'get|options');

    // 删除记录
    Route::rule('deleteRecord', 'consumer/:version.bloodSugar/deleteRecord', 'put|options');

    // 获取标准食物列表
    Route::rule('getFoodList', 'consumer/:version.bloodSugar/getFoodList', 'get|options');

    // 添加自定义营养补充剂
    Route::rule('insertCustomNutrition', 'consumer/:version.bloodSugar/insertCustomNutrition', 'post|options');

    // 获得用户热卡记录值
    Route::rule('getUserKcalSummary', 'consumer/:version.bloodSugar/getUserKcalSummary', 'get|options');

    // 查询月每天热量摄入状态
    Route::rule('getMonthStatus', 'consumer/:version.bloodSugar/getMonthStatusConsumer', 'get|options');

    // 查询食物记录信息
    Route::rule('queryFoodRecord', 'consumer/:version.bloodSugar/queryFoodRecord', 'get|options');

    // 查询食物记录信息
    Route::rule('getFoodInfo', 'consumer/:version.bloodSugar/getFoodInfo', 'get|options');

    // 查询记录食物详情
    Route::rule('getRecordFoodInfo', 'consumer/:version.bloodSugar/getRecordFoodInfo', 'get|options');

    // 查询自定义营养剂信息
    Route::rule('getCustomNutrition', 'consumer/:version.bloodSugar/getCustomNutrition', 'get|options');

    // 删除自定义营养剂信息
    Route::rule('deleteCustomNutrition', 'consumer/:version.bloodSugar/deleteCustomNutrition', 'put|options');

    Route::rule('getEstimateWeight', 'consumer/:version.bloodSugar/getEstimateWeight', 'get|options');

    Route::rule('noMealsRecord', 'consumer/:version.bloodSugar/noMealsRecord', 'post|options');

    //获取所有运动方式
    Route::rule('getSportsWay', 'consumer/:version.bloodSugar/getSportsWay', 'get|options');
})->middleware(['log', 'cors', 'token']);

//创建按钮
Route::rule(':version/consumer/menu/createWxMenu', 'consumer/:version.menu/createWxMenu', 'get');

//微信事件接入
Route::group(':version/consumer/wechat', function () {
    //获取授权userInfo
    Route::rule('/getWeixinUserInfo', 'consumer/:version.wechat/getWeixinUserInfo', 'post');
    //微信事件接入
    Route::rule('/index', 'consumer/:version.weixin/index');

    Route::rule('/auth', 'consumer/:version.wechat/wechatAuth', 'get');
    Route::rule('/callback', 'consumer/:version.wechat/wechatAuthCallback', 'get');

    Route::rule('/token', 'consumer/:version.wechat/consumerToken', 'post');

})->middleware('log');

Route::group(':version/consumer/wechat', function () {
    //获取小程序授权userInfo
    Route::rule('/getWxMpUserInfo/:code', 'consumer/:version.wechat/getWxMpUserInfo', 'get');
    Route::rule('/getWxMpUserInfo', 'consumer/:version.wechat/getWechatMpUserInfo', 'post');
})->middleware(['log']);

// permissions
Route::group(':version/consumer/permissions', function () {

    // getUserPermissionsList
    Route::rule('/getUserPermissionsList', 'consumer/:version.permissions/getUserPermissionsList');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/medicine'], function () {
    // 操作用药方案
    Route::rule('operationMedicinePlan', 'consumer/:version.medicine/operationMedicinePlan', 'post|options');

    Route::rule('queryMedicineRecord', 'consumer/:version.medicine/queryMedicineRecord', 'get|options');

    Route::rule('getMedicinePlanList', 'consumer/:version.medicine/getMedicinePlanList', 'get|options');

    Route::rule('insertCustomMedicine', 'consumer/:version.medicine/insertCustomMedicine', 'post|options');

    Route::rule('getMedicineList', 'consumer/:version.medicine/getMedicineList', 'get|options');

    Route::rule('operationMedicine', 'consumer/:version.medicine/operationCustomMedicine', 'put|options');

    Route::rule('getMedicineRecord', 'consumer/:version.medicine/getMedicineRecord', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/questionnaire'], function () {

    Route::rule('ffqQuestionnaire', 'consumer/:version.questionnaire/ffqQuestionnaire', 'post|options');

    Route::rule('getScreeningReportList', 'consumer/:version.questionnaire/getScreeningReportList', 'get|options');

    Route::rule('getScreeningRecordList', 'consumer/:version.questionnaire/getScreeningRecordList', 'get|options');

    Route::rule('getScreeningRecordInfo', 'consumer/:version.questionnaire/getScreeningRecordInfo', 'get|options');

    Route::rule('getFfqReportInfo', 'consumer/:version.questionnaire/getFfqReportInfo', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/accurate'], function () {

    Route::rule('getAccurateReportList', 'consumer/:version.accurateMethod/getAccurateReportList', 'get|options');

    Route::rule('getAccurateReportInfo', 'consumer/:version.accurateMethod/getAccurateReportInfo', 'get|options');

    // 精准日历
    Route::rule('accurateCalendar', 'consumer/:version.accurateMethod/accurateCalendar', 'get|options');

    Route::rule('getAccurateInfo', 'consumer/:version.accurateMethod/getAccurateInfo', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/standard'], function () {

    Route::rule('standard', 'consumer/:version.standardRecord/standard', 'post|options');

    Route::rule('getStandardStatus', 'consumer/:version.standardRecord/getStandardStatus', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/riskScreening'], function () {
    //获取高危筛查问题信息
    Route::rule('question/list', 'consumer/:version.riskScreening/getRiskQuestionList', 'get|options');

    // 保存高危因素筛查信息
    Route::rule('saveRiskScreening', 'consumer/:version.riskScreening/saveRiskScreening', 'post|options');

    // 查询高危因素筛查信息
    Route::rule('getRiskScreeningInfo', 'consumer/:version.riskScreening/getRiskScreeningInfo', 'get|options');

    // 获取高危因素筛查结果
    Route::rule('getRiskScreeningResult', 'consumer/:version.riskScreening/getRiskScreeningResult', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/visit'], function () {

    // 患者添加随访记录
    Route::rule('addVisitByConsumer', 'consumer/:version.visit/addVisitByConsumer', 'post|options');

    // 患者修改随访记录
    Route::rule('editVisitByConsumer', 'consumer/:version.visit/editVisitByConsumer', 'put|options');

    // 随访预约列表未来
    Route::rule('getVisitFuture', 'consumer/:version.visit/getVisitFuture', 'get|options');

    // 随访预约列表历史
    Route::rule('getVisitHistory', 'consumer/:version.visit/getVisitHistory', 'get|options');

    // 删除随访
    Route::rule('delVisit', 'consumer/:version.visit/delVisit', 'put|options');

    // 获取扫码的医院列表
    Route::rule('getScanHospitalList', 'consumer/:version.visit/getScanHospitalList', 'get|options');

    // 查询某天预约的人数
    Route::rule('getVisitNum', 'consumer/:version.visit/getVisitNum', 'get|options');

    // 查询用户历史随访数量
    Route::rule('total', 'consumer/:version.visit/queryHistoryVisitNum', 'get|options');

    // 查询所在门诊日期限制数据
    Route::rule('getVisitLimitInfo', 'consumer/:version.visit/getVisitLimitInfo', 'get|options');

    // 查询节假日列表
    Route::rule('getHolidayList', 'consumer/:version.visit/getHolidayList', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/message'], function () {

    // 获取消息中心列表
    Route::rule('messageList', 'consumer/:version.message/messageList', 'get|options');

    // 消息审阅
    Route::rule('messageReview', 'consumer/:version.message/messageReview', 'put|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/pregnancy'], function () {

    // 获取孕期选择
    Route::rule('getPregnancyChooseList', 'consumer/:version.pregnancy/getPregnancyChooseList', 'get|options');

    // 保存孕前测评信息
    Route::rule('savePregnancyScreening', 'consumer/:version.pregnancy/savePregnancyScreening', 'post|options');

    Route::rule('getPregnancyScreeningInfo', 'consumer/:version.pregnancy/getPregnancyScreeningInfo', 'get|options');

    Route::rule('updatePregnancy', 'consumer/:version.pregnancy/updatePregnancy', 'post|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/sign'], function () {

    Route::rule('cancelSign', 'consumer/:version.sign/cancelSign', 'put|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/delivery'], function () {

    // 保存/修改分娩结局信息
    Route::rule('operationDelivery', 'consumer/:version.delivery/operationDelivery', 'post|options');

    // 分娩结局信息列表
    Route::rule('deliveryList', 'consumer/:version.delivery/deliveryList', 'get|options');

    // 删除分娩结局
    Route::rule('deleteDeliver', 'consumer/:version.delivery/deleteDeliver', 'put|options');

    //获取用户记录列表
    Route::rule('/recordsDate', 'consumer/:version.delivery/recordsDate', 'get|options');
    // 指定胎次筛查报告
    Route::rule('reports', 'consumer/:version.delivery/reports', 'get|options');
    // 指定胎次工具记录
    Route::rule('records', 'consumer/:version.delivery/records', 'get|options');
    // 指定胎次工具记录
    Route::rule('info', 'consumer/:version.delivery/info', 'get|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/bloodReport'], function () {

    Route::rule('bloodReportDetail', 'consumer/:version.bloodReport/bloodReportDetail', 'get|options');

    Route::rule('bloodReportList', 'consumer/:version.bloodReport/bloodReportList', 'get|options');
})->middleware(['log', 'cors', 'token']);

//付费相关
Route::group(['name' => ':version/consumer/pay'], function () {
    //获取套餐
    Route::rule('combo', 'consumer/:version.pay/getCombo', 'get|options');
    //用户发起支付
    Route::rule('setup', 'consumer/:version.pay/setupPay', 'post|options');
})->middleware(['log', 'cors', 'token']);

Route::group(['name' => ':version/consumer/pay'], function () {
    //支付回调 - 中台
    Route::rule('callback', 'consumer/:version.pay/payCallback', 'post|options');
    //更新订单状态（超时未支付） - 定时执行
    Route::rule('order/timeout', 'consumer/:version.pay/setOrderTimeout', 'get|options');
    //更新用户 VIP 状态（超出服务周期） - 定时执行
    Route::rule('reset/vip', 'consumer/:version.pay/resetConsumerVip', 'get|options');
})->middleware(['log']);

//血压记录工具
Route::group(['name' => ':version/consumer/blood/pressure'], function () {
    Route::rule('recent', 'consumer/:version.bloodPressure/getLastItem', 'get|options');     //获取用户最近一次血压信息
    Route::rule('counts', 'consumer/:version.bloodPressure/getCountByDate', 'get|options');     //次数统计
    Route::rule('charts', 'consumer/:version.bloodPressure/getChartsData', 'get|options');     //折线图
    Route::rule('records', 'consumer/:version.bloodPressure/getRecords', 'get|options');     //日志
    Route::rule('add', 'consumer/:version.bloodPressure/addItem', 'post|options');     //新增记录
    Route::rule('edit', 'consumer/:version.bloodPressure/editItem', 'post|options');     //更新记录
    Route::rule('item', 'consumer/:version.bloodPressure/findItemById', 'get|options');     //指定血压记录
    Route::rule('del', 'consumer/:version.bloodPressure/delItem', 'post|options');     //删除血压记录
})->middleware(['log', 'cors', 'token']);


//孕育日历（千日）
Route::group(['name' => ':version/consumer/weekly'], function () {
    // 指定日期详情
    Route::rule('day', 'consumer/:version.weekly/index', 'get|options');
    // 完成指定日期任务
    Route::rule('complete', 'consumer/:version.weekly/completeTask', 'post|options');
    // 任务完成情况
    Route::rule('completion', 'consumer/:version.weekly/completionTaskInfo', 'get|options');
})->middleware(['log', 'cors', 'token']);

//孕育科教
Route::group(['name' => ':version/consumer/pregnant/teach'], function () {
    //用户指定日期科教数据
    Route::rule('date', 'consumer/:version.pregnantTeach/getVideoByDate', 'get|options');
    //用户课程视频每日完成情况
    Route::rule('status', 'consumer/:version.pregnantTeach/getVideoDayStatus', 'get|options');
    //获取课程基础分类
    Route::rule('category/base', 'consumer/:version.pregnantTeach/getBaseCategory', 'get|options');
    //获取分类下的课程
    Route::rule('category/schema', 'consumer/:version.pregnantTeach/getSchemaByCategory', 'get|options');
    //获取课程下的视频信息
    Route::rule('schema/video', 'consumer/:version.pregnantTeach/getVideoBySchema', 'get|options');
    //替换课程信息
    Route::rule('schema/replace', 'consumer/:version.pregnantTeach/replaceSchema', 'post|options');
    //完成的课程信息
    Route::rule('watched/schemas', 'consumer/:version.pregnantTeach/getWatchedSchema', 'get|options');
    //完成的课程视频信息
    Route::rule('watched/schema/video', 'consumer/:version.pregnantTeach/getWatchedSchemaVideo', 'get|options');
    //记录观看课程视频进度
    Route::rule('video/watch', 'consumer/:version.pregnantTeach/watchVideo', 'post|options');
})->middleware(['log', 'cors', 'token']);

//cgm
Route::group(['name' => ':version/consumer/cgm'], function () {
    Route::rule('dataByDate', 'consumer/:version.cgm/dataByDate', 'get|options');
    Route::rule('brands', 'consumer/:version.cgm/brandList', 'get|options');
    Route::rule('addFingertipBlood', 'consumer/:version.cgm/addFingertipBlood', 'post|options');
    Route::rule('deleteFingertipBlood', 'consumer/:version.cgm/deleteFingertipBlood', 'post|options');
    Route::rule('deleteGrant', 'consumer/:version.cgm/deleteGrant', 'post|options');
})->middleware(['log', 'cors', 'token']);