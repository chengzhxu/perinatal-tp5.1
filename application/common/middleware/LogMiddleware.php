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

        $path  = app()->getRuntimePath() . 'access/' .  $request->module() . '/' . date('Ym') . '/' . date('d') . '.log';

        // create a log channel
        $log = new Logger('access');
        $log->pushHandler(new StreamHandler($path, Logger::INFO));


        $log->info('ip:'.get_client_ip());
        $log->info('token:'.$request->server('HTTP_TOKEN'));
        $log->info($request->url(true));
        $log->info(\GuzzleHttp\json_encode($request->param()));

        $header['Access-Control-Allow-Credentials'] = 'true';
        $header['Access-Control-Allow-Methods']     = 'GET, POST, PATCH, PUT, DELETE';
        $header['Access-Control-Allow-Headers']     = 'Authorization, Content-Type, If-Match, If-Modified-Since, If-None-Match, If-Unmodified-Since, X-Requested-With';
        $header['Access-Control-Allow-Origin']      = '*';

        $response = $next($request)->header($header);

        return $response;
    }
}
