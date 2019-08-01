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
Route::group(':version/doctor',function (){
    Route::rule('/visit/calendar', 'doctor/:version.visit/getVisitCalendar', 'get'); //随访日历
    Route::rule('/visit/history', 'doctor/:version.visit/getVisitHistory', 'get');   // 随访历史
    Route::rule('/visit/future', 'doctor/:version.visit/getVisitFuture', 'get');   // 随访预约
    Route::rule('/visit', 'doctor/:version.visit/addVisit', 'post');    // 添加随访F
    Route::rule('/visit/:id','doctor/:version.visit/delete','delete' ); //删除随访
});

// 测评问卷
Route::group(':version/doctor/evaluation',function (){
    Route::rule('/consumer/:consumerId', 'doctor/:version.evaluation/question', 'get'); //测评问卷
    Route::rule('/:bmi', 'doctor/:version.evaluation/getBmi', 'get'); //测评问卷
    Route::rule('/consumer', 'doctor/:version.evaluation/edit', 'put|post'); //测评问卷
});
