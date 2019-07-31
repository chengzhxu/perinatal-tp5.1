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

namespace app\doctor\controller\v1;

use app\utils\CalculatUtil;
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
     * 方法描述 : 查询测评问卷
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/7/31 14:32
     *
     */
    public function question($consumerId) {
        // 判断请求的方式
        if (request()->isGet()){

           $result =  model("WxConsumerInfoModel")-> question($consumerId);

           self::returnMsg(200, $result);

        } else {

            self::returnMsg(400);
        }
    }

    /**
     * 方法描述 : 测评信息
     *  根据体重/身高计算曲线数据
     *  并生成测试报告案例
     * @param Request $request
     * @author   rule
     * @datetime 2019/7/31 14:34
     *
     */
    public function edit(Request $request) {
         //更新数后检查 孕前体重和身高是否变化，相同 不处理 曲线数据 , 不同原有的数据
    }

    /**
     * 方法描述
     *
     * @param $bmi
     * @author   rule
     * @datetime 2019/7/31 16:13
     *
     */
    public function getBmi($bmi) {

        $resut = CalculatUtil::curve($bmi);

        self::returnMsg(200, $resut);
    }

}