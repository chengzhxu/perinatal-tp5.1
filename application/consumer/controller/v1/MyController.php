<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    MyController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-07 10:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use think\Controller;
use think\Request;
use think\response\Json;

class MyController extends Controller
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

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }

    /**
     * 我的-个人资料
     *
     * @author   Dylan
     * @datetime 2019-08-07 10:29
     *
     * @param  Request  $request
     * @return Json
     */
    public function info(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();
        $data = [];

        if ($request->isPost()) {
            return json(['code' => 200, 'msg' => '']);
        }


        $data = [
            'info' => [
                'avatar' => 'http://thirdwx.qlogo.cn/mmopen/rtfRhxR1HEFWTTKBgHRK8KkoDur19DYo4q1r3LnPGPPrVfBAU2omny4GBxIdp1zXyrTpASiazB0eeYOMZcPtJTWrKIEkcxh9j/132',
                'real_name' => 'ss',
                'birth_date' => '1999-01-01',
                'mobile' => '15155390732',
                'educational_level' => '本科',
            ]
        ];


        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }
}