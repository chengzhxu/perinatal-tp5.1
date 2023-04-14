<?php

namespace app\common\middleware;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use think\Request;
use think\Response;

class LogMiddleware
{
    public function handle($request, \Closure $next)
    {
        /* @var Request $request */
        /* @var Response $response */

        $path = app()->getRuntimePath() . 'access/' . $request->module() . '/' . date('Ym') . '/' . date('d') . '.log';

        // create a log channel
        $log = new Logger('access');
        $log->pushHandler(new StreamHandler($path, Logger::INFO));

        $log->info('ip:' . get_client_ip());
        $log->info('token:' . $request->server('HTTP_TOKEN'));
        $log->info($request->url(TRUE));
        $log->info(\GuzzleHttp\json_encode($request->param()));

        $response = $next($request);

        return $response;
    }
}
