<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HealthController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-06 20:31
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use think\Controller;

class HealthController extends Controller
{

    /**
     * 健康中心首页
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:34
     *
     */
    public function index()
    {


        $evaluation = '';

        $data = [
            'evaluation' => '测评结果'
        ];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }


}