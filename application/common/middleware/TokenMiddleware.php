<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    TokenMiddleware.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-07 16:52
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\middleware;


use think\facade\Env;
use think\facade\Log;
use think\facade\Request;

class TokenMiddleware
{
    public function handle($request, \Closure $next)
    {
        // Token验证

        return $next($request);
    }
}