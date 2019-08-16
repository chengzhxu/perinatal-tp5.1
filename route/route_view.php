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

use think\facade\Route;

Route::view('hello','admin@hello');
Route::view('admin/login','admin@login');
Route::view('admin/main','admin@main');

Route::view('admin/newsList','admin@newsList');
Route::view('admin/newsAdd','admin@newsAdd');

Route::view('admin','admin@index');