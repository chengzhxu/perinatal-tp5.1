<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SignMiddleware.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-21 19:21
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\middleware;


use think\Request;

class SignMiddleware
{
    public function handle($request, \Closure $next)
    {
        /* @var Request $request */

        $moduleControllerAction = $request->module() . '-' . trim($request->controller(), 'V1.')  . '-' . $request->action() . '-' . strtolower($request->method());

        $request->moduleControllerAction = $moduleControllerAction;

        return $next($request);
    }
}