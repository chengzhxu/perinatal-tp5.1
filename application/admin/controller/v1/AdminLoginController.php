<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AdminLoginController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/5 10:58
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;


use think\facade\Request;

class AdminLoginController
{

    /**
     * 方法描述 : 后台登陆
     *
     * @param Request $request
     * @return JWTAuth
     * @author   rule
     * @datetime 2019/8/5 11:00
     *
     */
    public function login(Request $request) {

        // 引用config 下的 jwt.php
        $key = config('jwt.key');  //这里是自定义的一个随机字串，应该写在config文件中的，解密时也会用，相当    于加密中常用的 盐  salt
        $jwtData = [
            "iss"=>"",  //签发者 可以为空
            "aud"=>"", //面象的用户，可以为空
            "iat" => config('jwt.lat'), //签发时间
            "nbf" => config('jwt.nbf'), //在什么时候jwt开始生效  （这里表示生成10秒后才生效）
            "exp" => config('jwt.exp'), //token 过期时间
            "uid" => '12', //记录的userid的信息，这里是自已添加上去的，如果有其它信息，可以再添加数组的键值对
            'password' => '123456',
            'mobile' => '12345678901', // 电话号码
        ];

        $jwtToken = JWT::encode($jwtData, $key);

        return $this->jsonSuccessData([
            'token' =>$jwtToken,
        ]);
    }
}