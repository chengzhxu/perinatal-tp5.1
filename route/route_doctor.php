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

Route::group(
    ':version/doctor',
    function () {
        Route::rule('/getWeixinCode', 'doctor/:version.wechat/getWeixinCode'); //获取code
        Route::rule('/getWeixinUserInfo', 'doctor/:version.wechat/getWeixinUserInfo', 'post|options'); //获取微信userInfo
        Route::rule('/index', 'doctor/:version.weixin/index'); //微信事件接入

        //注册
        Route::rule('/register', 'doctor/:version.register/register', 'post|options');
        //校验验证码
        Route::rule('/check/verification/code', 'doctor/:version.register/checkVerificationCode', 'post|options');
        //认证
        Route::rule('/approve', 'doctor/:version.Approves/approve', 'post|options');
        //查询医院列表
        Route::rule('/selectHospital', 'doctor/:version.select/selectHospital', 'get|options');
        //查询职务列表
        Route::rule('/selectDictItem/:subType', 'doctor/:version.select/selectDictItem', 'get|options');
        //查询医院科室
        Route::rule('/selectDepartment', 'doctor/:version.select/selectDepartment', 'get|options');

        Route::rule('/select/getProvinceCity', 'doctor/:version.select/getProvinceCity', 'get|options');
        //发送验证码
        Route::rule('/sendsms', 'doctor/:version.sendsms/sendSms', 'post|options');
        //创建微信自定义菜单
        Route::rule('/menu/createWxMenu', 'doctor/:version.menu/createWxMenu', 'post|options');
        //微信发送模板消息定时任务
        Route::rule('/sendWxTemplateMsg', 'doctor/:version.send/sendWxTemplateMsg', 'get|options');
        //刷新医院科教菜单（redis）
        Route::rule('/hospital/category/refresh', 'doctor/:version.menu/refreshTeachCategory', 'get|options');
    }
)->middleware('log');

//个人中心
Route::group(
    ':version/doctor/my',
    function () {
        // 获取医生个人资料
        Route::rule('/getDoctorUserInfo', 'doctor/:version.my/getDoctorUserInfo', 'get|options');
        // 获取当前医生的认证状态
        Route::rule('/checkStatus', 'doctor/:version.my/checkStatus', 'get|options');
        // 获取医生的二维码
        Route::rule('/myQrCode', 'doctor/:version.my/myQrCode', 'get|options');
        // 医生修改密码
        Route::rule('/updatePassword', 'doctor/:version.my/updatePassword', 'put|options');
    }
)->middleware('log');

// 生化指标
Route::group(['name' => ':version/doctor/biochemical'], function () {
    // 查询生化报告列表
    Route::rule('selectBiochemicalList', 'doctor/:version.biochemical/selectBiochemicalList', 'get|options');
    // 查询生化报告详情
    Route::rule('selectBiochemicalInfo', 'doctor/:version.biochemical/selectBiochemicalIndicatorInfo', 'get|options');

    // 查询报告类型列表
    Route::rule('selectReportList', 'doctor/:version.biochemical/selectReportList', 'get|options');

    // 查询
    Route::rule('getBiochemicalList', 'doctor/:version.biochemical/getBiochemicalList', 'get|options');

    // 修改生化报告
    Route::rule('updateIndicatorInfo', 'doctor/:version.biochemical/updateBiochemicalInfo', 'put|options');

    // 新增生化报告
    Route::rule('insertIndicatorInfo', 'doctor/:version.biochemical/insertBiochemicalInfo', 'post|options');

    // 删除生化报告详情
    Route::rule('deleteBiochemicalInfo', 'doctor/:version.biochemical/deleteBiochemicalInfo', 'put|options');

})->middleware('log');

// 登陆
Route::group(['name' => ':version/doctor/login'], function () {
    // 登陆
    Route::rule('/', 'doctor/:version.login/login', 'post|options');

    // 忘记密码 通过短信修改密码
    Route::rule('/forgetPassword', 'doctor/:version.login/forgetPassword', 'post|options');

    // 发送短信(无须验证登录身份)
    Route::rule('/sendLogSms', 'doctor/:version.login/sendLogSms', 'post|options');

    // 发送短信(无须验证登录身份)
    Route::rule('/operationValidate', 'doctor/:version.login/operationValidate', 'post|options');
})->middleware(['log', 'cors']);

//账号
Route::group(['name' => ':version/doctor/account'], function () {
    // 登陆
    Route::rule('/createAccount', 'doctor/:version.account/createAccount', 'post|options');

    // 查询字典
    Route::rule('/selectAdminDictItem/:subType', 'doctor/:version.account/selectAdminDictItem', 'get|options');
})->middleware(['log', 'cors', 'admin']);

// 测评问卷
Route::group(
    ':version/doctor/evaluation',
    function () {
        // 查询测评问卷
        Route::rule('/consumer', 'doctor/:version.evaluation/index', 'get|options');
        // 修改测评问卷
        Route::rule('/consumer', 'doctor/:version.evaluation/form', 'post|options');
        // 医生查看妈妈体重曲线
        Route::rule('/weightCurve', 'doctor/:version.evaluation/weightCurve', 'get|options');

        // 体重预警处理
        Route::rule('/weightWarningConfirm', 'doctor/:version.evaluation/weightWarningConfirm', 'put|options');

        // 审核问卷
        Route::rule('/audit', 'doctor/:version.evaluation/audit', 'put|options');

        // 保存推送模板
        Route::rule('/savePushTemplate', 'doctor/:version.evaluation/savePushTemplate', 'post|options');

        // 操作推送模板
        Route::rule('/operationPushTemplate', 'doctor/:version.evaluation/operationPushTemplate', 'put|options');

        // 获取推送模板列表
        Route::rule('/getPushTemplate', 'doctor/:version.evaluation/getPushTemplate', 'get|options');
        Route::rule('/status', 'doctor/:version.evaluation/setPushTemplateStatus', 'post|options');
        Route::rule('/info', 'doctor/:version.evaluation/findPushTemplate', 'get|options');

        // 获取审核时间
        Route::rule('/getAuditNum', 'doctor/:version.evaluation/getAuditNum', 'get|options');
    }
)->middleware(['log']);

// 工作室
Route::group(
    ':version/doctor/studio',
    function () {
        //转组
        Route::rule('/updateGroupLabel', 'doctor/:version.studio/updateGroupLabel', 'put|options');
        //确认就诊
        Route::rule('/confirmDiagnosis', 'doctor/:version.studio/confirmDiagnosis', 'post|options');
        // 工作室列表
        Route::rule('/motherlist', 'doctor/:version.studio/motherList', 'get|options');
        // 工作室列表 pc
        Route::rule('/motherListAdmin', 'doctor/:version.studio/motherListAdmin', 'get|options');
        // PC
        Route::rule('/patientListAdmin', 'doctor/:version.studio/patientListAdmin', 'get|options');
        //医院用户（筛查/工具）权限控制项
        Route::rule('/consumerDictControl', 'doctor/:version.studio/getConsumerDictControl', 'get|options');
        //更新医院用户（筛查/工具）权限控制项
        Route::rule('/makeConsumerDictControl', 'doctor/:version.studio/makeConsumerDictControl', 'post|options');
        //count组人数
        Route::rule('/countGroupNum', 'doctor/:version.studio/countGroupNum', 'get|options');
        //查看消费者个人信息
        Route::rule('/selectConsumerInfo', 'doctor/:version.studio/selectConsumerInfo', 'get|options');
        //查看初诊列表
        Route::rule('/selectBothManagement', 'doctor/:version.studio/selectBothManagement', 'get|options');
        //查看初诊列表
        Route::rule('/selectGroupManagement', 'doctor/:version.studio/selectGroupManagement', 'get|options');
        // 驳回初诊管理的测评问卷
        Route::rule('/rejectedEvaluation', 'doctor/:version.studio/rejectedEvaluation', 'put|options');

        // 取消驳回
        Route::rule('/cancelRejectEvaluation', 'doctor/:version.studio/cancelRejectEvaluation', 'put|options');

        // 随访签到
        Route::rule('/confirmSign', 'doctor/:version.studio/confirmSign', 'put|options');

        // 随访签到
        Route::rule('/updateMenstrual', 'doctor/:version.studio/updateConsumerMenstrual', 'put|options');

        // 修改用户基本信息
        Route::rule('/updateConsumerBaseInfo', 'doctor/:version.studio/updateConsumerBaseInfo', 'put|options');

        // 加载健康中心功能列表
        Route::rule('/getCenterList', 'doctor/:version.studio/getCenterList', 'get|options');

        // 保存健康中心权限
        Route::rule('/saveCenterPermission', 'doctor/:version.studio/saveCenterPermission', 'post|options');

        // 获取消息记录
        Route::rule('/getMessageLog', 'doctor/:version.studio/getMessageLog', 'get|options');

        // 初诊红点标记
        Route::rule('/redSignBoth', 'doctor/:version.studio/redSignBoth', 'get|options');

        // 保存报告权限设置
        Route::rule('/saveReportSetting', 'doctor/:version.studio/saveReportSetting', 'post|options');

        // 报告权限设置开关
        Route::rule('/onOffReport', 'doctor/:version.studio/onOffReport', 'post|options');

        // 获取报告权限开关状态
        Route::rule('/getReportPermissionStatus', 'doctor/:version.studio/getReportPermissionStatus', 'get|options');

        Route::rule('/getReportSetting', 'doctor/:version.studio/getReportSetting', 'get|options');

        //添加复诊打卡信息
        Route::rule('/saveVisit', 'doctor/:version.studio/saveVisit', 'post|options');

        //复诊记录信息
        Route::rule('/visitRecords', 'doctor/:version.studio/visitRecords', 'get|options');

        //撤销复诊打卡
        Route::rule('/revocationVisit', 'doctor/:version.studio/revocationVisit', 'post|options');

        //用户 - 标签类别列表
        Route::rule('/tagCategories', 'doctor/:version.tags/getTagCategoryList', 'get|options');
        //用户 - 标签列表
        Route::rule('/tags', 'doctor/:version.tags/getTagList', 'get|options');

        //添加/取消用户标签
        Route::rule('/makeTag', 'doctor/:version.tags/makeConsumerTag', 'post|options');

        //批量操作用户标签
        Route::rule('/makeMoreTag', 'doctor/:version.tags/makeConsumerTags', 'post|options');

        //获取用户标签
        Route::rule('/consumerTags', 'doctor/:version.tags/findTagsByConsumer', 'get|options');

        //更新为孕期状态
        Route::rule('pregnancy', 'doctor/:version.studio/pregnancy', 'post|options');
    }
)->middleware('log');

/** 干预指导 */
Route::group(
    ':version/doctor/intervention',
    function () {
        // 点击进入干预指导页面加载相应数据
        Route::rule(
            '/queryInterventionInfo',
            'doctor/:version.intervention/queryInterventionInfo',
            'get|options'
        );
        // 点击生成干预指导
        Route::rule('/insertInterventionInfo', 'doctor/:version.intervention/insertInterventionInfo', 'post|options');
        // 食物交换表
        Route::rule('/selectFoodExchange', 'doctor/:version.intervention/selectFoodExchange', 'get|options');
        // 食物交换表
        Route::rule('/insertFoodExchange', 'doctor/:version.intervention/insertFoodExchange', 'post|options');
        // 根据热卡模板值查询相应模板
        Route::rule('/selectHotCardTemplate/:hotCardValue', 'doctor/:version.intervention/selectHotCardTemplate', 'get|options');

        //查询干预指导列表
        Route::rule('/selectInterventionList', 'doctor/:version.intervention/selectInterventionList', 'get|options');

        // 计算饼图
        Route::rule('/countWeightRatio', 'doctor/:version.intervention/countWeightRatio', 'post|options');

        // 查询一日食谱举例列表
        Route::rule('/getExchangeFoodList', 'doctor/:version.intervention/getExchangeFoodList', 'get|options');

        // 获取食物交换表记录
        Route::rule('/getFoodExchange', 'doctor/:version.intervention/getFoodExchange', 'get|options');
    }
)->middleware('log');

//微信jssdk
Route::group(
    ':version/doctor/wxbaseinterface',
    function () {
        //获取医护端jssdk
        Route::rule('/jsSdk', 'doctor/:version.wxbaseinterface/jsSdk', 'get|options');
    }
)->middleware('log');

//随访预约
Route::group(
    ':version/doctor',
    function () {
        //群发随访记录
        Route::rule('/visit/group/list', 'doctor/:version.visit/fetchGroupList', 'get|options');
        Route::rule('/visit/group/options', 'doctor/:version.visit/fetchGroupOption', 'get|options');
        Route::rule('/visit/group/fetch', 'doctor/:version.visit/fetchGroupConsumer', 'post|options');
        Route::rule('/visit/group/add', 'doctor/:version.visit/addGroupConsumer', 'post|options');
        Route::rule('/visit/group/send', 'doctor/:version.visit/sendGroup', 'post|options');
        Route::rule('/visit/group/again', 'doctor/:version.visit/sendAgain', 'get|options');
        Route::rule('/visit/group/clear', 'doctor/:version.visit/clearGroupOption', 'post|options');

        // 保存随访人数限制
        Route::rule('/visit/saveVisitListInfo', 'doctor/:version.visit/saveVisitListInfo', 'post|options');
        //随访日历
        Route::rule('/visit/calendar', 'doctor/:version.visit/getVisitCalendar', 'get|options');
        // 随访历史
        Route::rule('/visit/history', 'doctor/:version.visit/getVisitHistory', 'get|options');
        // 随访预约
        Route::rule('/visit/future', 'doctor/:version.visit/getVisitFuture', 'get|options');
        // 随访预约
        Route::rule('/visit/getConsumerVisitList', 'doctor/:version.visit/getConsumerVisitList', 'get|options');

        // 开启/关闭随访人数限制开关
        Route::rule('/visit/openVisitLimit', 'doctor/:version.visit/openVisitLimit', 'post|options');

        // 添加随访
        Route::rule('/visit', 'doctor/:version.visit/addVisit', 'post|options');
        //删除随访
        Route::rule('/visit/:id', 'doctor/:version.visit/delete', 'delete|options')->pattern(['consumerId' => '\d+']);
        //修改随访
        Route::rule('/visit', 'doctor/:version.visit/editVisit', 'put|options');
        //获取指定日期随访记录
        Route::rule('/visit/date/lists', 'doctor/:version.visit/getVisitsByDate', 'get|options');

        // 查询用户历史随访数量
        Route::rule('/visit/total', 'doctor/:version.visit/queryUserHistoryVisitNum', 'get|options');

        // 查询用户全部随访数量
        Route::rule('/visit/allVisitNum', 'doctor/:version.visit/queryUserAllVisitNum', 'get|options');

        //随访管理 按天统计信息
        Route::rule('/outpatient/visit/calendar', 'doctor/:version.visit/calendarByOutpatientId', 'get|options');
        //随访管理 按天查询随访信息
        Route::rule('/outpatient/visit/byDate', 'doctor/:version.visit/getConsumerVisitByDate', 'get|options');
        //随访管理 按月查询总数
        Route::rule('/outpatient/visit/count', 'doctor/:version.visit/countByMonth', 'get|options');

        // 获取随访限制信息
        Route::rule('/visit/getVisitLimitInfo', 'doctor/:version.visit/getVisitLimitInfo', 'get|options');
        // 获取打开的随访限制信息
        Route::rule('/visit/getOpenVisitLimitInfo', 'doctor/:version.visit/getOpenVisitLimitInfo', 'get|options');


        // 查询某天预约的人数
        Route::rule('/visit/getVisitNum', 'doctor/:version.visit/getVisitNumByDoctor', 'get|options');
    }
)->middleware('log');

// 血糖记录
Route::group(['name' => ':version/doctor/bloodsugar'], function () {
    // 获取血糖记录信息
    Route::rule('queryRecodeInfo', 'doctor/:version.bloodSugar/queryRecodeInfoForDoctor', 'get|options');

    // 查询血糖记录表格数据
    Route::rule('queryBloodSugarTable', 'doctor/:version.bloodSugar/queryBloodSugarTableForDoctor', 'get|options');

    // 查询血糖记录曲线数据信息
    Route::rule('queryBloodSugarCurve', 'doctor/:version.bloodSugar/queryBloodSugarCurveForDoctor', 'get|options');

    // 获得用户饮食信息
    Route::rule('getUserEatInfo', 'doctor/:version.bloodSugar/getUserEatInfo', 'get|options');

    // 获取查询其他营养素是否时合法日期数据
    Route::rule('getLegalDate', 'doctor/:version.bloodSugar/getLegalDate', 'get|options');

    // 查询月每天热量摄入状态
    Route::rule('getMonthStatus', 'doctor/:version.bloodSugar/getMonthStatus', 'get|options');

    // 获取用户热量趋势图数据
    Route::rule('getUserRecodeKcalCurve', 'doctor/:version.bloodSugar/getUserRecodeKcalCurve', 'get|options');

    // 获取用户热量趋势图数据
    Route::rule('getOtherNutrientsInfo', 'doctor/:version.bloodSugar/getOtherNutrientsInfo', 'get|options');

    // 获取用户热量趋势图数据
    Route::rule('getUserOverviewData', 'doctor/:version.bloodSugar/getUserOverviewData', 'get|options');

    // 查询范围时间食物记录信息列表
    Route::rule('queryFoodRecordList', 'doctor/:version.bloodSugar/queryFoodRecordList', 'get|options');

    // 查询食物记录信息
    Route::rule('queryFoodRecord', 'doctor/:version.bloodSugar/queryFoodRecordForDoctor', 'get|options');

    // 查询自定义营养剂信息
    Route::rule('getCustomNutrition', 'doctor/:version.bloodSugar/getCustomNutrition', 'get|options');

    // 清除标记
    Route::rule('disposeBloodMark', 'doctor/:version.bloodSugar/disposeBloodMark', 'put|options');
})->middleware('log');

// 生化指标
Route::group(['name' => ':version/doctor/data'], function () {
    // 查询生化报告列表
    Route::rule('export', 'doctor/:version.data/export', 'get|post|options')->allowCrossDomain();

    // 查询生化报告列表
    Route::rule('selectExportList', 'doctor/:version.data/selectExportList', 'get|options');

    // 数据管理
    Route::rule('dataShow', 'doctor/:version.data/dataShow', 'get|post|options');

    // 数据导出
    Route::rule('varietyExport', 'doctor/:version.data/varietyExport', 'get|post|options');
})->middleware('log');

// 医院驾驶舱 - 数据面板
Route::group(['name' => ':version/doctor/cage'], function () {
    //医院驾驶舱（数据统计）
    Route::rule('index', 'doctor/:version.cage/index', 'get|options');
    //用户注册趋势
    Route::rule('dist/register', 'doctor/:version.cage/registerTrend', 'get|options');
    //用户报告分布
    Route::rule('dist/report', 'doctor/:version.cage/reportData', 'get|options');
})->middleware('log');

// job
Route::group(['name' => ':version/doctor/job'], function () {
    // 查询生化报告列表
    Route::rule('weightWarningTemplate', 'doctor/:version.job/weightWarningTemplate', 'get|options');

    // 发生未完成ogtt的消息
    Route::rule('sendSendOgtt', 'doctor/:version.job/sendSendOgtt', 'get|options');

    // 脚本执行
    Route::rule('fixDueDate', 'doctor/:version.job/fixDueDate', 'get|options');

    // 脚本执行 - 未生成体重曲线的患者
    Route::rule('createWeightCurve', 'doctor/:version.job/createWeightCurve', 'get|options');

    // 脚本执行 - 修改其他疾病组的测评结果
    Route::rule('fixOtherGroupResult', 'doctor/:version.job/fixOtherGroupResult', 'get|options');

    // 脚本执行 - 定时处理30天未记录体重的体重预警状态的患者
    Route::rule('warningTimingDispose', 'doctor/:version.job/warningTimingDispose', 'get|options');

    // 每天凌晨3点 计算出孕妇端记体重的新孕周第1天、第3天、第6天的日期
    Route::rule('sendWxTemplateMsg', 'doctor/:version.job/sendWxTemplateMsg', 'get|options');

    // 推送检测信息
    Route::rule('weightPushDataCommand', 'doctor/:version.job/weightPushDataCommand', 'get|options');

    Route::rule('highBloodVisitTemp', 'doctor/:version.job/highBloodVisitTemp', 'get|options');

    Route::rule('createBloodSugarReport', 'doctor/:version.job/createBloodSugarReport', 'get|options');

    Route::rule('variousMonitor', 'doctor/:version.job/variousMonitor', 'get|options');

    Route::rule('hospitalServiceExpireRemind', 'doctor/:version.job/hospitalServiceExpireRemind', 'get|options');

    Route::rule('initHospitalStore', 'doctor/:version.job/initHospitalStore', 'post|options');

    //汇总用户报告
    Route::rule('collectReport', 'doctor/:version.job/collectConsumerReport', 'get|options');
    //初始化用户胎次数据
    Route::rule('initBirth', 'doctor/:version.job/initConsumerBirth', 'get|options');
    Route::rule('emptyBirth', 'doctor/:version.job/emptyConsumerBirth', 'post|options');
    Route::rule('syncReportAttribute', 'doctor/:version.job/syncReportAttribute', 'post|options');
    Route::rule('getConsumerSurplusBirth', 'doctor/:version.job/getConsumerSurplusBirth', 'post|options');

    //医院更新付费状态 & 创建/取消用户标签
    Route::rule('hospital/version', 'doctor/:version.job/changeHospitalPayStatus', 'post|options');

    //驾驶舱 - 统计血糖&运动用户记录数据
    Route::rule('cage', 'doctor/:version.job/refreshCage', 'get|options');

    //HIS 用户数据同步完善
    Route::rule('hisSync', 'doctor/:version.job/syncHisConsumer', 'get|options');
    // 同步cgm设备的数据
    Route::rule('cgmSyncJob', 'doctor/:version.job/cgmSyncJob', 'get|options');
    // cgm血糖异常推送
    Route::rule('cgmWarningPushJob', 'doctor/:version.job/cgmWarningPushJob', 'get|options');
    //批量处理 注册将围产医生注册为布谷医生
    Route::rule('registerMidDoc', 'doctor/:version.job/registerMidDocAccount', 'get|options');
})->middleware('log');

// permissions
Route::group(['name' => ':version/doctor/permissions'], function () {

    // 查询医生权限
    Route::rule('getDoctorPermissionsList', 'doctor/:version.permissions/getDoctorPermissionsList', 'get|options');

})->middleware('log');

Route::group(['name' => ':version/doctor/client'], function () {
    // 获取面板数据
    Route::rule('getPanelData', 'doctor/:version.client/getPanelData', 'get|options');

    Route::rule('userStatus', 'doctor/:version.client/userStatus', 'get|options');

    //医院服务到期提醒 log
    Route::rule('rememberServiceRemind', 'doctor/:version.client/rememberServiceRemind', 'post|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/questionnaire'], function () {
    // 获取营养筛查列表
    Route::rule('getScreeningList', 'doctor/:version.questionnaire/getNutritionalScreeningList', 'get|options');

    // 获取筛查报告列表
    Route::rule('getScreeningReportList', 'doctor/:version.questionnaire/getScreeningReportListDoctor', 'get|options');

    // 保存医生医嘱 并 修改保存状态
    Route::rule('saveQuestionnaireInfo', 'doctor/:version.questionnaire/saveQuestionnaireInfo', 'put|options');

    // 获取膳食筛查详情
    Route::rule('getScreeningRecordInfo', 'doctor/:version.questionnaire/getScreeningRecordInfoDoctor', 'get|options');

    // ffq打印报告详情
    Route::rule('ffqReportInfo', 'doctor/:version.questionnaire/ffqReportInfo', 'get|options');

    Route::rule('getFfqAndAccurateList', 'doctor/:version.questionnaire/getFfqAndAccurateList', 'get|options');

    Route::rule('updateFfqRecode', 'doctor/:version.questionnaire/updateFfqRecode', 'post|options');

    Route::rule('ffqRejected', 'doctor/:version.questionnaire/ffqRejected', 'put|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/column'], function () {
    // 获取面板数据
    Route::rule('getHospitalColumn', 'doctor/:version.column/getHospitalColumn', 'get|options');

})->middleware('log');

Route::group(['name' => ':version/doctor/accurate'], function () {
    // 获取精准报告数据
    Route::rule('queryAccurateReportInfo', 'doctor/:version.accurateMethod/queryAccurateReportInfo', 'get|options');

    // 创建报告
    Route::rule('saveAccurateReport', 'doctor/:version.accurateMethod/saveAccurateReport', 'post|options');

    // 创建报告
    Route::rule('getAccurateReportInfo', 'doctor/:version.accurateMethod/getAccurateReportInfo', 'get|options');

    // 查询精准报告列表
    Route::rule('getAccurateReportList', 'doctor/:version.accurateMethod/getAccurateReportListForDoctor', 'get|options');

    // 精准日历
    Route::rule('accurateCalendar', 'doctor/:version.accurateMethod/accurateCalendarDoctor', 'get|options');

    // 获取精准法列表
    Route::rule('getAccurateList', 'doctor/:version.accurateMethod/getAccurateList', 'get|options');

    // 精准法详情(报告集合页)
    Route::rule('accurateInfo', 'doctor/:version.accurateMethod/accurateInfo', 'get|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/weight'], function () {

    // 获取体重列表
    Route::rule('getWeightList', 'doctor/:version.weight/getWeightList', 'get|options');

    // 获取体重报告信息
    Route::rule('weightInfo', 'doctor/:version.weight/weightInfo', 'get|options');

    // 保存体重报告
    Route::rule('saveWeightReport', 'doctor/:version.weight/saveWeightReport', 'post|options');

    // 获取体重记录列表
    Route::rule('getWeightReportList', 'doctor/:version.weight/getWeightReportListByDoctor', 'get|options');

    // 查询体重报告详情
    Route::rule('getWeightReportInfo', 'doctor/:version.weight/getWeightReportInfoByDoctor', 'get|options');

    // 体重日历
    Route::rule('weightCalendar', 'doctor/:version.weight/weightCalendar', 'get|options');

    // 医生更新孕妈指定体重记录
    Route::rule('updateWeight', 'doctor/:version.weight/updateWeightByDoctor', 'post|options');

    //体重曲线
    Route::rule('chart', 'doctor/:version.weight/getChartData', 'get|options');

    //医学减重相关接口
    Route::rule('initLoseWeightReport', 'doctor/:version.weight/initLoseWeightReport', 'get|options');
    // 根据热卡模板值查询相应模板
    Route::rule('selectHotCardTemplate/:hotCardValue', 'doctor/:version.weight/selectHotCardTemplate', 'get|options');
    //保存医学减重报告
    Route::rule('saveLoseWeightReport', 'doctor/:version.weight/saveLoseWeightReport', 'post|options');
    //获取医学减重报告
    Route::rule('queryLoseWeightReport', 'doctor/:version.weight/queryLoseWeightReport', 'get|options');

})->middleware('log');

Route::group(['name' => ':version/doctor/autopush'], function () {

    // 保存自动退送信息
    Route::rule('operationAutoPushRole', 'doctor/:version.autoPush/operationAutoPushRole', 'post|options');

    // 开启/关闭自动推送
    Route::rule('openAutoPush', 'doctor/:version.autoPush/openAutoPush', 'post|options');
    Route::rule('info', 'doctor/:version.autoPush/findAutoPush', 'get|options');

    // 获取孕周自动推送配置列表
    Route::rule('getAutoPushList', 'doctor/:version.autoPush/getAutoPushList', 'get|options');

    // 查询自动推送开启状态
    Route::rule('getAutoOpenStatus', 'doctor/:version.autoPush/getAutoOpenStatus', 'get|options');

    // 删除自动推送配置
    Route::rule('delAutoPush', 'doctor/:version.autoPush/delAutoPush', 'put|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/send'], function () {

    // 保存自定义事件消息推送
    Route::rule('saveCustomMessage', 'doctor/:version.send/saveCustomMessage', 'post|options');

    // 获取指定自定义事件消息推送
    Route::rule('findCustomMessage', 'doctor/:version.send/findCustomMessage', 'get|options');

    // 更新指定自定义事件消息推送状态
    Route::rule('openCustomMessage', 'doctor/:version.send/openCustomMessage', 'post|options');

    // 删除自定义事件消息
    Route::rule('delCustomMessage', 'doctor/:version.send/delCustomMessage', 'put|options');

    // 保存自定义事件消息推送
    Route::rule('customMessageList', 'doctor/:version.send/customMessageList', 'get|options');

    //获取推送规则内容
    Route::rule('pushRuleMessage', 'doctor/:version.send/findPushRuleMessage', 'get|options');
    //新增推送规则内容
    Route::rule('savePushRuleMessage', 'doctor/:version.send/savePushRuleMessage', 'post|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/recipe'], function () {

    // 保存医院自定义食谱
    Route::rule('saveRecipeTemplate', 'doctor/:version.recipe/saveRecipeTemplate', 'post|options');

    // 设置默认食谱模板
    Route::rule('setDefaultTemplate', 'doctor/:version.recipe/setDefaultTemplate', 'put|options');

    // 删除食谱模板
    Route::rule('delRecipeTemplate', 'doctor/:version.recipe/delRecipeTemplate', 'put|options');

    // 食谱列表
    Route::rule('recipeList', 'doctor/:version.recipe/recipeList', 'get|options');

    // 获取自定义食谱信息
    Route::rule('customRecipeTemplate/:hotCardValue', 'doctor/:version.recipe/customRecipeTemplate', 'get|options');

    // 获取自定义食谱详情
    Route::rule('recipeInfo', 'doctor/:version.recipe/recipeInfo', 'get|options');

    // 获取分类内容标题
    Route::rule('getCategoryItem', 'doctor/:version.recipe/getCategoryItem', 'get|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/riskScreening'], function () {

    // 获取自定义食谱详情
    Route::rule('riskScreeningList', 'doctor/:version.riskScreening/RiskScreeningList', 'get|options');

    // 查询高危因素筛查信息
    Route::rule('getRiskScreeningInfo', 'doctor/:version.riskScreening/getRiskScreeningInfoByDoctor', 'get|options');

    // 发送高危筛查报告
    Route::rule('sendRiskScreening', 'doctor/:version.riskScreening/sendRiskScreening', 'put|options');

    // 打印高危筛查报告
    Route::rule('printRiskScreening', 'doctor/:version.riskScreening/printRiskScreening', 'put|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/script'], function () {

    // 重置体重曲线上下中线
    Route::rule('resetWeightCurve', 'doctor/:version.script/resetWeightCurve', 'get|options');

    // 查询高危因素筛查信息
    Route::rule('resetWeightWarning', 'doctor/:version.script/resetWeightWarning', 'get|options');

    Route::rule('operationHospitalWarning', 'doctor/:version.script/operationHospitalWarning', 'get|options');

    Route::rule('initRiskFeature', 'doctor/:version.script/initRiskFeature', 'get|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/clinical'], function () {

    // 添加临床信息
    Route::rule('addClinical', 'doctor/:version.clinical/addClinical', 'post|options');

    // 删除临床信息
    Route::rule('removeClinical', 'doctor/:version.clinical/removeClinical', 'put|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/pregnancy'], function () {

    Route::rule('pregnancyList', 'doctor/:version.pregnancy/pregnancyList', 'get|options');

    Route::rule('rejectedPregnancy', 'doctor/:version.pregnancy/rejectedPregnancy', 'put|options');

    Route::rule('savePregnancyScreening', 'doctor/:version.pregnancy/savePregnancyScreeningByDoctor', 'post|options');

    Route::rule('getPregnancyScreeningInfo', 'doctor/:version.pregnancy/getPregnancyScreeningInfoByDoctor', 'get|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/delivery'], function () {

    // 添加分娩信息
    Route::rule('operationDelivery', 'doctor/:version.delivery/operationDeliveryByDoctor', 'post|options');

    // 分娩结局信息列表
    Route::rule('deliveryList', 'doctor/:version.delivery/deliveryListByDoctor', 'get|options');
    // 指定胎次信息
    Route::rule('info', 'doctor/:version.delivery/info', 'get|options');
    // 更新指定胎次信息
    Route::rule('update', 'doctor/:version.delivery/update', 'post|options');

    // 删除分娩结局
    Route::rule('deleteDeliver', 'doctor/:version.delivery/deleteDeliverByDoctor', 'put|options');

    //报告列表
    Route::rule('reports', 'doctor/:version.delivery/reports', 'get|options');

    //操作报告 - 发送/打印
    Route::rule('do/report', 'doctor/:version.delivery/doReport', 'post|options');

})->middleware('log');

Route::group(['name' => ':version/doctor/outpatient'], function () {

    Route::rule('attendingGroupList', 'doctor/:version.outpatient/attendingGroupList', 'get|options');

    Route::rule('doctorList', 'doctor/:version.outpatient/doctorList', 'get|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/bloodReport'], function () {

    Route::rule('bloodReportDetail', 'doctor/:version.bloodReport/bloodReportDetailByDoctor', 'get|options');

    Route::rule('bloodReportList', 'doctor/:version.bloodReport/bloodReportListByDoctor', 'get|options');

    Route::rule('operationReport', 'doctor/:version.bloodReport/operationReportByDoctor', 'put|options');
})->middleware('log');

Route::group(['name' => ':version/doctor/tools'], function () {

    Route::rule('video', 'doctor/:version.my/videoList', 'get|options');

    //医生端下载二维码
    Route::rule('/qrcode', 'admin/:version.Qrcode/patch', 'get|options');
});

//医共体
Route::group(['name' => ':version/doctor/medical/community'], function () {
    //医共体列表
    Route::rule('/listing', 'doctor/:version.medicalCommunity/listing', 'get|options');
    //新增医共体
    Route::rule('/add', 'doctor/:version.medicalCommunity/addCommunity', 'post|options');
    //更新医共体
    Route::rule('/update', 'doctor/:version.medicalCommunity/updateCommunity', 'post|options');
    //医共体详情
    Route::rule('/info', 'doctor/:version.medicalCommunity/info', 'get|options');
    //更改医共体状态
    Route::rule('/reStatus', 'doctor/:version.medicalCommunity/changeStatus', 'post|options');
    //医共体引流数据统计（今日&合计）
    Route::rule('/summary', 'doctor/:version.medicalCommunity/summary', 'get|options');
})->middleware('log');
//医共体
Route::group(['name' => ':version/doctor/medical/community/report'], function () {
    //医院指定医共体引流数据统计
    Route::rule('/self', 'doctor/:version.medicalCommunity/getCommunityReport', 'get|options');
    //医院医共体引流数据分组统计
    Route::rule('/hospital', 'doctor/:version.medicalCommunity/getHospitalReportByCommunity', 'get|options');
})->middleware('log');

//血压记录工具
Route::group(['name' => ':version/doctor/blood/pressure'], function () {
    Route::rule('edit', 'doctor/:version.bloodPressure/editItem', 'post|options');     //更新血压记录
    Route::rule('charts', 'doctor/:version.bloodPressure/getChartsData', 'get|options');     //折线图
    Route::rule('records', 'doctor/:version.bloodPressure/getRecords', 'get|options');     //日志
    Route::rule('del', 'doctor/:version.bloodPressure/delItem', 'post|options');     //删除
})->middleware(['log']);

//医院模块（筛查/工具）权限控制
Route::group(['name' => ':version/doctor/dict/control'], function () {
    Route::rule('lists', 'doctor/:version.hospitalDict/getControlItemList', 'get|options');     //模块权限列表
    Route::rule('make', 'doctor/:version.hospitalDict/makeControlItem', 'post|options');     //模块权限控制
})->middleware(['log']);

//孕育科教
Route::group(['name' => ':version/doctor/pregnant/teach'], function () {
    Route::rule('category', 'doctor/:version.PregnantTeach/getTeachCategory', 'get|options');     //科教菜单
    Route::rule('schema', 'doctor/:version.PregnantTeach/getTeachSchema', 'get|options');     //科教 schema
    Route::rule('video', 'doctor/:version.PregnantTeach/getVideoBySchema', 'get|options');     //schema - video
    Route::rule('send', 'doctor/:version.PregnantTeach/sendSchema', 'post|options');     //发送 schema
    Route::rule('print', 'doctor/:version.PregnantTeach/printSchema', 'post|options');     //打印 schema
})->middleware(['log']);

//HIS 对接
Route::group(['name' => ':version/doctor/his'], function () {
    Route::rule('check', 'doctor/:version.his/check', 'post|options');     //解析参数
})->middleware(['log']);

Route::group(['name' => ':version/doctor/tools'], function () {
    Route::rule('visit/group/send', 'doctor/:version.tools/asyncVisitGroup', 'post|options');     //随访群发异步
    Route::rule('media/voice/info', 'doctor/:version.tools/getVoice', 'get|options');     //获取公众号素材
})->middleware(['log']);

//乌兰浩特 - 用户数据对接
Route::group(['name' => ':version/his/consumer/sync'], function () {
    Route::rule('base', 'doctor/:version.his/consumerBaseSync', 'post|options');     //用户基础信息同步
    Route::rule('ogtt', 'doctor/:version.his/consumerOgttSync', 'post|options');     //OGTT信息同步
    Route::rule('bp', 'doctor/:version.his/consumerBpSync', 'post|options');     //OGTT信息同步
    Route::rule('register', 'doctor/:version.his/registerHisPerfect', 'post|options');     //注册信息匹配完善
})->middleware(['log']);

// 血糖
Route::group(['name' => ':version/doctor/cgm'], function () {
    Route::rule('callback', 'doctor/:version.cgm/callback', 'post|options');
    Route::rule('syncAllData', 'doctor/:version.cgm/syncAllData', 'post|options');
    Route::rule('dataByRange', 'doctor/:version.cgm/dataByRange', 'get|options');
    Route::rule('lastSync', 'doctor/:version.cgm/lastSync', 'get|options');
    Route::rule('bounds', 'doctor/:version.cgm/bounds', 'get|options');//获取医院的cgm上下限
    Route::rule('setBounds', 'doctor/:version.cgm/setBounds', 'post|options');//设置医院的cgm上下限
})->middleware(['log']);