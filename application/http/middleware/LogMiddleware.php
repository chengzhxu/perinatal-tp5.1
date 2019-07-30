<?php

namespace app\http\middleware;

use app\common\logic\redis\RedisManager;
use think\facade\Env;
use think\facade\Log;
use think\facade\Request;

class LogMiddleware
{
    public function handle($request, \Closure $next)
    {

        // 添加中间件执行代码

        $config = [
            // 日志记录方式，内置 file socket 支持扩展
            'type'        => 'File',
            // 日志保存目录
            'path'        => Env::get('RUNTIME_PATH') . 'access',
            // 日志记录级别
            'level'       => [],
            // 单文件日志写入
            'single'      => false,
            // 独立日志级别
            'apart_level' => [],
            // 最大日志文件数量
            'max_files'   => 0,
            // 是否关闭日志写入
            'close'       => false,
        ];


        Log::init($config);

        $this->accessLog();

        return $next($request);
    }

    private function accessLog()
    {
        // 自定义日志

        /* @var Request $request */
        $request = Request::instance();

        Log::info($request->param());
    }
}
