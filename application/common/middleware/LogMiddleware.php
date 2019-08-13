<?php

namespace app\common\middleware;

use think\facade\Env;
use think\facade\Log;
use think\facade\Request;

class LogMiddleware
{
    public function handle($request, \Closure $next)
    {
        /* @var Request $request */

        // 添加中间件执行代码

        $config = [
            // 日志记录方式，内置 file socket 支持扩展
            'type'        => 'File',
            // 日志保存目录
            'path'        => app()->getRuntimePath() . 'access/' . $request->module(),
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

        $this->accessLog($request);

        return $next($request);
    }

    private function accessLog($request)
    {
        // 自定义日志

        /* @var Request $request */

        Log::info($request->param());
    }
}
