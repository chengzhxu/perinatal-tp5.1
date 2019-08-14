<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    TypeTest.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/14 15:54
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\controller;


use app\utils\Send;
use think\Controller;
use think\Request;

class TypeTestController extends Controller
{

    use Send;

    public function typeTest(Request $request) {

        $id = $request -> param("id");
      /* /* if(!isset($id)) {

            self::returnMsg(999, [], '');
        } else {

            self::returnMsg(200, [], '');
        }*/
      /*  if(!is_null($id)) {

            self::returnMsg(999, [], '');
        } else {

            self::returnMsg(200, [], '');
        }*/
    }
}