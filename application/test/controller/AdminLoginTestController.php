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

namespace app\test\controller;

use app\admin\model\SysUserModel;
use app\admin\validate\SysUseValidate;
use app\common\logic\redis\RedisManager;
use app\utils\Constant;
use app\utils\Send;
use Firebase\JWT\JWT;
use think\Controller;
use think\facade\Config;
use think\Request;

/**
 * Class AdminLoginTestController
 *
 * @datetime    2019/8/6 13:19
 * @description : 后台登陆控制层
 * @package     app\admin\controller\v1
 */
class AdminLoginTestController extends Controller
{

    use Send;

    /**
     * 方法描述 : 创建用户名密码
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/12 12:44
     *
     */
        public function userPwd(Request $request)
    {

        $data = $request->param();

        $signKey = substr(Config::get("adminapi.sign_key"), 2, 10);
        $pwd = Md5($signKey.$data['pwd']);

        self::returnMsg(200,[], $pwd);
    }
}