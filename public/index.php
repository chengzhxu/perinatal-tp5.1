<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------

// [ 应用入口文件 ]
namespace think;


define('SITE_URL', 'http://www.test123.com/');
//define('SITE_URL', 'https://testwc.doctopia.com.cn/');

// 加载基础文件
require __DIR__ . '/../thinkphp/base.php';

// 支持事先使用静态方法设置Request对象和Config对象
define('APP_PATH', __DIR__.'/../application/');
define('THINK_PATH', __DIR__ . '/../thinkphp/');
define('ENVIRONMENT', isset($_SERVER['ENVIRONMENT']) ? $_SERVER['ENVIRONMENT'] : 'development');
define('CONF_PATH',  __DIR__ . '/../config/' . ENVIRONMENT . '/');

// 执行应用并响应
Container::get('app')->run()->send();
