<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AdminMiddleware.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/12 15:17
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\middleware;


use app\admin\model\SysResModel;
use app\utils\Constant;
use app\utils\Send;
use Firebase\JWT\JWT;
use think\Controller;
use think\facade\Cache;
use think\facade\Config;
use think\Request;

/**
 * Class AdminMiddleware
 *
 * @datetime    2019/8/12 15:17
 * @description : 后台登陆中间件
 * @package     app\common\middleware
 */
class AdminMiddleware
{

    use Send;

    /**
     * 方法描述 : 用户信息校验
     *
     * @param          $request
     * @param \Closure $next
     * @param $model
     * @return mixed
     * @author   rule
     * @datetime 2019/8/12 15:20
     *
     */
    public function handle($request, \Closure $next, $model)
    {
        /* @var Request $request */
        if ($request->isAjax()) {
            $token = $request->header("token");
        } else {
            $token = $request->cookie('token');
        }


        if (is_null($token)) {
            return $this->doRequest($request, 'token不能为空');
//            self::returnMsg("999", [], 'token不能为空');
        }

        //解密数据
        $key = Config::get("adminapi.token_key"); //key

        //$jwt = JWT::encode($token, $key);
        try {
            $decoded = JWT::decode($token, $key, array('HS256'));

        } catch (\Exception $e) {
            return $this->doRequest($request, $e -> getMessage());
        }
        //获取数据
        $decoded_array = (array)$decoded;
        //判断是否过期
        $userName = $decoded_array['data']->userName;
        $isExist = Cache::store('redis')->get(sprintf(Constant::USER_INFO, $userName));
        if (empty($isExist)) {
            return $this->doRequest($request, '登陆已失效，请重新登陆');
//            self::returnMsg(999, [], '登陆已失效，请重新登陆');
        }

        $request->adminUserInfo = (array)$decoded_array['data'];

        if ($model != null) {
            $resList = (new SysResModel())->getCurUserMenu($request->adminUserInfo['roleId']);
            if (empty($resList)) {
                self::returnMsg(5007);
            } else {
                $res = [];
                foreach ($resList as $item => $value) {
                    $res[$value['resCode']] = $value;
                }

                if (!isset($res[$model])) {
                    self::returnMsg(5007);
                }
            }
        }

        return $next($request);
    }

        /**
         * 方法描述
         *
         * @param $request
         * @param $msg
         * @return \think\response\Redirect
         * @author   rule
         * @datetime 2019/8/26 10:16
         */
    private function doRequest($request, $msg)
    {
        /* @var Request $request */

        if ($request->isAjax()) {
            self::returnMsg(999, [], $msg);
        }

        return redirect('/admin/login');
    }
}