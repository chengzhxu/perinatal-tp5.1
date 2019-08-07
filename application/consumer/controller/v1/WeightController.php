<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WeightController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-06 20:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use think\Controller;
use think\Request;
use think\response\Json;

class WeightController extends Controller
{

    /**
     * 体重首页
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:48
     *
     * @param  Request  $request
     * @return Json
     */
    public function index(Request $request)
    {
        $data = [];

        return json(['code' => 0, 'msg' => '', 'content' => $data]);
    }

    /**
     * 编辑体重
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:49
     *
     * @param  Request  $request
     * @return Json
     */
    public function day(Request $request)
    {
        $data = [];

        return json(['code' => 0, 'msg' => '', 'content' => $data]);
    }

    /**
     * 体重曲线
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:50
     *
     * @param  Request  $request
     * @return Json
     */
    public function curve(Request $request)
    {
        $data = [];

        return json(['code' => 0, 'msg' => '', 'content' => $data]);
    }
}