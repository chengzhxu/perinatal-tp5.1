<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/20 17:13
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\Send;
use think\Request;

class QuestionnaireController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 营养膳食问卷
     *
     * @author   zhd
     * @date 2020-08-20 17:19:30
     * @name time
     * @param Request $request
     */
    public function ffqQuestionnaire(Request $request)
    {

        $userInfo = $request->userInfo;

        $param = $request->post();

        $lastMenstrual = $param['lastMenstrual'];
        $gestationalWeek = gestationalWeek($lastMenstrual);
        $weekArray = explode(Constant::WEEK_DAY, $gestationalWeek);
        $week = $weekArray[0];

        $status = $week < 29 ? "middle" : "late";

        $result = [
            'consumerId' => $userInfo['id'],
            'lastMenstrual' => $lastMenstrual,
            'recordDate' => date('Y-m-d', time()),
            'duringPregnancy' => $status,
            'oil' => 0,
            'milk' => 0,
            'bean' => 0,
            'nuts' => 0,
            'meatEgg' => 0,
            'leanMeat' => 0,
            'fishShrimp' => 0,
            'egg' => 0,
            'processedMeat' => 0,
            'useAnimalBlood' => 0,
            'vegetables' => 0,
            'pickledVegetables' => 0,
            'useVegetables' => 0,
            'fruit' => 0,
            'cookingOil' => 0,
            'snacks' => 0,
            'drinks' => 0,
        ];

        $config = config('questionnaire.' . $status);

        foreach ($param['answerList'] as $item => $value) {

            switch ($value['serial']) {
                case $value['serial'] <= 10 :
                    // 计算油
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local = $config[$value['serial']];
                    $result['oil'] = $result['oil'] + round($valueLocal * ($local['value1'] / $local['value2']));
                    break;

                case $value['serial'] <= 16 && $value['serial'] >= 11 :
                    // 计算鱼禽蛋肉类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    // 计算瘦畜禽肉
                    if ($value['serial'] == 11 || $value['serial'] == 12) {
                        $result['leanMeat'] = $result['leanMeat'] + $valueLocal;
                    }

                    // 计算鱼虾类
                    if ($value['serial'] == 15) {
                        $result['fishShrimp'] = $result['fishShrimp'] + $valueLocal;
                    }

                    // 计算蛋类
                    if ($value['serial'] == 16) {
                        // 一个鸡蛋为55克
                        $result['egg'] = round($result['egg'] + $valueLocal * 55 * 0.9);
                    }

                    // 计算加工肉类
                    if ($value['serial'] == 13) {
                        $result['processedMeat'] = $result['processedMeat'] + $valueLocal;
                    }

                    // 计算动物血或肝脏频次
                    if ($value['serial'] == 14) {
                        $result['useAnimalBlood'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    }

                    // 计算鱼禽蛋肉类
                    $result['meatEgg'] = round($result['meatEgg'] + $valueLocal);
                    break;

                case $value['serial'] <= 20 && $value['serial'] >= 17 :
                    // 计算奶类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local = $config[$value['serial']];
                    $result['milk'] = $result['milk'] + round($valueLocal * ($local['value1'] / $local['value2']));
                    break;

                case $value['serial'] >= 21 && $value['serial'] <= 24 :
                    // 计算大豆
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local = $config[$value['serial']];
                    $result['bean'] = $result['bean'] + round($valueLocal * ($local['value1'] / $local['value2']));
                    break;

                case $value['serial'] >= 25 && $value['serial'] <= 27 :
                    // 计算蔬菜类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['vegetables'] = $result['vegetables'] + $valueLocal;

                    // 计算腌制蔬菜
                    if ($value['serial'] == 26) {
                        $result['pickledVegetables'] = $result['pickledVegetables'] + $valueLocal;
                    }

                    // 计算海藻类蔬菜频率
                    if ($value['serial'] == 27) {
                        $result['useVegetables'] = $this->exchangForWeek($value['type'], $value['value'], $value['count']);
                    }
                    break;

                case $value['serial'] == 28 :
                    // 计算水果类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['fruit'] = $result['fruit'] + $valueLocal;
                    break;

                case $value['serial'] == 29 :
                    // 计算坚果类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['nuts'] = $result['nuts'] + $valueLocal;
                    break;

                case $value['serial'] == 30 :
                    // 计算食用油
                    $result['cookingOil'] = $value['value'];
                    break;

                case $value['serial'] == 31 :
                    // 零食 频次
                    $result['snacks'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['serial'] == 32 :
                    // 饮料 频次
                    $result['drinks'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['serial'] == 33 :
                    // 其他营养素
                    if (isset($value['list']) && !empty($value['list'])) {
                        foreach ($value['list'] as $i => $v) {
                            $result[$i] = $v;
                        }
                    }
                    break;
            }
        }

        $weiXin = new Weixin();
        $weiXin->insertCommon('t_ffq_questionnaire_result', CommonUtil::camelCaseToLine($result));

        self::returnMsg(200, $result);
    }


    private function exchangForDay($type, $value, $count)
    {
        switch ($type) {
            case 1:
                return $value * $count;
                break;

            case 2:
                return round($value * $count / 7);
                break;

            case 3:
                return round($value * $count / 30);
                break;

            case 4:
                return 0;
                break;
        }
    }

    private function exchangForWeek($type, $value, $count)
    {
        switch ($type) {
            case 1:
                return $value * $count * 7;
                break;

            case 2:
                return round($value * $count);
                break;

            case 3:
                return round($value * $count / 4);
                break;

            case 4:
                return 0;
                break;
        }
    }

}