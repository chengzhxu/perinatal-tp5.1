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
use app\common\service\EventService;
use app\consumer\repo\WxConsumerInfoRepo;
use app\common\model\WxUserInfoModel;
use app\common\service\QuestionnaireService;
use app\common\service\StandardRecordService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\QuestionnaireModel;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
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

        if ($userInfo['register_status'] != 1 || $userInfo['perfect_status'] != 1) {
            self::returnMsg(5001);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $param = $request->post();

        if (isset($param['operationToken']) && $param['operationToken'] != '') {
            $report= QuestionnaireService::getScreeningRecordInfo(2, $param['operationToken'], $userInfo['id']);
            if (empty($report)) {
                self::returnMsg(4400, [], '报告未找到');
            }
        }

        $lastMenstrual = $userInfo['last_menstrual'];
        $week = week($lastMenstrual);

        $status = $week < 29 ? $week < 13 ? "early" : "middle" : "late";

        $gestationalWeek = gestationalWeek($lastMenstrual);

        // 生成标识
        $chars = md5(uniqid(mt_rand(), true).time());

        $result = [
            'consumerId' => $userInfo['id'],
            'lastMenstrual' => $lastMenstrual,
            'recordDate' => date('Y-m-d', time()),
            'currentGestationalWeek' => $gestationalWeek,
            'duringPregnancy' => $status,
            'valleyPotato' => 0,
            'grainsBeans' => 0,
            'potatoClass' => 0,
            'friedNoodles' => 0,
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
            'oil' => 0,
            'snacks' => 0,
            'drinks' => 0,
            'drinksSugarFree' => 0,
            'operationToken' => $chars,
            'currentBirths' => $userInfo['births'],
            'editionRecord' => 1,
        ];

        $config = config('questionnaire.common');
        $weiXin = new Weixin();

        $ffqNutritionRecord = [];

        foreach ($param['answerList'] as $item => $value) {

            switch ($value['questionId']) {
                // 38 为后来需求加的谷薯类 粥类
                case $value['questionId'] <= 10 || $value['questionId'] == 38:
                    // 计算谷薯类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local = $config[$value['questionId']];
                    $result['valleyPotato'] = $result['valleyPotato'] + round($valueLocal * ($local['value1'] / $local['value2']));

                    // 计算全谷物和杂豆
                    if ($value['questionId'] == 7 || $value['questionId'] == 8) {
                        $result['grainsBeans'] = $result['grainsBeans'] + $valueLocal;
                    }

                    // 计算薯类
                    if ($value['questionId'] == 9) {
                        $result['potatoClass'] = $result['potatoClass'] + $valueLocal;
                    }

                    // 计算油炸面食
                    if ($value['questionId'] == 10) {
                        $result['friedNoodles'] = $result['friedNoodles'] + $valueLocal;
                    }
                    break;

                case $value['questionId'] <= 16 && $value['questionId'] >= 11 :
                    // 计算鱼禽蛋肉类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    // 计算瘦畜禽肉
                    if ($value['questionId'] == 11 || $value['questionId'] == 12) {
                        $result['leanMeat'] = $result['leanMeat'] + $valueLocal;
                    }

                    // 计算鱼虾类
                    if ($value['questionId'] == 15) {
                        $result['fishShrimp'] = $result['fishShrimp'] + $valueLocal;
                    }

                    // 计算蛋类
                    if ($value['questionId'] == 16) {
                        // 一个鸡蛋为55克
                        $result['egg'] = round($result['egg'] + $valueLocal * 55);
                    }

                    // 计算加工肉类
                    if ($value['questionId'] == 13) {
                        $result['processedMeat'] = $result['processedMeat'] + $valueLocal;
                    }

                    // 计算动物血或肝脏频次
                    if ($value['questionId'] == 14) {
                        $result['useAnimalBlood'] = $this->exchangForWeek($value['type'], 1, $value['count'], 1);
                    }

                    // 计算鱼禽蛋肉类
                    if ($value['questionId'] == 16) {
                        $result['meatEgg'] = round($result['meatEgg'] + $result['egg']);
                    } else {
                        $result['meatEgg'] = round($result['meatEgg'] + $valueLocal);
                    }
                    break;

                case $value['questionId'] <= 20 && $value['questionId'] >= 17 :
                    // 计算奶类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local = $config[$value['questionId']];
                    $result['milk'] = $result['milk'] + round($valueLocal * ($local['value1'] / $local['value2']));
                    break;

                case $value['questionId'] >= 21 && $value['questionId'] <= 24 :
                    // 计算大豆
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $local = $config[$value['questionId']];
                    $result['bean'] = $result['bean'] + round($valueLocal * ($local['value1'] / $local['value2']));
                    break;

                case $value['questionId'] >= 25 && $value['questionId'] <= 27 :
                    // 计算蔬菜类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['vegetables'] = $result['vegetables'] + $valueLocal;

                    // 计算腌制蔬菜
                    if ($value['questionId'] == 26) {
                        $result['pickledVegetables'] = $result['pickledVegetables'] + $valueLocal;
                    }

                    // 计算海藻类蔬菜频率
                    if ($value['questionId'] == 27) {
                        $result['useVegetables'] = $this->exchangForWeek($value['type'], 1, $value['count'], 1);
                    }
                    break;

                case $value['questionId'] == 28 :
                    // 计算水果类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['fruit'] = $result['fruit'] + $valueLocal;
                    break;

                case $value['questionId'] == 29 :
                    // 计算坚果类
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['nuts'] = $result['nuts'] + $valueLocal;
                    break;

                case $value['questionId'] == 30 :
                    // 计算食用油
                    $result['oil'] = $value['value'];
                    break;

                case $value['questionId'] == 31 :
                    // 零食 频次
                    $result['snacks'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['questionId'] == 32 :
                    // 有糖饮料 频次
                    $result['drinks'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['questionId'] == 39 :
                    // 无糖饮料 频次
                    $result['drinksSugarFree'] = $this->exchangForWeek($value['type'], 1, $value['count']);
                    break;

                case $value['questionId'] == 33 :
                    // 叶酸
                    $result['folicAcid'] = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(1, $value);
                    break;
                case $value['questionId'] == 34 :
                    // 钙剂
                    $result['ca'] = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(2, $value);
                    break;
                case $value['questionId'] == 35 :
                    // 铁剂
                    $result['fe'] = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(3, $value);
                    break;
                case $value['questionId'] == 36 :
                    // 复合营养剂
                    $result['multivitamin'] = 1;
                    $ffqNutritionRecord[] = $this->ffqNutrition(4, $value);
                    break;
                case $value['questionId'] == 37 :
                    // 其他营养剂
                    $result['otherNutrition'] = 1;
                    $result['otherRemark'] = $value['nutritionName'];
                    $ffqNutritionRecord[] = $this->ffqNutrition(5, $value);
                    break;

                case $value['questionId'] == 40 :
                    // 肥肉食用习惯
                    $result['fatMeat'] = $value['type'];
                    break;

                case $value['questionId'] == 41 :
                    // 包子
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['valleyPotato'] = $result['valleyPotato'] + round($valueLocal * 2 / 3);
                    $result['meatEgg'] = $result['meatEgg'] + round($valueLocal / 3);
                    break;

                case $value['questionId'] == 42 :
                    // 包子
                    $valueLocal = $this->exchangForDay($value['type'], $value['value'], $value['count']);
                    $result['valleyPotato'] = $result['valleyPotato'] + round($valueLocal * 2 / 5);
                    $result['meatEgg'] = $result['meatEgg'] + round($valueLocal * 3 / 5);
                    break;
            }

            $weiXin->insertCommon('t_ffq_questionnaire_answer', ['consumer_id' => $userInfo['id'], 'operation_token' => $chars, 'question_id' => $value['questionId'], 'use_count' => $value['count'], 'use_type' => isset($value['type']) ? $value['type'] : '', 'per_use' => $value['value']]);
        }

        if (isset($param['operationToken']) && $param['operationToken'] != '') {

            // 删除ffq营养剂量记录表信息
            $weiXin->updateCommon('t_ffq_nutrition_record', ['report_id' => $report['id'], 'is_delete' => 0], ['is_delete' => 1]);

            // 删除运动和生活方式的记录
            $weiXin->updateCommon('t_standard_record', ['operation_token' => $param['operationToken'], 'is_delete' => 0], ['is_delete' => 1]);

            $weiXin->updateCommon('t_standard_record_info', ['operation_token' => $param['operationToken'], 'is_delete' => 0], ['is_delete' => 1]);

            $result['state'] = 1;
            $weiXin->updateCommon('t_ffq_questionnaire_result', ['id' => $param['reportId'], 'is_delete' => 0], CommonUtil::camelCaseToLine($result));
            $reportId = $param['reportId'];
        } else {
            $reportId = $weiXin->insertCommon('t_ffq_questionnaire_result', CommonUtil::camelCaseToLine($result));
        }

        $endGestationalWeek = getGestationalWeek($userInfo['last_menstrual'], date('Y-m-d', time()));

        // 添加当前体重信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);
        (new WeightService)->day($consumer, date('Y-m-d'), $param['nowWeight']);

        if (!empty($ffqNutritionRecord)) {
            foreach ($ffqNutritionRecord as $item => $value) {
                $ffqNutritionRecord[$item]['report_id'] = $reportId;
            }

            $weiXin->insertAllCommon('t_ffq_nutrition_record', $ffqNutritionRecord);
        }

        $uuid = uuid();
        // 加入生活方式的记录
        if (isset($param['lifeList']) && $param['lifeList'] != null) {
            StandardRecordService::standardRecord($param['lifeList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', $reportId, 1, 1, $uuid);
        }

        // 加入运动方式的记录
        if (isset($param['sportList']) && $param['sportList'] != null) {
            StandardRecordService::standardRecord($param['sportList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', $reportId, 2, 1, $uuid, $userInfo['group_label']);
        }

        // 发送自定义的消息
        (new EventService())->sendEvent('send_custom_message', ['consumerId' => $userInfo['id'], 'openId' => $userInfo['openid'], 'event' => 'ffq']);

        self::returnMsg(200, $result);
    }


    /**
     * 方法描述 获取筛查报告列表
     *
     * @author   zhd
     * @date 2020-08-26 11:12:30
     * @param $request
     * @return array
     * @name time
     */
    public function getScreeningReportList(Request $request)
    {

        $userInfo = $request->userInfo;
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $questionnaireModel = new QuestionnaireModel();
        $result = $questionnaireModel->getScreeningReport($userInfo['id'], $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取筛查记录列表
     *
     * @author   zhd
     * @date 2020-08-26 11:27:30
     * @name time
     * @param Request $request
     */
    public function getScreeningRecordList(Request $request)
    {

        $userInfo = $request->userInfo;
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $where = [
            'consumer_id' => $userInfo['id'],
            'is_delete'   => 0,
        ];
        $prefix = '食物频数法（FFQ）记录';
        $result = $weiXin->selectCommon('t_ffq_questionnaire_result', $where, "'{$prefix}' recordName, record_date recordDate, id resultId, operation_token operationToken, state", $page, $pageSize, 'record_date desc, id desc');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取膳食筛查详情
     *
     * @author   zhd
     * @date 2020-08-26 11:27:30
     * @param $request
     * @name time
     */
    public function getScreeningRecordInfo(Request $request)
    {

        $userInfo = $request->userInfo;

        $operationToken = $request->get('operationToken', '');
        $type = $request->get('type', '');

        if ($operationToken == '' || $type == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $result = [
            'userInfo' => [
                'realName'        => $userInfo['real_name'],
                // 'age'             => birthday($userInfo['birth_date']),
                'gestationalWeek' => gestationalWeek($userInfo['last_menstrual']),
                'profession'      => $userInfo['profession'],
                'height'          => round($userInfo['height']),
                'pregnancyWeight' => round($userInfo['pregnancy_weight']),
                'bmi'             => round(CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancy_weight']), 1),
                'births'          => $userInfo['births'],
                'registrationNumber' => $userInfo['registration_number']
            ],
            'record' => [],
            'report' => [],
            'recommended' => [],
        ];
        switch ($type) {
            case 1 :
                $result['record'] = QuestionnaireService::getScreeningRecordInfo($type, $operationToken, $userInfo['id']);
                $report = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $userInfo['id']);
                $result['report']['recordDate'] = $report['recordDate'];
                $result['report']['nutritionFlag'] = $report['nutritionFlag'];
                break;
            case 2 :
                $result['report'] = QuestionnaireService::getScreeningRecordInfo($type, $operationToken, $userInfo['id']);
                $result['recommended'] = config('questionnaire.' . $result['report']['duringPregnancy']);
                $result['userInfo']['gestationalWeek'] = $result['report']['currentGestationalWeek'];
                break;
            case 3 :
                $result['record'] = QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $userInfo['id']);
                $result['report'] = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $userInfo['id']);
                $result['recommended'] = config('questionnaire.' . $result['report']['duringPregnancy']);
                $result['userInfo']['gestationalWeek'] = $result['report']['duringPregnancy'];
                break;
        }

        $result['userInfo']['age'] = birthdayAccurate($userInfo['birth_date'], $result['report']['recordDate']);

        // 加入生活方式和运动的数据
        $bloodSugarModel = new BloodSugarModel();
        $id = (new Weixin())->queryCommon('t_ffq_questionnaire_result', ['operation_token' => $operationToken], 'id');
        $standard = $bloodSugarModel->selectCommon('t_standard_record_info',
            [
                'report_id' => $id['id'],
                'is_delete' => 0,
                'consumer_id' => $userInfo['id']
            ],
        'record_type recordType, question_code code, answer'
        );

        if (empty($standard)) {
            $result['lifeList'] = [];
            $result['sportList'] = [];
        } else {
            foreach ($standard as $item => $value) {

                if ($value['recordType'] == 1) {
                    $result['lifeList'][] = $value;
                }

                if ($value['recordType'] == 2) {
                    $result['sportList'][] = $value;
                }
            }
        }


        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 ffq打印报告详情
     *
     * @author   zhd
     * @date 2020-11-18 17:15:30
     * @param
     * @name time
     */
    public function getFfqReportInfo(Request $request)
    {

        $userInfo = $request->userInfo;
        $operationToken = $request->get('operationToken', '');

        if ($operationToken == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($userInfo['id']);

        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);

        $week = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));

        $ffqRecord = QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $userInfo['id']);
        $ffqInfo = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $userInfo['id']);

        $result = [
            'userInfo' => [
                'realName' => $consumerInfo['realName'],
                'age'      => birthdayAccurate($consumerInfo['birthDate'], $ffqInfo['recordDate']),
                'profession'      => $consumerInfo['profession'],
                'height'          => round($consumerInfo['height']),
                'pregnancyWeight' => round($consumerInfo['pregnancyWeight']),
                'bmi'             => $bmi,
                'registrationNumber' => $consumerInfo['registrationNumber'],
                'groupLabel' => $ffqInfo['currentGroup'],
                'pregnancy' => $week,
                'gestationalWeek' => $ffqInfo['currentGestationalWeek'],
                'births' => $ffqInfo['currentBirths']
            ],
        ];

        // 1.1 分析ffq
        $resultAndAdvice = json_decode($ffqInfo['resultAdvice'], true);
        $ffqInfo['resultAdvice'] = '';

        //1.2 孕期快速评估报告
        $recommended = config('questionnaire.' . $ffqInfo['duringPregnancy']);

        $standardRecordService = new StandardRecordService();

        $consumer = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);

        // 1.3 生活方式及身体活动评估报告
        $result['lifeAndSport'] = $standardRecordService->lifeAndSport($ffqInfo['id'], $userInfo['id']);

        //3.1 加入体重模块信息
        $result['weightReport'] = $standardRecordService->weightReport($consumer, $bmi, $ffqInfo['recordDate'], 1);

        //4.1 问卷结果
        $result['reportResult'] = ['ffq' => $ffqRecord];

        //5.1 健康指导建议
        $healthGuide = [];

        //5.2 获取风险评估结果 或 高危因素筛查结果
        $consumerInfo['groupLabel'] = $ffqInfo['currentGroup'];
        $healthGuide['evaluateResult'] = $standardRecordService->resultTxt($consumerInfo, $consumer);

        // 5.3 加入孕期营养建议
        $healthGuide['nutritionAdvice'] = json_decode($ffqInfo['nutritionAdvice'], true);
        $ffqInfo['nutritionAdvice'] = '';

        //5.4 生活方式
        $healthGuide['lifeAdvice'] = json_decode($ffqInfo['lifeAdvice'], true);
        $ffqInfo['lifeAdvice'] = '';

        //5.5 运动方式
        $healthGuide['sportAdvice'] = json_decode($ffqInfo['sportAdvice'], true);
        $ffqInfo['sportAdvice'] = '';

        //5.6 体重管理建议
        $healthGuide['weightAdvice'] = json_decode($ffqInfo['weightAdvice'], true);
        $ffqInfo['weightAdvice'] = '';

        // 5.7 医嘱
        $healthGuide['doctorAdvice'] = $ffqInfo['doctorAdvice'];

        $result['healthGuide'] = $healthGuide;

        $result['quickAssessmentReport'] = ['report' => $ffqInfo, 'resultAndAdvice' => $resultAndAdvice, 'recommended' => $recommended];

        // 为低危组加入食谱数据
        if ($consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP) {
            if ($ffqInfo['recipe'] != '' && $ffqInfo['recipeKcal'] == '') {
                list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $ffqInfo['recordDate']);
                (new Weixin())->updateCommon('t_ffq_questionnaire_result', ['id' => $ffqInfo['id']],
                    ['recipe' => json_encode($recipe, JSON_UNESCAPED_UNICODE), 'recipe_kcal' => $kcal]);

                $result['quickAssessmentReport']['recipe'] = $recipe;
                $result['quickAssessmentReport']['kcal'] = $kcal;
            } else {
                $result['quickAssessmentReport']['recipe'] = json_decode($ffqInfo['recipe'], true);
                $result['quickAssessmentReport']['kcal'] = $ffqInfo['recipeKcal'];
            }
        }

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

    private function exchangForWeek($type, $value, $count, $f = 0)
    {
        switch ($type) {
            case 1:
                return $value * $count * 7;
                break;

            case 2:
                return round($value * $count, $f);
                break;

            case 3:
                return round($value * $count / 4, $f);
                break;

            case 4:
                return 0;
                break;
        }
    }

    private function ffqNutrition($type, $value)
    {

        return ['nutrition_type' => $type, 'brand' => $value['brand'], 'time_long' => $value['timeLong'], 'dose' => $value['dose'], 'nutrition_name' => isset($value['nutritionName']) ? $value['nutritionName'] : null];
    }
}