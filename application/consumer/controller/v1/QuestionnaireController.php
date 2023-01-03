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
use app\common\service\SendService;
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
use function GuzzleHttp\Promise\is_fulfilled;
use think\Request;

class QuestionnaireController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 营养膳食问卷
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-08-20 17:19:30
     * @name time
     */
    public function ffqQuestionnaire(Request $request)
    {

        $userInfo = $request->userInfo;

        if ($userInfo['register_status'] != 1 || $userInfo['perfect_status'] != 1) {
            self::returnMsg(5001);
        }

        $param = $request->post();

        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId'])) ? $param['deliveryId'] : $userInfo['birthId'];

        list($flag, $result) = (new QuestionnaireService())->operationFfqReport($param, $userInfo, $birthId);
        if ( !$flag) {
            self::returnMsg(4400, [], $result);
        }

        // 发送自定义的消息
        (new SendService())->message($userInfo['id'], 'ffq', $userInfo['pregnancy_state'], []);

        self::returnMsg(200, $result);
    }


    /**
     * 方法描述 获取筛查报告列表
     *
     * @param $request
     * @return array
     * @name time
     * @author   zhd
     * @date 2020-08-26 11:12:30
     */
    public function getScreeningReportList(Request $request)
    {

        $userInfo       = $request->userInfo;
        $page           = $request->get('page', 1);
        $pageSize       = $request->get('pageSize', 15);
        $pregnancyState = $request->get('pregnancyState', Constant::PREGNANCY_STATE[1]);

        $questionnaireModel = new QuestionnaireModel();
        $result             = $questionnaireModel->getScreeningReport($userInfo['id'], $pregnancyState, $page, $pageSize, $userInfo['birthId']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取筛查记录列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-08-26 11:27:30
     * @name time
     */
    public function getScreeningRecordList(Request $request)
    {

        $userInfo       = $request->userInfo;
        $page           = $request->get('page', 1);
        $pageSize       = $request->get('pageSize', 15);
        $pregnancyState = $request->get('pregnancyState', '');      //Constant::PREGNANCY_STATE[1]

        $weiXin = new Weixin();
        $where  = [
            'consumer_id' => $userInfo['id'],
            'delivery_id' => $userInfo['birthId'],
            'is_delete'   => 0,
//            'pregnancy_state' => $pregnancyState,
        ];
        if ($pregnancyState) $where['pregnancy_state'] = $pregnancyState;
        $prefix = '食物频数法（FFQ）记录';
        $result = $weiXin->selectCommon('t_ffq_questionnaire_result', $where, "'{$prefix}' recordName, record_date recordDate, id resultId, operation_token operationToken, state", $page, $pageSize, 'record_date desc, id desc');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取膳食筛查详情
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-08-26 11:27:30
     */
    public function getScreeningRecordInfo(Request $request)
    {

        $userInfo = $request->userInfo;

        $operationToken = $request->get('operationToken', '');
        $type           = $request->get('type', '');
        $birthId        = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        if ($operationToken == '' || $type == '') {
            self::returnMsg(4400);
        }

        $result = [
            'userInfo'    => [
                'realName'           => $userInfo['real_name'],
                // 'age'             => birthday($userInfo['birth_date']),
                'gestationalWeek'    => gestationalWeek($userInfo['last_menstrual']),
                'profession'         => $userInfo['profession'],
                'height'             => round($userInfo['height']),
                'pregnancyWeight'    => round($userInfo['pregnancy_weight']),
                'bmi'                => round(CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancy_weight']), 1),
                'births'             => $userInfo['births'],
                'registrationNumber' => $userInfo['registration_number']
            ],
            'record'      => [],
            'report'      => [],
            'recommended' => [],
        ];
        switch ($type) {
            case 1 :
                $result['record']                  = QuestionnaireService::getScreeningRecordInfo($type, $operationToken, $userInfo['id']);
                $report                            = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $userInfo['id']);
                $result['report']['recordDate']    = $report['recordDate'];
                $result['report']['nutritionFlag'] = $report['nutritionFlag'];
                $reportId                          = $report['id'];
                break;
            case 2 :
                $result['report']                      = QuestionnaireService::getScreeningRecordInfo($type, $operationToken, $userInfo['id']);
                $result['recommended']                 = config('questionnaire.' . $result['report']['duringPregnancy']);
                $result['userInfo']['gestationalWeek'] = $result['report']['currentGestationalWeek'];
                $reportId                              = $result['report']['id'];
                break;
            case 3 :
                $result['record']                      = QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $userInfo['id']);
                $result['report']                      = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $userInfo['id']);
                $result['recommended']                 = config('questionnaire.' . $result['report']['duringPregnancy']);
                $result['userInfo']['gestationalWeek'] = $result['report']['duringPregnancy'];
                $reportId                              = $result['report']['id'];
                break;
        }

        $result['userInfo']['age'] = birthdayAccurate($userInfo['birth_date'], $result['report']['recordDate']);

        // 加入生活方式和运动的数据
        $lifeAndSport        = (new StandardRecordService())->lifeAndSport($reportId, $userInfo['id'], $birthId);
        $result['lifeList']  = $lifeAndSport['life'];
        $result['sportList'] = $lifeAndSport['sport']['sportList'];

        $weiXin = new Weixin();
        $reason = $weiXin->queryCommonOrder('t_log_evaluation_reject',
            ['report_id' => $reportId, 'is_delete' => 0, 'type' => 2, 'consumer_id' => $userInfo['id'], 'delivery_id' => $birthId],
            'reason', 'id desc');

        $result['reason'] = $reason['reason'];

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 ffq打印报告详情
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-11-18 17:15:30
     */
    public function getFfqReportInfo(Request $request)
    {

        $userInfo       = $request->userInfo;
        $operationToken = $request->get('operationToken', '');

        if ($operationToken == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($userInfo['id']);

        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);

        $week = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));

        $ffqRecord = QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $userInfo['id']);
        $ffqInfo   = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $userInfo['id']);

        if ( !$ffqInfo) self::returnMsg(4410, [], '未找到对应的报告信息');

        $result = [
            'userInfo' => [
                'realName'           => $consumerInfo['realName'],
                'age'                => birthdayAccurate($consumerInfo['birthDate'], $ffqInfo['recordDate']),
                'profession'         => $consumerInfo['profession'],
                'height'             => $consumerInfo['height'],
                'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
                'bmi'                => $bmi,
                'registrationNumber' => $consumerInfo['registrationNumber'],
                'groupLabel'         => $ffqInfo['currentGroup'],
                'pregnancy'          => $week,
                'gestationalWeek'    => $ffqInfo['currentGestationalWeek'],
                'births'             => $ffqInfo['currentBirths']
            ],
        ];

        // 1.1 分析ffq
        $resultAndAdvice         = json_decode($ffqInfo['resultAdvice'], TRUE);
        $ffqInfo['resultAdvice'] = '';

        //1.2 孕期快速评估报告
        $recommended = config('questionnaire.' . $ffqInfo['duringPregnancy']);

        $standardRecordService = new StandardRecordService();

        $consumer = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);

        // 1.3 生活方式及身体活动评估报告
        $result['lifeAndSport'] = $standardRecordService->lifeAndSport($ffqInfo['id'], $userInfo['id'], $userInfo['birthId']);

        //3.1 加入体重模块信息
        $consumer->births       = $ffqInfo['currentBirths'];
        $result['weightReport'] = $standardRecordService->weightReport($consumer, $bmi, $ffqInfo['recordDate'], 1, splitWeek($ffqInfo['currentGestationalWeek']));

        //4.1 问卷结果
        $result['reportResult'] = ['ffq' => $ffqRecord];

        //5.1 健康指导建议
        $healthGuide = [];

        //5.2 获取风险评估结果 或 高危因素筛查结果
        $consumerInfo['groupLabel']    = $ffqInfo['currentGroup'];
        $healthGuide['evaluateResult'] = $standardRecordService->resultTxt($consumerInfo, $consumer);

        // 5.3 加入孕期营养建议
        $healthGuide['nutritionAdvice'] = json_decode($ffqInfo['nutritionAdvice'], TRUE);
        $ffqInfo['nutritionAdvice']     = '';

        //5.4 生活方式
        $healthGuide['lifeAdvice'] = json_decode($ffqInfo['lifeAdvice'], TRUE);
        $ffqInfo['lifeAdvice']     = '';

        //5.5 运动方式
        $healthGuide['sportAdvice'] = json_decode($ffqInfo['sportAdvice'], TRUE);
        $ffqInfo['sportAdvice']     = '';

        //5.6 体重管理建议
        $healthGuide['weightAdvice'] = json_decode($ffqInfo['weightAdvice'], TRUE);
        $ffqInfo['weightAdvice']     = '';

        // 5.7 医嘱
        $healthGuide['doctorAdvice'] = $ffqInfo['doctorAdvice'];

        $result['healthGuide'] = $healthGuide;

        $result['quickAssessmentReport'] = ['report' => $ffqInfo, 'resultAndAdvice' => $resultAndAdvice, 'recommended' => $recommended];

        // 为低危组加入食谱数据
        if ($consumerInfo['groupLabel'] != Constant::DISEASE_GROUP) {
            if ($ffqInfo['recipe'] != '' && $ffqInfo['recipeKcal'] == '' && ($ffqInfo['recipeCategory'] == 'system' || $ffqInfo['recipeCategory'] == 'gdm')) {
                list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $ffqInfo['recordDate']);

                (new Weixin())->updateCommon('t_ffq_questionnaire_result', ['id' => $ffqInfo['id']],
                    ['recipe' => json_encode($recipe, JSON_UNESCAPED_UNICODE), 'recipe_kcal' => $kcal]);

                $result['quickAssessmentReport']['recipe'] = $recipe;
                $result['quickAssessmentReport']['kcal']   = $kcal;
            } else {
                $localRecipe                               = json_decode($ffqInfo['recipe'], TRUE);
                $result['quickAssessmentReport']['recipe'] = !empty($localRecipe) && is_array($localRecipe) && isset($localRecipe[0]) ? $localRecipe[0] : $localRecipe;
                $result['quickAssessmentReport']['kcal']   = $ffqInfo['recipeKcal'];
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

        return ['nutrition_type' => $type, 'brand' => $value['brand'], 'time_long' => $value['timeLong'], 'dose' => $value['dose'], 'nutrition_name' => isset($value['nutritionName']) ? $value['nutritionName'] : NULL];
    }
}