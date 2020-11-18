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

class StandardRecordService
{

    public static function standardRecord($answerList, $consumerId, $pregnancy, $reportId, $recordType, $reportType, $uuid)
    {

        $weiXin = new Weixin();
        $insert = [
            'report_id' => $reportId,
            'record_type' => $recordType,
            'operation_token' => $uuid,
            'report_type' => $reportType,
            'consumer_id' => $consumerId,
            'pregnancy' => $pregnancy,
        ];

        if ($recordType == 2) {
            $result = StandardRecordService::conclusion($answerList, $pregnancy);
            $insert['conclusion'] = $result['conclusion'];
            $insert['advice'] = json_encode($result, JSON_UNESCAPED_UNICODE);
        }

        $weiXin->insertCommon("t_standard_record", $insert);

        foreach ($answerList as $item => $value) {
            $weiXin->insertCommon("t_standard_record_info",
                [
                    'report_id' => $reportId,
                    'record_type' => $recordType,
                    'operation_token' => $uuid,
                    'consumer_id' => $consumerId,
                    'question_code' => $value['code'],
                    'answer' => $value['answer'],
                    'advice' => $recordType == 1 ? '' : $value['answer'] == '' ? '' : config('standard.life')[$pregnancy][$value['code']][$value['answer']]['advice'],
                    'conclusion' => $recordType == 1 ? '' : $value['answer'] == '' ? '' : config('standard.life')[$pregnancy][$value['code']][$value['answer']]['conclusion'],
                ]
            );
        }
    }

    public static function conclusion($answerList, $pregnancy)
    {

        $array = [];
        $result = [];

        $countC = 0;
        $countB = 0;
        foreach ($answerList as $item => $value) {
            $array[$value['code']] = $value['answer'];
            if ($value['code'] >= 3) {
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
        }

        if ($array[1] == 'a' && ($countC >= 1 || $countB >= 2)) {
            $flag = 1;
        }

        if ($array[1] == 'b' && ($array[2] == 'a' || $array[2] == 'b' || $array[2] == 'c') && ($countC >= 1 || $countB >= 2)) {
            $flag = 1;
        }

        if ($array[1] == 'c' && $array[2] == 'a' && ($countC >= 1 || $countB >= 2)) {
            $flag = 1;
        }

        $result['sportTaboo'] = config('standard.sport')['sportTaboo'];
        if ($flag == 1) {
            $result['conclusion'] = '<strong>身体活动达标</strong>';
            $result['advice'] = config('standard.sport')[$pregnancy]['yes'];
        } else {
            $result['conclusion'] = '<strong>身体活动不达标</strong>';
            $result['advice'] = config('standard.sport')[$pregnancy]['no'];
        }

        if ($pregnancy == 'middleLate') {
            $result['sportMethod'] = config('standard.sport')['sportMethod'];
            $result['secondaryStandard'] = config('standard.sport')['secondaryStandard'];
        }

        return $result;
    }

    public function getStandardInfo($reportId, $type)
    {

        $weiXin = new Weixin();
        if ($type == 1) {

        }
    }
}