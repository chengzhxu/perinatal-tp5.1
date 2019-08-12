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


use app\common\logic\redis\RedisManager;
use app\utils\Send;
use app\utils\Checkout;
use think\facade\Request;

class TokenMiddleware
{

    use Send;
    use Checkout;

    public function handle($request, \Closure $next)
    {
        /* @var Request $request */

        // Token验证
        if (isset($_SERVER['HTTP_TOKEN'])) {
            $redis = RedisManager::getRedisConn();
            $openid = $redis->get($_SERVER['HTTP_TOKEN']);
            if ($openid != false){
                $userInfo = model('Weixin')->selectConInfo($openid);
                if (empty($userInfo)) {
                    self::returnMsg(4409);
                }
                $userInfo = $userInfo[0];
                if ($userInfo['subscribe_status'] != 1) {
                    self::returnMsg(4410);
                }

                $request->userInfo = $userInfo;

            } else {
                self::returnMsg(9999);
            }
        }else {
            self::returnMsg(4400);
        }


        return $next($request);
    }
}