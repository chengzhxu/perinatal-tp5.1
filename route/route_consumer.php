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
 * 孕妇端（消费者）理由
 */

Route::group(':version/consumer', function () {

    // 发送短信
    Route::rule('/sendsms', 'consumer/:version.auth/sendsms', 'post');

    // 注册
    Route::rule('/register', 'consumer/:version.auth/register', 'post');

    //  测评信息
    Route::rule('/next', 'consumer/:version.auth/next', 'post');

//    //获取code
//    Route::rule('/getWeixinCode', 'consumer/:version.wechat/getWeixinCode');
//    //获取微信userInfo
//    Route::rule('/getWeixinUserInfo/:code', 'consumer/:version.wechat/getWeixinUserInfo');

})->middleware('log');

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