<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/26 11:13
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;


use app\utils\Constant;
use think\Db;

class QuestionnaireModel
{

    public function getScreeningReport($consumerId, $pregnancyState, $page, $pageSize, $birthId = 0)
    {
        if(!$birthId) $birthId = findConsumerLastDeliveryId($consumerId);
        $signType = $pregnancyState == Constant::PREGNANCY_STATE[0] ? 2 : 5;

        return Db::name('t_ffq_questionnaire_result')
            ->alias('result')
            ->join('t_wx_doctor_info doctorInfo', 'doctorInfo.id = result.sender and result.is_send = 1')
            ->join('t_outpatient outpatient', 'outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0')
            ->join('t_sign_center sign', "sign.target_id = result.id and sign.sign_type = {$signType} and sign.is_delete = 0", 'left')
            ->where(
                [
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                    'result.is_delete'   => 0,
                    'result.pregnancy_state' => $pregnancyState,
                ]
            )
            ->field('concat(outpatient.outpatient_name, "-", doctorInfo.real_name) recordName, result.record_date recordDate, result.id resultId, result.operation_token operationToken, result.edition_record editionRecord, result.state, result.id reportId, sign.is_sign isSign, sign.id signId')
            ->order('result.record_date desc, result.id desc')
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function getGroupFfq($consumerId, $where = [], $birthId = 0)
    {
        if(!$birthId) $birthId = findConsumerLastDeliveryId($consumerId);

        $table = Db::table('t_ffq_questionnaire_result')
            ->where(
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'delivery_id' => findConsumerLastDeliveryId($consumerId),
                    'is_delete' => 0
                ]
            )
            ->where($where)
            ->group('delivery_id, pregnancy_state')
            ->field('pregnancy_state pregnancyState, COUNT(1) num')
            ->select();

        $result = [];
        foreach ($table as $item => $value) {
            $result[$value['pregnancyState']] = $value['num'];
        }

        return $result;
    }
}