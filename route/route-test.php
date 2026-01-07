<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    route-test.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/9 13:18
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

use think\facade\Route;

Route::group('test', function () {

    //下划线转驼峰
    Route::rule('/convertUnderLine', 'test/test/convertUnderline', 'post');

    Route::rule('/dateBefore/:dateStr', 'test/test/dateBefore', 'get');

    Route::rule('/create/usePwd', 'test/AdminLoginTest/userPwd', 'get');

    Route::rule('/type', 'test/TypeTest/typeTest', 'get');

    Route::rule('/reset/token', 'test/test/resetUserToken', 'get');

    Route::rule('/updateDBWithExcel', 'test/test/updateDBWithExcel', 'get');

    Route::rule('/updateRecipeTemplate', 'test/test/updateRecipeTemplate', 'get');

    Route::rule('/clearProdRedis', 'test/test/clearProdRedis', 'get');
});