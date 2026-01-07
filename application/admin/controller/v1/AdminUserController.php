<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AdminUserController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/12 13:51
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;


use app\utils\Constant;
use app\utils\Send;
use Firebase\JWT\JWT;
use think\facade\Cache;
use think\facade\Config;
use think\Request;

/**
 * Class AdminUserController
 *
 * @datetime    2019/8/12 13:51
 * @description : 用户表
 * @package     app\admin\controller\v1
 */
class AdminUserController
{

    use Send;

    /**
     * 方法描述 : 获取用户数据
     *
     * @param Request $request : 请求参数
     * @author   rule
     * @datetime 2019/8/17 10:49
     *
     */
    public function userInfo(Request $request) {
        $token = $request -> header("token");
        if(is_null($token)) {

            self::returnMsg("999",[],'token不能为空');
        }
        //解密数据
        $key = Config::get("adminapi.token_key"); //key
        $decoded = JWT::decode($token, $key, array('HS256'));
        //获取数据
        $decoded_array = (array)$decoded;

        //判断是否过期
        $userName = $decoded_array['data'] -> userName;
        $isExist = Cache::store('redis') -> get(sprintf(Constant::USER_INFO, $userName));
        if(!empty($isExist)) {

            self::returnMsg(200,(array)$decoded_array['data']);
        } else {

            self::returnMsg(999,[],'登陆已失效，请重新登陆');
        }
    }
}