<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/11/16 20:17
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\StandardRecordModel;
use app\doctor\model\AccurateMethodModel;
use app\doctor\repo\WxConsumerInfoRepo;
use app\utils\Constant;

class StandardRecordService
{

    public static function standardRecord($answerList, $consumerId, $pregnancy, $reportId, $recordType, $reportType, $uuid, $groupLabel = '', $birthId = '')
    {

        $weiXin = new Weixin();
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $insert = [
            'report_id' => $reportId,
            'record_type' => $recordType,
            'operation_token' => $uuid,
            'report_type' => $reportType,
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId,
            'pregnancy' => $pregnancy,
        ];

        if ($recordType == 2) {
            $result = StandardRecordService::conclusion($answerList, $pregnancy, $consumerId, $groupLabel, $birthId);
            $insert['conclusion'] = $result['conclusion'];
            $insert['advice'] = json_encode($result, JSON_UNESCAPED_UNICODE);
        }

        $weiXin->insertCommon("t_standard_record", $insert);

        foreach ($answerList as $item => $value) {

            $advice = '';
            $conclusion = '';
            if ($recordType == 1 && $value['answer'] != '') {
                $advice = config('standard.life')[$pregnancy][$value['code']][$value['answer']]['advice'];
                $conclusion = config('standard.life')[$pregnancy][$value['code']][$value['answer']]['conclusion'];
            }
            $weiXin->insertCommon("t_standard_record_info",
                [
                    'report_id' => $reportId,
                    'record_type' => $recordType,
                    'operation_token' => $uuid,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'question_code' => $value['code'],
                    'answer' => $value['answer'],
                    'advice' => $advice,
                    'conclusion' => $conclusion,
                ]
            );
        }
    }

    public static function conclusion($answerList, $pregnancy, $consumerId, $groupLabel, $birthId = '')
    {

        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if (empty($answerList)) {
            return [];
        }
        $array = [];
        $result = [];

        $countC = 0;
        $countB = 0;
        foreach ($answerList as $item => $value) {
            $array[$value['code']] = $value['answer'];
            if ($value['code'] >= 4) {
                if ($value['answer'] == 'c') {
                    $countC++;
                }
                if ($value['answer'] == 'b') {
                    $countB++;
                }
            }
        }

        $flag = 0;

        if ($array[1] == 'c' && ($array[2] == 'b' || $array[2] == 'c')) {
            $flag = 1;
        } else if ($array[1] == 'a' && ($countC >= 1 || $countB >= 2)) {
            $flag = 1;
        } else if ($array[1] == 'b' && ($array[2] == 'a' || $array[2] == 'b' || $array[2] == 'c') && ($countC >= 1 || $countB >= 2)) {
            $flag = 1;
        } else if ($array[1] == 'c' && $array[2] == 'a' && ($countC >= 1 || $countB >= 2)) {
            $flag = 1;
        }

        if ($groupLabel == Constant::OTHER_DISEASE_GROUP) {
            // 查询疾病标签
            $ill = (new StandardRecordModel())->getIllness($consumerId, $groupLabel, $birthId);
            if (!empty($ill)) {
                $illArray = [];
                foreach ($ill as $item => $value) {
                    array_push($illArray, $value['illnessLabel']);
                }

                $illFlag = 0;
                if (in_array('high_blood_pressure', $illArray))
                    $illFlag = 1;
                if (in_array('hyperlipidemia', $illArray))
                    $illFlag = 2;
                if (in_array('high_blood_pressure', $illArray) && in_array('hyperlipidemia', $illArray))
                    $illFlag = 3;

                if ($illFlag != 0) {
                    $result['conclusion'] = $flag == 1 ? '<strong>身体活动达标</strong>' : '<strong>身体活动不达标</strong>';

                    if ($illFlag == 1) {
                        $result['advice'] = config('standard.sport')['other'][1]['common'];
                    }
                    if ($illFlag == 2) {
                        $str = $flag == 1 ? 'yes' : 'no';
                        $result['advice'] = config('standard.sport')['other'][2][$pregnancy][$str];
                        $result['sportTaboo'] = config('standard.sport')['sportTaboo'];
                    }

                    if ($illFlag == 3) {
                        $result['advice'] = config('standard.sport')['other'][3]['common'];
                    }
                }

                return $result;
            }
        }

        $result['sportTaboo'] = config('standard.sport')['sportTaboo'];
        if ($flag == 1) {
            $result['conclusion'] = '<strong>身体活动达标</strong>';
            $result['advice'] = config('standard.sport')[$pregnancy]['yes'];
        } else {
            $result['conclusion'] = '<strong>身体活动不达标</strong>';
            $result['advice'] = config('standard.sport')[$pregnancy]['no'];
        }

        /*if ($pregnancy == 'middleLate') {
            $result['sportMethod'] = config('standard.sport')['sportMethod'];
            $result['secondaryStandard'] = config('standard.sport')['secondaryStandard'];
        }*/

        return $result;
    }

    public function getStandardInfoResult($reportId, $consumerId, $type, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 查询生活方式的结论
        if ($type == 1) {
            $bloodSugarModel = new BloodSugarModel();

            return $bloodSugarModel->selectCommon('t_standard_record_info',
                [
                    'report_id' => $reportId,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'is_delete' => 0,
                    'record_type' => 1
                ],
                'question_code questionCode, answer, advice, conclusion'
            );
        } else {
            $weiXin = new Weixin();

            return $weiXin->queryCommon('t_standard_record',
                [
                    'report_id' => $reportId,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'record_type' => 2,
                    'is_delete' => 0,
                ],
                'pregnancy, conclusion, advice');
        }
    }

    public function getStandardInfoResultByOp($operationToken, $consumerId, $type, $birthId = '')
    {
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 查询生活方式的结论
        if ($type == 1) {
            $bloodSugarModel = new BloodSugarModel();

            return $bloodSugarModel->selectCommon('t_standard_record_info',
                [
                    'operation_token' => $operationToken,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'is_delete' => 0,
                    'record_type' => 1
                ],
                'question_code questionCode, answer, advice, conclusion'
            );
        } else {
            $weiXin = new Weixin();

            return $weiXin->queryCommon('t_standard_record',
                [
                    'operation_token' => $operationToken,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'record_type' => 2,
                    'is_delete' => 0,
                ],
                'pregnancy, conclusion, advice');
        }
    }

    /**
     * 方法描述 生活方式及身体活动评估报告
     *
     * @param $ffqId
     * @param $consumerId
     * @return array
     * @author   zhd
     * @date 2020-11-26 15:52:30
     * @name time
     */
    public function lifeAndSport($ffqId, $consumerId, $birthId = '')
    {
        $lifeList = [];
        $sportList = [];
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $bloodSugarModel = new BloodSugarModel();
        $standard = $bloodSugarModel->selectCommon('t_standard_record_info',
            ['report_id' => $ffqId, 'consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0],
            'question_code code, answer, record_type recordType');
        if (empty($standard)) {
            $standard = $this->getLastLifeAndSport($consumerId, $birthId);

            return $standard;
        }

        if (!empty($standard)) {
            foreach ($standard as $item => $value) {

                if ($value['recordType'] == 1) {
                    $lifeList[] = $value;
                }

                if ($value['recordType'] == 2) {
                    $sportList[] = $value;
                }
            }
        }

        //2.2 查询身体活动是否达标
        // $conclusion = $weiXin->queryCommon('t_standard_record', ['report_id' => $ffqId, 'report_type' => 1, 'record_type' => 2, 'consumer_id' => $consumerId], 'conclusion');

        // 2.3 生活方式及身体活动评估报告
        return ['life' => $lifeList, 'sport' => ['sportList' => $sportList]];
    }

    public function getLastLifeAndSport($consumerId, $birthId = '')
    {
        $accurateMethodModel = new AccurateMethodModel();
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $standard = $accurateMethodModel->getLastLifeSport($consumerId, $birthId);
        $lifeList = [];
        $sportList = [];
        if (!empty($standard)) {
            foreach ($standard as $item => $value) {

                if ($value['recordType'] == 1) {
                    $lifeList[] = $value;
                }

                if ($value['recordType'] == 2) {
                    $sportList[] = $value;
                }
            }
        }

        return ['life' => $lifeList, 'sport' => ['sportList' => $sportList]];
    }

    /**
     * 方法描述 体重模块
     *
     * @param $consumerId
     * @param $bmi
     * @name time
     * @param $flag
     * @param $week
     * @return
     * @author   zhd
     * @date 2020-11-26 15:55:30
     */
    public function weightReport($consumer, $bmi, $reportDate = '', $flag = 0, $week = '', $birthId = '')
    {
        $weightDate = (new WeightService())->weightCurves('consumer', $consumer, $reportDate, $week, $birthId);

        //3.2 检查是否体重异常
        $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $consumer->id, 'bmi' => $bmi], $birthId);
        $weightDate['weightFlag'] = $exception['type'];
        $weightDate['message'] = $consumer->births > 1 ? [] : $exception['message'];

        // flag = 1标识需要删除体重文案中的建议文案
        if ($flag == 1) {
            foreach ($weightDate['messageArray'] as $item => $value) {
                if (in_array($value, $weightDate['message'])) {
                    unset($weightDate['messageArray'][$item]);
                }
            }
        }

        return $weightDate;
    }

    /**
     * 方法描述 获取风险评估结果 或 高危因素筛查结果
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020:11:26 16:03:30
     */
    public function resultTxt($consumerInfo, $consumer)
    {

        $txt = '';
        $keyword = [];
        if (!($consumerInfo['isEvaluation'] == 0 || $consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP)) {
            $evaluationResult = (new EvaluationService())->getResult($consumer);
            if (!empty($evaluationResult)) {
                $txt = $evaluationResult->evaluation_txt;
                $keyword = $evaluationResult->evaluation_keyword ?: [];
            }
        }

        return ['txt' => $txt, 'keyword' => $keyword];
    }

    /**
     * 获取当前胎次是否有标准记录 标准记录
     */
    public function getStandardStatus($consumerId, $deliveryId)
    {
        if (empty($consumerId)) return 0;

        $res = (new Weixin())->queryCommon('t_standard_record',
            ['consumer_id' => $consumerId, 'delivery_id' => $deliveryId, 'is_delete' => 0], 'id');
        return empty($res) ? 0 : 1;
    }
}