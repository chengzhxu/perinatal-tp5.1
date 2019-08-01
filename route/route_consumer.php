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

Route::group(':version/consumer', function () {

    Route::rule('/sendsms', 'consumer/:version.auth/sendsms', 'post');
    Route::rule('/register', 'consumer/:version.auth/register', 'post');
    Route::rule('/next', 'consumer/:version.auth/next', 'post');

})->middleware('log');

//微信事件接入
Route::group(':version/consumer/wechat', function () {

    //获取授权userInfo
    Route::rule('/getWeixinUserInfo/:code', 'consumer/:version.wechat/getWeixinUserInfo');
    //微信事件接入
    Route::rule('/index', 'consumer/:version.weixin/index');

})->middleware('log');