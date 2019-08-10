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
        $params = $request->param();

        $params['month'] = '2019-08';


        $list = [
            ['date' => '2019-08-01', 'weight' => '50.11'],
            ['date' => '2019-08-02', 'weight' => '50.12'],
            ['date' => '2019-08-03', 'weight' => '50.13'],
            ['date' => '2019-08-05', 'weight' => '51.12'],
            ['date' => '2019-08-10', 'weight' => '52.12'],
        ];

        $data = [
            'list' => $list
        ];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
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

        $params = $request->param();

        $params['date'] = '2019-08-01';
        $params['weight'] = '50.22';

        $data = [];



        return json(['code' => 200, 'msg' => '操作成功', 'content' => []]);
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

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }
}