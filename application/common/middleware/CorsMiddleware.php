<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    CorsMiddleware.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-09 11:11
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\middleware;


use think\facade\Response;
use think\Request;

class CorsMiddleware
{
    public function handle($request, \Closure $next)
    {
        /* @var Request $request */
        if ($request->isOptions()) {
            return Response::code(200);
        }

        return $next($request);
    }
}