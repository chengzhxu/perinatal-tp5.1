<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    UserController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-07 10:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use think\Controller;
use think\response\Json;

class UserController extends Controller
{

    /**
     * 我的-首页
     *
     * @author   Dylan
     * @datetime 2019-08-07 10:28
     *
     * @return Json
     */
    public function index()
    {
        $data = [];

        return json(['code' => 0, 'msg' => '', 'content' => $data]);
    }

    /**
     * 我的-个人资料
     *
     * @author   Dylan
     * @datetime 2019-08-07 10:29
     *
     * @return Json
     */
    public function info()
    {
        $data = [];

        return json(['code' => 0, 'msg' => '', 'content' => $data]);
    }
}