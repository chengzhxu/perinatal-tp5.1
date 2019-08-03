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

use app\doctor\model\ConsumerPregnancyWeightModel;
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
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/2 17:19
     */
    public function weightCurve($consumerId) {
        $map = [];
        if (request()->isGet()){

            $consumerPregnancyWeightModel = new ConsumerPregnancyWeightModel();
            $result =  $consumerPregnancyWeightModel -> weightCurve($consumerId);
            $map['weightcurve'] = $result;
            $couveweight = $consumerPregnancyWeightModel -> lastCurveWight($consumerId);
            $gestationAge = $couveweight['gestationAge'];
            $weightChange = $couveweight['weightChange'];

            $bmi = $couveweight['bmi'];
            $array = array();
            $array[0] = $gestationAge;
            $array[1] = $weightChange;
            $array[2] = $bmi;

            $map['bmi'] = $array;
        } else {

            self::returnMsg(400);
        }

        self::returnMsg(200, $map);
    }

    /**
     * 方法描述 : 最后一条体重曲线数据
     *
     * @param $consumerId : 妈妈id
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/3 11:42
     */
    public function weight($consumerId) {
        $consumerPregnancyWeightModel = new ConsumerPregnancyWeightModel();
        $couveweight = $consumerPregnancyWeightModel -> lastCurveWight($consumerId);

        self::returnMsg(200, $couveweight);
    }

    /**
     * 方法描述 : 当前其中提示语信息
     *  不同BMI对应的增重显示
     *   孕前BMI（kg/m2）        孕中晚期的体重增长率(kg/周）        总体体重增长范围（kg）
     *   体重不足   <18.5                 0.44-0.58                       12.5-18
          标准体重  18.5-24.9             0.35-0.50                       11.5-16
            超重	25.0-29.9	          0.23-0.33	                      7-11.5
            肥胖	≥30.0                0.17-0.27	                       5-9
     *
     * @param $bmi
     * @param $gestationAge
     * @param $weightChange
     * @author   rule
     * @datetime 2019/8/3 12:41
     *
     */
    private function dealweightcurve($bmi, $gestationAge, $weightChange) {
        if($bmi < 30) {

        }
        $array = array();
    }
}