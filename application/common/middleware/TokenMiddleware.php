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
use app\common\model\Weixin;
use app\common\service\DeliveryService;
use app\common\service\MiddleService;
use app\consumer\service\BirthService;
use app\utils\Constant;
use app\utils\Send;
use app\utils\Checkout;
use think\facade\Cache;
use think\facade\Log;
use think\Request;

class TokenMiddleware
{

    use Send;
    use Checkout;

    public function handle($request, \Closure $next)
    {
        /* @var Request $request */
        $token = $request->header('token');

        // Token验证
        if ( !empty($token)) {
            $openid = Cache::store('redis')->get(sprintf(Constant::REDIS_CONSUMER_TOKEN, $token));
            if ($openid != FALSE) {
                $model    = new Weixin();
                $userInfo = $model->selectConInfo($openid);
                if (empty($userInfo)) {
                    self::returnMsg(4409);
                }
                $userInfo = $userInfo[0];

                $birthId = 0;
                if ($userInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
                    $deliveryService = new DeliveryService();
                    $birth           = $deliveryService->findLastBirth($userInfo['id'], 'id');
                    if ( !$birth) {
                        (new BirthService())->initConsumerBirth($userInfo['id'], Constant::PREGNANCY_STATE[1], $userInfo['last_menstrual'], $model);
                        $birth = $deliveryService->findLastBirth($userInfo['id'], 'id');
                    }
                    $birthId = $birth ? $birth['id'] : 0;
                }
                $userInfo['birthId'] = $birthId;
                Cache::store('redis')->set(sprintf(Constant::REDIS_CONSUMER_LAST_BIRTH_ID, $userInfo['id']), $birthId);

                if (isset($userInfo['is_to_middle']) && !$userInfo['is_to_middle']) {
                    $mobile = !empty($userInfo['mobile']) ? $userInfo['mobile'] : '';
                    $this->syncConsumerToMiddle($mobile);
                }

                $request->userInfo = $userInfo;

            } else {
                self::returnMsg(9999);
            }
        } else {
            self::returnMsg(4400);
//            $request->userInfo = ['id' => 1206];
        }

        return $next($request);
    }


    private function syncConsumerToMiddle($mobile = '')
    {
        if ( !$mobile) return FALSE;

        $lockKey = 'sync:consumer:' . $mobile;
        $count   = Cache::store('redis')->get($lockKey);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ syncConsumerToMiddle_Token ]" . $lockKey . ":" . $count, 'log');

        if ($count != FALSE && intval($count) > 0) return FALSE;

        //防止 redis 写入失败时，重复同步数据
        $flag = Cache::store('redis')->set($lockKey, 1, 600);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ syncConsumerRedisFlag ]" . $lockKey . "_flag:" . $flag, 'log');
        if ( !$flag) return FALSE;

        if ((new MiddleService())->syncConsumerToMiddle($mobile)) {
            $where = ['mobile' => $mobile];
            $set   = ['is_to_middle' => 1];
            model('Weixin')->updateCommon('t_wx_consumer_info', $where, $set);
        }
    }
}