<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/30 11:31
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\controller;


use app\utils\Send;
use think\Controller;

class IndexController extends Controller
{

    use Send;

    public function _empty()
    {
        self::returnMsg(999, [], '访问不合法');
    }

}