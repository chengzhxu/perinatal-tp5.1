<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/26 15:02
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\service\DoctorOperationService;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\QuestionnaireService;
use app\common\service\ReportAnalyzeService;
use app\common\service\SignService;
use app\common\service\StandardRecordService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\QuestionnaireModel;
use app\consumer\service\BirthService;
use app\consumer\service\ReportCollectService;
use app\doctor\repo\WxConsumerInfoRepo;
use app\doctor\model\InterventionModel;
use app\doctor\model\StudioModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

class QuestionnaireController extends UserInfoController
{

    /**
     * 方法描述 获取筛查报告列表
     *
     * @param $request
     * @return array
     * @name time
     * @author   zhd
     * @date 2020-08-26 11:12:30
     */
    public function getScreeningReportListDoctor(Request $request)
    {
        $consumerId     = $request->get('consumerId', '');
        $pregnancyState = $request->get('pregnancyState', Constant::PREGNANCY_STATE[1]);

        // 0:未处理报告 1:已处理报告
        $type = $request->get('type', '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $page     = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);
        $birthId  = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $prefix      = '膳食筛查问卷（FFQ）记录';
        $studioModel = new StudioModel();

        $where = [
            'result.state'           => 1,
            'result.pregnancy_state' => $pregnancyState
        ];
        if ($type != '') {
            $where['result.is_save'] = $type;
        }

        $result = $studioModel->getScreeningReportList($consumerId, $prefix, $where, $page, $pageSize, $birthId);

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
    public function getScreeningRecordInfoDoctor(Request $request)
    {
        $operationToken = $request->get('operationToken', '');
        $consumerId     = $request->get('consumerId', '');
        $birthId        = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if ($operationToken == '' || $consumerId == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);

        $weiXin   = new Weixin();
        $hospital = $weiXin->queryCommon('t_hospital', ['id' => $this->userInfo['hospital_id']], 'name');

        $result = [
            'userInfo' => [
                'realName'           => $consumerInfo['realName'],
                // 'age'      => birthday($consumerInfo['birthDate']),
                //'gestationalWeek' => gestationalWeek($consumerInfo['lastMenstrual']),
                'profession'         => $consumerInfo['profession'],
                'height'             => $consumerInfo['height'],
                'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
                'bmi'                => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1),
                'outpatientName'     => $this->userInfo['outpatientName'],
                'hospitalName'       => $hospital['name'],
                'births'             => $consumerInfo['births'],
                'registrationNumber' => $consumerInfo['registrationNumber']
            ],
            'record'   => QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $consumerId),
            'report'   => QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $consumerId),
        ];

        $result['userInfo']['gestationalWeek'] = $result['report']['currentGestationalWeek'];
        $result['userInfo']['age']             = birthdayAccurate($consumerInfo['birthDate'], $result['report']['recordDate']);

        $result['recommended'] = config('questionnaire.' . $result['report']['duringPregnancy']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 保存医生医嘱 并 修改保存状态
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-08-26 15:17:30
     * @name time
     */
    public function saveQuestionnaireInfo(Request $request)
    {

        $param = $request->put();

        if ($param['consumerId'] == NULL || $param['operationToken'] == NULL) {
            self::returnMsg(4400);
        }

        $intervention = new InterventionModel();
        $consumerInfo = $intervention->selectConsumerInfo($param['consumerId']);
        if (empty($consumerInfo) || $consumerInfo == NULL) {
            self::returnMsg(5601);
        }
        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);

        $weiXin        = new Weixin();
        $questionnaire = $weiXin->queryCommon('t_ffq_questionnaire_result',
            [
                'operation_token' => $param['operationToken'],
                'consumer_id'     => $param['consumerId'],
                'delivery_id'     => $birthId,
                'is_delete'       => 0,
            ], '*');

        if ( !empty($questionnaire)) {
            // $param['type'] == 1 保存

            if ($questionnaire['is_save'] == 0) {
                $data['is_save']       = 1;
                $data['doctor_advice'] = $param['doctorAdvice'];

                if ( !empty($param['nutritionAdvice'])) {
                    $list = [];
                    foreach ($param['nutritionAdvice'] as $item => $value) {
                        if ($value != '') {
                            array_push($list, $value);
                        }
                    }

                    $param['nutritionAdvice'] = $list;
                }

                $data['current_group'] = $consumerInfo['groupLabel'];
                if (isset($param['resultAndAdvice'])) {
                    $data['result_advice'] = json_encode($param['resultAndAdvice'], JSON_UNESCAPED_UNICODE);
                }
                if (isset($param['nutritionAdvice'])) {
                    $data['nutrition_advice'] = json_encode($param['nutritionAdvice'], JSON_UNESCAPED_UNICODE);
                }
                if (isset($param['lifeAdvice'])) {
                    $data['life_advice'] = json_encode($param['lifeAdvice'], JSON_UNESCAPED_UNICODE);
                }
                if (isset($param['sportAdvice'])) {
                    $data['sport_advice'] = json_encode($param['sportAdvice'], JSON_UNESCAPED_UNICODE);
                }
                if (isset($param['weightAdvice'])) {
                    $data['weight_advice'] = json_encode($param['weightAdvice'], JSON_UNESCAPED_UNICODE);
                }
                if (isset($param['recipe'])) {
                    if (is_array($param['recipe']) && isset($param['recipe'][0])) {
                        $data['recipe'] = json_encode($param['recipe'][0], JSON_UNESCAPED_UNICODE);
                    } else {
                        $data['recipe'] = json_encode($param['recipe'], JSON_UNESCAPED_UNICODE);
                    }
                }
                if (isset($param['kcal']) && $param['kcal'] != '') {
                    $data['recipe_kcal'] = $param['kcal'];
                }

                if (isset($param['isHiddenRecipe'])) {
                    $data['is_hidden_recipe'] = $param['isHiddenRecipe'];
                }

                if (isset($param['recipeCategory'])) {
                    $data['recipe_category'] = $param['recipeCategory'];
                }

                $data['saver'] = $this->userInfo['id'];

                // 设置保存时孕周
                $data['current_gestational_week'] = gestationalWeek($consumerInfo['lastMenstrual']);

                // 设置保存时胎数
                $data['current_births'] = $consumerInfo['births'];

                // 设置保存时孕期
                $week                     = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
                $status                   = $week == 'mid' ? 'middle' : $week;
                $data['during_pregnancy'] = $status;
            }

            // 保存并打印
            if ($param['type'] == 2) {
                $data['is_print'] = 1;
                $data['is_save']  = 1;
                $data['saver']    = $this->userInfo['id'];
                $weiXin->insertCommon('t_log_print',
                    [
                        'consumer_id' => $param['consumerId'],
                        'delivery_id' => $birthId,
                        'doctor_id'   => $this->userInfo['id'],
                        'report_type' => Constant::DIETARY,
                        'report_id'   => $questionnaire['id'],
                    ]);
            }

            // 保存并发送
            if ($param['type'] == 3) {
                $data['is_send'] = 1;
                $data['is_save'] = 1;
                $data['saver']   = $this->userInfo['id'];
                $data['sender']  = $this->userInfo['id'];
                $array           = [
                    'first'    => CommonUtil::hideFirstWord($consumerInfo['realName']) . "的孕期营养评估报告已生成",
                    'keyword1' => $this->userInfo['hospitalName'],
                    'keyword2' => '食物频数法调查报告',
                    'keyword3' => $this->userInfo['outpatientName'] . '医生',
                    'keyword4' => date('Y-m-d H:i', time()),
                ];
                $send            = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::DIETARY_TEMPLATE, $param['consumerId'], sprintf(Constant::NUTRITION_URL, $questionnaire['operation_token']));

                $signType = $consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0] ? 2 : 5;

                if ( !empty($send) && $send['messageId'] != '') {
                    $signService = new SignService();
                    $signService->operationSign($param['consumerId'], $questionnaire['id'], $signType, 0, $send['messageId']);
                }
            }

            $report = $weiXin->queryCommon('t_ffq_questionnaire_result',
                [
                    'operation_token' => $param['operationToken'],
                    'consumer_id'     => $param['consumerId'],
                    'delivery_id'     => $birthId,
                    'is_delete'       => 0,
                ], 'id');
            if ($report && $data) {
                $weiXin->updateCommon('t_ffq_questionnaire_result', ['id' => $report['id']], $data);

                $syncParams = [];
                $exParams   = [];
                if (isset($data['is_send'])) $syncParams['isSend'] = $data['is_send'];
                if (isset($data['is_print'])) $syncParams['isPrint'] = $data['is_print'];
                if (isset($data['is_save'])) $syncParams['isSave'] = $data['is_save'];
                if (isset($data['sender'])) $syncParams['sender'] = $data['sender'];
                if (isset($data['saver'])) $exParams['saver'] = $data['saver'];
                (new ReportCollectService())->syncReport($param['consumerId'], $report['id'], 'ffq', $syncParams, $exParams);
            }

            (new ReportAnalyzeService())->have($param['consumerId'], $consumerInfo['pregnancyState'], 'ffq', $questionnaire['id']);

            DoctorOperationService::doctorOperation(
                $consumerInfo,
                $this->userInfo['id'],
                'ffq',
                Constant::INSTRUCT_TYPE[$consumerInfo['pregnancyState']]['ffq'],
                $this->userInfo['relOutpatientId'],
                1);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 获取营养筛查列表
     *
     * @param  $request
     * @name time
     * @return array
     * @author   zhd
     * @date 2020-08-27 14:13:30
     */
    public function getNutritionalScreeningList(Request $request)
    {

        $page     = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 15);
        $search   = $request->get("search", '');

        $startTime = $request->get("startTime", '');
        $endTime   = $request->get("endTime", '');

        $questionnaireModel = new \app\doctor\model\QuestionnaireModel();

        $where = [];
        $str   = '1 = 1';
        if ($search != '') {
            $str = 'consumerInfo.real_name like "%' . $search . '%" or consumerInfo.registration_number like "%' . $search . '%"';
        }

        if ($startTime != '') {
            $where[] = ['result.create_time', '>=', $startTime];
        }

        if ($endTime != '') {
            $where[] = ['result.create_time', '<=', $endTime];
        }

        $result      = $questionnaireModel->getNutritionalScreeningList($this->userInfo['relOutpatientId'], $where, $str, $page, $pageSize);
        $resultArray = $result->toArray();
        if ( !empty($resultArray['data'])) {
            foreach ($resultArray['data'] as $item => $value) {
                $resultArray['data'][$item]['age']             = birthday($value['birthDate']);
                $resultArray['data'][$item]['gestationalWeek'] = gestationalWeek($value['lastMenstrual']);
                $resultArray['data'][$item]['bmi']             = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $resultArray['total']), 'data' => $resultArray['data']]);
    }

    /**
     * 方法描述 ffq和24小时孕妇列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-11-27 17:37:30
     */
    public function getFfqAndAccurateList(Request $request)
    {

        $page     = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 15);
        $search   = $request->get("search", '');

        $startTime = $request->get("startTime", '');
        $endTime   = $request->get("endTime", '');

        $questionnaireModel = new \app\doctor\model\QuestionnaireModel();

        $where = [
            'attention.attention_source'   => $this->userInfo['relOutpatientId'],
            'attention.source_type'        => 3,
            'attention.is_delete'          => 0,
            'consumerInfo.pregnancy_state' => Constant::PREGNANCY_STATE[1]
        ];

        $str = '1 = 1';
        if ($search != '') {
            $str = 'consumerInfo.real_name like "%' . $search . '%" or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $startTimeStr = '1 = 1';
        if ($startTime != '') {
            $startTimeStr = 'result.create_time >= ' . "'$startTime'" . ' or accurate.operate_time >= ' . "'$startTime'";
        }

        $endTimeStr = '1 = 1';
        if ($endTime != '') {
            $endTimeStr = 'result.create_time <= ' . "'$endTime'" . ' or accurate.operate_time <= ' . "'$endTime'";
        }

        $result = $questionnaireModel->getFfqAndAccurateList($where, $page, $pageSize, $startTimeStr, $endTimeStr, $str);
        $total  = $questionnaireModel->countFfqAndAccurateList($where, $startTimeStr, $endTimeStr, $str);

        if ( !empty($result)) {
            $birthService = new BirthService();
            $model        = new Weixin();
            foreach ($result as $item => $value) {
                $result[$item]['age']             = birthday($value['birthDate']);
                $result[$item]['gestationalWeek'] = gestationalWeek($value['lastMenstrual']);
                $result[$item]['bmi']             = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);

                $birthService->initConsumerBirth($value['consumerId'], $value['pregnancyState'], $value['lastMenstrual'], $model);
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $total['countNum']), 'data' => $result]);
    }

    /**
     * 方法描述 ffq打印报告详情
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-11-18 17:15:30
     */
    public function ffqReportInfo(Request $request)
    {

        $operationToken = $request->get('operationToken', '');
        $consumerId     = $request->get('consumerId', '');
        $deliveryId     = $request->get('deliveryId', '');
        if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);

        if ($operationToken == '' || $consumerId == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($consumerId);

        $weiXin   = new Weixin();
        $hospital = $weiXin->queryCommon('t_hospital', ['id' => $this->userInfo['hospital_id']], 'name');

        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);

        $result = [
            'userInfo' => [
                'realName'           => $consumerInfo['realName'],
                // 'age'      => birthday($consumerInfo['birthDate']),
                'profession'         => $consumerInfo['profession'],
                'height'             => $consumerInfo['height'],
                'pregnancyWeight'    => $consumerInfo['pregnancyWeight'],
                'bmi'                => $bmi,
                'outpatientName'     => $this->userInfo['outpatientName'],
                'hospitalName'       => $hospital['name'],
                'registrationNumber' => $consumerInfo['registrationNumber'],
                'groupLabel'         => $consumerInfo['groupLabel'],
            ],
        ];

        $ffqRecord                    = QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $consumerId);
        $ffqInfo                      = QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $consumerId);
        $result['userInfo']['births'] = $ffqInfo['isSave'] == 1 ? $ffqInfo['currentBirths'] : $consumerInfo['births'];
        $result['userInfo']['age']    = birthdayAccurate($consumerInfo['birthDate'], $ffqInfo['recordDate']);

        // 计算报告的孕周
        $week            = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()), splitWeek($ffqInfo['currentGestationalWeek']));
        $status          = $week == 'mid' ? 'middle' : $week;
        $gestationalWeek = $ffqInfo['currentGestationalWeek'] == '' ? gestationalWeek($consumerInfo['lastMenstrual']) : $ffqInfo['currentGestationalWeek'];

        // 加入孕周和孕期
        $result['userInfo']['gestationalWeek'] = $gestationalWeek;
        $ffqInfo['currentGestationalWeek']     = $gestationalWeek;
        $ffqInfo['duringPregnancy']            = $status;

        if ($ffqInfo['isSave'] == 1) {
            $result['userInfo']['groupLabel'] = $ffqInfo['currentGroup'];
        }

        //1.1 分析ffq
        if ($ffqInfo['isSave'] == 1) {
            $resultAndAdvice         = json_decode($ffqInfo['resultAdvice'], TRUE);
            $ffqInfo['resultAdvice'] = '';
        } else {
            $resultAndAdvice = (new QuestionnaireService())->ffqResultAndAdvice($ffqInfo);
        }

        //1.2 孕期快速评估报告
        $recommended = config('questionnaire.' . $ffqInfo['duringPregnancy']);

        //2.1 生活方式及身体活动评估报告
        $standardRecordService = new StandardRecordService();

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        // 2.3
        $result['lifeAndSport'] = $standardRecordService->lifeAndSport($ffqInfo['id'], $consumerId);

        //3.1 加入体重模块信息
        $consumer->births       = $ffqInfo['isSave'] == 1 ? $ffqInfo['currentBirths'] : $consumerInfo['births'];
        $result['weightReport'] = $standardRecordService->weightReport($consumer, $bmi, $ffqInfo['recordDate'], 1, splitWeek($ffqInfo['currentGestationalWeek']), $deliveryId);

        //4.1 问卷结果
        $result['reportResult'] = [
            'ffq' => $ffqRecord,
        ];

        //5.1 健康指导建议
        $healthGuide = [];

        // 获取风险评估结果 或 高危因素筛查结果
        if ($ffqInfo['currentGroup'] != NULL) {
            $consumerInfo['groupLabel'] = $ffqInfo['currentGroup'];
        }
        $healthGuide['evaluateResult'] = $standardRecordService->resultTxt($consumerInfo, $consumer);

        //5.3 营养与膳食记录
        // $healthGuide['resultAndAdvice'] = $resultAndAdvice;

        // 5.4 加入孕期营养建议
        if ($ffqInfo['isSave'] == 1) {
            $healthGuide['nutritionAdvice'] = json_decode($ffqInfo['nutritionAdvice'], TRUE);
            $ffqInfo['nutritionAdvice']     = '';
        } else {

            $key                            = $week == 'early' ? 'early' : 'midAndLate';
            $healthGuide['nutritionAdvice'] = config('nutrition.nutrition')[$key];
        }

        // 5.5 加入运动/身体活动建议

        // 5.5.1 生活方式
        if ($ffqInfo['isSave'] == 1) {
            $healthGuide['lifeAdvice'] = json_decode($ffqInfo['lifeAdvice'], TRUE);
            $ffqInfo['lifeAdvice']     = '';
        } else {
            $lifeAdvice                = $standardRecordService->getStandardInfoResult($ffqInfo['id'], $consumerId, 1);
            $healthGuide['lifeAdvice'] = $lifeAdvice;
        }

        // 5.5.2 运动方式
        if ($ffqInfo['isSave'] == 1) {
            $healthGuide['sportAdvice'] = json_decode($ffqInfo['sportAdvice'], TRUE);
            $ffqInfo['sportAdvice']     = '';
        } else {
            $sportAdvice = StandardRecordService::conclusion($result['lifeAndSport']['sport']['sportList'], $week == 'early' ? 'early' : 'middleLate', $consumerId, $consumerInfo['groupLabel']);
            if ( !empty($sportAdvice)) {
                if ($sportAdvice['conclusion'] == Constant::STANDARD_COMPLETE) {
                    $reach = 1;
                }
                if ($sportAdvice['conclusion'] == Constant::STANDARD_NOT_COMPLETE) {
                    $reach = 2;
                }
                $healthGuide['sportAdvice']               = ['advice' => $sportAdvice, 'reach' => $reach, 'pregnancy' => $week == 'early' ? 'early' : 'middleLate', 'conclusion' => $sportAdvice['conclusion']];
                $result['lifeAndSport']['sport']['reach'] = $reach;
            }
        }

        // 5.6 体重管理建议
        if ($ffqInfo['isSave'] == 1) {
            $healthGuide['weightAdvice'] = json_decode($ffqInfo['weightAdvice'], TRUE);
            $ffqInfo['weightAdvice']     = '';
        } else {
            $healthGuide['weightAdvice'] = $result['weightReport']['message'];
        }

        if ($ffqInfo['isSave'] == 1) {
            $healthGuide['doctorAdvice'] = $ffqInfo['doctorAdvice'];
        } else {
            $healthGuide['doctorAdvice'] = '';
        }
        $result['healthGuide'] = $healthGuide;

        $result['quickAssessmentReport'] = ['report' => $ffqInfo, 'resultAndAdvice' => $resultAndAdvice, 'recommended' => $recommended, 'recipe' => []];

        // 为低危组加入食谱数据
        if ($consumerInfo['groupLabel'] != Constant::DISEASE_GROUP) {
            if ($ffqInfo['isSave'] == 1) {

                if ($ffqInfo['recipe'] != '' && $ffqInfo['recipeKcal'] == '' && ($ffqInfo['recipeCategory'] == 'system' || $ffqInfo['recipeCategory'] == 'gdm')) {
                    list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $ffqInfo['recordDate']);

                    $weiXin->updateCommon('t_ffq_questionnaire_result', ['id' => $ffqInfo['id']],
                        ['recipe' => json_encode($recipe, JSON_UNESCAPED_UNICODE), 'recipe_kcal' => $kcal]);

                    $result['quickAssessmentReport']['recipe'] = $recipe;
                    $result['quickAssessmentReport']['kcal']   = $kcal;
                } else {
                    $localRecipe                               = json_decode($ffqInfo['recipe'], TRUE);
                    $result['quickAssessmentReport']['recipe'] = !empty($localRecipe) && is_array($localRecipe) && isset($localRecipe[0]) ? $localRecipe[0] : $localRecipe;
                    $result['quickAssessmentReport']['kcal']   = $ffqInfo['recipeKcal'];
                }
            } else {

                list($recipe, $kcal) = (new QuestionnaireService())->getKcalRecipe($consumerInfo['height'], $bmi, $consumerInfo['lastMenstrual'], $ffqInfo['recordDate']);
                $result['quickAssessmentReport']['recipe'] = $recipe;
                $result['quickAssessmentReport']['kcal']   = $kcal;
            }
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 ffq驳回
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-02-23 14:44:30
     * @name time
     */
    public function ffqRejected(Request $request)
    {

        $operationToken = $request->put('operationToken', '');
        $reason         = $request->put('reason', '');

        if ($operationToken == '' || $reason == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $ffq    = $weiXin->queryCommon('t_ffq_questionnaire_result', ['operation_token' => $operationToken, 'is_delete' => 0], 'id, state, consumer_id consumerId, pregnancy_state pregnancyState');

        if (empty($ffq)) {
            self::returnMsg(4400, [], 'ffq问卷信息为空');
        }

        if ($ffq['state'] == 2) {
            self::returnMsg(4400, [], '问卷已被驳回，请勿重复操作');
        }

        $interventionModel = new InterventionModel();
        $consumerInfo      = $interventionModel->selectConsumerInfo($ffq['consumerId']);
        $birthId           = $request->put('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($ffq['consumerId']);

        if (empty($consumerInfo)) {
            self::returnMsg(6601);
        }

        // 将该报告修改为驳回状态
        $weiXin->updateCommon('t_ffq_questionnaire_result', ['operation_token' => $operationToken, 'is_delete' => 0], ['state' => 2]);
        (new ReportCollectService())->syncReport($ffq['consumerId'], $ffq['id'], 'ffq', [], ['state' => 2]);
        $weiXin->insertCommon('t_log_message',
            [
                'doctor_id'    => $this->userInfo['id'],
                'consumer_id'  => $ffq['consumerId'],
                'type'         => 2,
                'message_type' => 2,
                'reason'       => $reason
            ]);

        $reject = [
            'consumer_id' => $ffq['consumerId'],
            'delivery_id' => $birthId,
            'reason'      => $reason,
            'doctor_id'   => $this->userInfo['id'],
            'type'        => 2,
            'report_id'   => $ffq['id']
        ];
        $weiXin->insertCommon('t_log_evaluation_reject', $reject);

        // 推送驳回模板消息到用户端
        $array = [
            'keyword2' => date('Y-m-d H:i:s', time()),
            'remark'   => $reason
        ];
        if ($ffq['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::FFQ_REJECT_TEMPLATE, $ffq['consumerId'], $operationToken);
        }
        if ($ffq['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::PREGNANCY_FFQ_REJECT_TEMPLATE, $ffq['consumerId'], $operationToken);
        }

        (new ReportAnalyzeService())->cancel($ffq['consumerId'], $ffq['pregnancyState'], 'ffq', $ffq['id']);

        self::returnMsg();
    }

    /**
     * 方法描述 修改ffq记录信息
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2021-03-19 15:58:30
     */
    public function updateFfqRecode(Request $request)
    {

        $param = $request->put();

        // 查询用户信息
        $consumerInfo = (new InterventionModel())->selectConsumerInfo($param['consumerId']);

        $userInfo = [
            'id'              => $param['consumerId'],
            'last_menstrual'  => $consumerInfo['lastMenstrual'],
            'births'          => $consumerInfo['births'],
            'group_label'     => $consumerInfo['groupLabel'],
            'pregnancy_state' => $consumerInfo['pregnancyState'],
        ];
        $birthId  = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);

        list($flag, $result) = (new QuestionnaireService())->operationFfqReport($param, $userInfo, $birthId);
        if ( !$flag) {
            self::returnMsg(4400, [], $result);
        }

        self::returnMsg(200, $result);
    }

    private function gestationalWeek($lastMenstrual)
    {
        $curr = strtotime(date('Y-m-d', time()));
        $last = strtotime($lastMenstrual);
        if ($last == $curr) {
            return '0' . Constant::WEEK_DAY . '1' . Constant::DAY;
        }
        $time   = $curr - $last;
        $dayAll = $time / Constant::TWO_HOURS + 1; //17
        $day    = $dayAll % Constant::WEEK; //3
        if ($day == 0) $day = 7;
        $week = ($dayAll - $day) / Constant::WEEK; //2

        if ($week < 1) {
            $week = 0;
        }
        if ($day == 7) {
            $week++;
        }
        if ($week >= 42) {
            $week = 42;
        }

        return $week;
    }
}