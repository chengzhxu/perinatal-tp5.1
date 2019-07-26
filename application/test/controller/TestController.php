<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    Test1.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/22 11:05
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\controller;


use app\test\model\PushModel;
use app\test\model\TestModel;
use app\utils\Send;
use think\Request;

class TestController
{

    use Send;
    /**
     * 方法描述
     *
     * @return string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/22 14:10
     */
    public function getName(Request $request) {

      /*  $res = Db::name('config')
            ->name("t_wx_doctor_info")
            ->where('id',1)
            ->find();*/

        return json($request->getContent());
    }

    public function getType(TestModel $testModel){
        if(Request::isPost()) {

            return 'Hello,'.$testModel -> name;
        }
    }

    public function getJson(Request $request){
        if ($request->contentType()!=='app/json') {
            self::returnMsg(406, ' The Content-Type is not app/json');
        }
    }

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/7/24 16:04
     *
     */
    public function push($id=1) {

        $res = PushModel::all();
        $result = $res -> toArray();
         return self::returnMsg(200, $result);
    }

    public function asda() {

        $queryRes = model('Weixin')->selectDocInfo('ofCoZ50n4bQrKRMs7kBFD2YDY3fk');
        return self::returnMsg(200, $queryRes);
    }
}