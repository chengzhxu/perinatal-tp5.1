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


use thans\jwt\JWTAuth;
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

        $jwtauth = new JWTAuth();
        $jwtauth -> auth();

        return $jwtauth;
    }
}