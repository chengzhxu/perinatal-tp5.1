<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    IndexController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-05 19:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use think\Collection;
use think\Controller;
use think\Request;
use think\response\Json;

class IndexController extends Controller
{

    /**
     * 验证用户是否已经注册
     *
     * @author    Dylan
     * @datetime 2019-08-05 20:00
     */
    public function isRegister()
    {
        $a = '1'.'2';


    }

    /**
     * 根据末次月经获取预产期
     *
     * @author   Dylan
     * @datetime 2019-08-06 17:50
     *
     * @param  Request  $request
     * @return Json
     */
    public function age(Request $request)
    {
        $c = Collection::make($items = []);

        $birthDate = $request->param('birth_date');

        $age = birthday($birthDate, '-');

        return json(['code' => 200, 'msg' => '', 'content' => ['age' => $age]]);
    }

    /**
     * 根据末次月经获取孕周
     *
     * @author   Dylan
     * @datetime 2019-08-06 17:52
     *
     * @param  Request  $request
     * @return Json
     */
    public function gestationalWeek(Request $request)
    {
        $lastMenstrual = $request->param('last_menstrual');

        $gestationalWeek = 20;

        return json(['code' => 200, 'msg' => '', 'content' => ['gestational_week' => $gestationalWeek]]);
    }

    /**
     * 根据末次月经获取预产期
     *
     * @author   Dylan
     * @datetime 2019-08-06 17:52
     *
     * @param  Request  $request
     * @return Json
     */
    public function expectedDate(Request $request)
    {
        $lastMenstrual = $request->param('last_menstrual');

        $date = '2020-01-01';

        return json(['code' => 200, 'msg' => '', 'content' => ['date' => $date]]);
    }
}
