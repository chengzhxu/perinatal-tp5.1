<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/7/9 15:34
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\utils\Constant;

class SendService
{

    public $weiXin;

    public function __construct()
    {
        $this->weiXin = new Weixin();
    }

    public function savePregnant($relOutpatientId, $doctorId, $param)
    {
        $pushRule = count($param['pushRule']) == 1 && $param['pushRule'][0] == Constant::ALL ? Constant::ALL : json_encode($param['pushRule'], JSON_UNESCAPED_UNICODE);
        $data = [
            'rel_outpatient_id' => $relOutpatientId,
            'push_event' => $param['pushEvent'],
            'pregnancy_state' => Constant::PREGNANCY_STATE[1],
            'push_rule' => $pushRule,
            'push_message' => $param['pushMessage'],
            'group_label' => $param['groupLabel'],
            'rule_num' => $pushRule == Constant::ALL ? 0 : count($param['pushRule']),
        ];

        if (isset($param['messageId']) && $param['messageId'] != '' ) {
            $data['update_by'] = $doctorId;
            $this->weiXin->updateCommon('t_push_custom_message', ['id' => $param['messageId']], $data);
        } else {
            $data['create_by'] = $doctorId;
            $this->weiXin->insertCommon('t_push_custom_message', $data);
        }
    }

    public function saveProgestation($relOutpatientId, $doctorId, $pushEvent, $pushMessage)
    {

        $count = $this->weiXin->countCommon('t_push_custom_message', ['rel_outpatient_id' => $relOutpatientId, 'is_delete' => 0, 'push_event' => $pushEvent]);

        if ($count == 0) {
            $this->weiXin->insertCommon('t_push_custom_message',
                [
                    'rel_outpatient_id' => $relOutpatientId,
                    'push_event' => $pushEvent,
                    'push_message' => $pushMessage,
                    'create_by' => $doctorId,
                    'pregnancy_state' => Constant::PREGNANCY_STATE[0]
                ]);
        } else {
            $this->weiXin->updateCommon('t_push_custom_message',
                [
                    'rel_outpatient_id' => $relOutpatientId,
                    'push_event' => $pushEvent,
                    'is_delete' => 0
                ], ['push_message' => $pushMessage, 'update_by' => $doctorId]);
        }
    }

    public function message($consumerId, $pushEvent, $pregnancyState, $pushRule, $groupLabel = null)
    {

        $weiXin = new Weixin();
        $relOutpatient = $weiXin->queryCommonOrder('t_attention',
            [
                'attention_user' => $consumerId,
                'user_type' => 2,
                'source_type' => 3,
                'is_delete' => 0,
            ], '*', 'id desc');

        if (empty($relOutpatient)) {
            return;
        } else {
            $relOutpatientId = $relOutpatient['attention_source'];
        }

        $ruleNum = count($pushRule);

        $where = [
            ['rel_outpatient_id', '=', $relOutpatientId],
            ['push_event', '=', $pushEvent],
            ['pregnancy_state', '=', $pregnancyState],
            ['is_delete', '=', 0],
            ['rule_num', 'in', [0, $ruleNum]],
        ];

        $bloodSugarModel = new BloodSugarModel();
        $data = $bloodSugarModel->selectCommon('t_push_custom_message', $where, 'push_message pushMessage, push_rule pushRule, group_label groupLabel');

        $message = [];

        if (!empty($data)) {
            foreach ($data as $item => $value) {
                if ($groupLabel !== null && $groupLabel == $value['groupLabel']) {
                    if ($value['pushRule'] != '') {
                        if (Constant::ALL == $value['pushRule']) {
                            array_push($message, $value['pushMessage']);
                        } else {
                            $flag = $this->validate($pushRule, $value['pushRule']);
                            if (!$flag) {
                                continue;
                            } else {
                                array_push($message, $value['pushMessage']);
                            }
                        }
                    }
                }

                if (Constant::ALL == $value['groupLabel']) {
                    array_push($message, $value['pushMessage']);
                }
            }
        } else {
            $message = (new EventService())->defaultMessagePush($pushEvent, $pregnancyState);
        }

        MessageService::sendAndRecord($message, $pushEvent, $pushEvent, $consumerId, null);
    }

    private function validate($local, $pushRule)
    {
        $i = json_decode($pushRule, true);
        foreach ($i as $i1 => $v1) {
            if (!in_array($v1, $local)) {
                return false;
            }
        }

        return true;
    }
}