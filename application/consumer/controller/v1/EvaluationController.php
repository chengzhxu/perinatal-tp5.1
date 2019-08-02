<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/24 17:05
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;

use app\utils\Send;
use think\Controller;
use think\Request;

/**
 * Class EvaluationController
 *
 * @datetime    2019/7/24 17:05
 * @description : 测评记录
 * @package     app\v1\controller
 */
class EvaluationController extends Controller
{

    use Send;

    public function index($name=123) {

        $map["msg"] = "我是evaluation 入口文件";
        return self::returnMsg(200, $map);
    }

    /**
     * 方法描述 : 测评信息
     *  根据体重/身高计算曲线数据
     *  并生成测试报告案例
     * @param Request $request
     * @author   rule
     * @datetime 2019/7/24 21:50
     *
     */
    public function add(Request $request) {

    }

    public function edit(Request $request) {

    }

    /**
     * 方法描述 : 妈妈体重曲线
     *
     * @param $consumerId : 妈妈id
     * @author   rule
     * @datetime 2019/8/2 17:19
     *
     */
    public function weightCurve($consumerId) {
        if (request()->isGet()){

            $consumerPregnancyWeightModel = new ConsumerPregnancyWeightModel();
            $result =  $consumerPregnancyWeightModel -> weightCurve($consumerId);
        } else {

            self::returnMsg(400);
        }

        self::returnMsg(200,$result);
    }

}