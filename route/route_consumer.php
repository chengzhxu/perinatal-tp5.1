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

//
Route::group(':version/consumer', function () {

    // auth
    Route::group([], function () {
        // 判断用户状态
        Route::rule('status', 'consumer/:version.auth/status', 'post|options');
        // 发送短信
        Route::rule('sendsms', 'consumer/:version.auth/sendsms', 'post|options');
        // 注册
        Route::rule('register', 'consumer/:version.auth/register', 'post|options');

        Route::rule('register', 'consumer/:version.auth/register', 'get|options');
        // 测评信息
        Route::rule('evaluation', 'consumer/:version.auth/evaluation', 'post|options');
        // 测评结果
        Route::rule('evaluation-result', 'consumer/:version.auth/evaluationResult', 'get|options');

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

    });

    // weight
    Route::group(['name' => 'weight'], function () {
        // 体重首页
        Route::rule('/', 'consumer/:version.weight/index', 'get|options');
        // 每天体重
        Route::rule('day', 'consumer/:version.weight/day', 'post|options');
        // 体重曲线
        Route::rule('curve', 'consumer/:version.weight/curve', 'get|options');

    });

    // my
    Route::group(['name' => 'my'], function () {
        // 我的首页
        Route::rule('/', 'consumer/:version.my/index', 'get|options');
        // 我的-个人资料
        Route::rule('info', 'consumer/:version.my/info', 'get|post|options');

    });



    //微信jssdk
    Route::group(['name' => 'jsjdk'], function () {
        //微信jssdk
        Route::rule('/', 'consumer/:version.jsjdk/index', 'get|options');
    });

})->middleware(['log', 'cors', 'token']);


//创建按钮
Route::rule(':version/consumer/menu/createWxMenu', 'consumer/:version.menu/createWxMenu', 'get');


//微信事件接入
Route::group(':version/consumer/wechat', function () {
    //获取授权userInfo
    Route::rule('/getWeixinUserInfo/:code', 'consumer/:version.wechat/getWeixinUserInfo');
    //微信事件接入
    Route::rule('/index', 'consumer/:version.weixin/index');

})->middleware('log');



//体重曲线
Route::group(':version/consumer/evaluation', function () {
    //测评问卷
    Route::rule('/:consumerId', 'consumer/:version.evaluation/weight', 'get')->pattern(['consumerId' => '\d+']);
    //测评问卷
    Route::rule('/weightcurve/:consumerId', 'consumer/:version.evaluation/weightCurve', 'get')->pattern(['consumerId' => '\d+']);
});