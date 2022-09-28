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
use think\facade\Cache;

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
        $param['groupLabel'] = $param['groupLabel'] == '' ? Constant::ALL : $param['groupLabel'];

        $data = [
            'rel_outpatient_id' => $relOutpatientId,
            'push_event' => $param['pushEvent'],
            'pregnancy_state' => Constant::PREGNANCY_STATE[1],
            'push_rule' => $pushRule,
            'push_message' => $param['pushMessage'],
            'group_label' => $param['groupLabel'],
            'rule_num' => $pushRule == Constant::ALL ? 0 : count($param['pushRule']),
            'illness_group' => json_encode($param['illnessGroup'], JSON_UNESCAPED_UNICODE)
        ];

        $data['message_title'] = $this->messageTitle($data['pregnancy_state'], $param['pushEvent'], $param['groupLabel'], $param['pushRule']);

        if (isset($param['messageId']) && $param['messageId'] != '' ) {
            $data['update_by'] = $doctorId;
            $this->weiXin->updateCommon('t_push_custom_message', ['id' => $param['messageId']], $data);
        } else {
            $data['create_by'] = $doctorId;
            $this->weiXin->insertCommon('t_push_custom_message', $data);
        }
    }

    public function saveProgestation($relOutpatientId, $doctorId, $pushEvent, $pushMessage, $illnessGroup)
    {

        $count = $this->weiXin->countCommon('t_push_custom_message',
            [
                'rel_outpatient_id' => $relOutpatientId,
                'is_delete' => 0,
                'push_event' => $pushEvent,
                'pregnancy_state' => Constant::PREGNANCY_STATE[0]
            ]);

        if ($count == 0) {
            $data = [
                'rel_outpatient_id' => $relOutpatientId,
                'push_event' => $pushEvent,
                'push_message' => $pushMessage,
                'create_by' => $doctorId,
                'pregnancy_state' => Constant::PREGNANCY_STATE[0],
                // TODO 孕前消息发送部分组和规则
                'group_label' => Constant::ALL,
                'push_rule' => Constant::ALL,
                'rule_num' => 0,
                'illness_group' => json_encode($illnessGroup, JSON_UNESCAPED_UNICODE)
            ];
            $data['message_title'] = $this->messageTitle($data['pregnancy_state'], $pushEvent, $data['group_label'], $data['push_rule']);

            $this->weiXin->insertCommon('t_push_custom_message', $data);
        } else {

            $messageTitle = $this->messageTitle(Constant::PREGNANCY_STATE[0], $pushEvent, Constant::ALL, Constant::ALL);
            $this->weiXin->updateCommon('t_push_custom_message',
                [
                    'rel_outpatient_id' => $relOutpatientId,
                    'push_event' => $pushEvent,
                    'is_delete' => 0,
                    'pregnancy_state' => Constant::PREGNANCY_STATE[0],
                ],
                [
                    'push_message' => $pushMessage,
                    'update_by' => $doctorId,
                    'message_title' => $messageTitle,
                    'rule_num' => 0,
                    'illness_group' => json_encode($illnessGroup, JSON_UNESCAPED_UNICODE)
                ]);
        }
    }

    public function message($consumerId, $pushEvent, $pregnancyState, $pushRule, $groupLabel = null, $isSend = 1)
    {

        $weiXin = new Weixin();
        $relOutpatient = $weiXin->queryCommonOrder('t_attention',
            [
                'attention_user' => $consumerId,
                'user_type' => 2,
                'source_type' => 3,
                'is_delete' => 0,
            ], '*', 'attention_time desc');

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
            Cache::store('redis')->set(
                sprintf(Constant::SCREENING_REPORT_TEMPLATE_MESSAGE, $consumerId),
                $message ? $message[0] : '',
                600
            );
        } else {
            $message = (new EventService())->defaultMessagePush($pushEvent, $pregnancyState);
        }

        $messageTitle = Constant::REPORT_MAPPING[$pregnancyState][$pushEvent];

        if($isSend) MessageService::sendAndRecord($message, $messageTitle, $pushEvent, $consumerId, null);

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

    private function messageTitle($pregnancy, $event, $group, $illness)
    {

        $var1 = Constant::REPORT_MAPPING[$pregnancy][$event];

        if ($pregnancy == Constant::PREGNANCY_STATE[1] && isset(Constant::ILLNESS_GROUP[$event][$group])) {
            $local = Constant::ILLNESS_GROUP[$event][$group];
            $var2 = $local['name'];
            $var3 = '';

            if (!empty($local['illness']) && is_array($illness) && !empty($illness)) {
                foreach ($illness as $item => $value) {
                    $var3 .= $local['illness'][$value] . '/';
                }

                $var3 = rtrim($var3, '/');
            }

            if ($illness == Constant::ALL) {
                $var3 = '全部';
            }

            if (empty($illness) || $illness == '') {
                return $var1 . Constant::ACROSS . $var2;
            }

            return $var1 . Constant::ACROSS . $var2 . Constant::ACROSS . $var3;
        }

        return $var1;
    }
}