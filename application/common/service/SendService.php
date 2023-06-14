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
        $pushRule            = count($param['pushRule']) == 1 && $param['pushRule'][0] == Constant::ALL ? Constant::ALL : json_encode($param['pushRule'], JSON_UNESCAPED_UNICODE);
        $param['groupLabel'] = $param['groupLabel'] == '' ? Constant::ALL : $param['groupLabel'];

        $table                 = 't_push_custom_message';
        $data                  = [
            'rel_outpatient_id' => $relOutpatientId,
            'push_event'        => $param['pushEvent'],
            'pregnancy_state'   => Constant::PREGNANCY_STATE[1],
            'push_rule'         => $pushRule,
            'push_message'      => $param['pushMessage'],
            'group_label'       => $param['groupLabel'],
            'rule_num'          => $pushRule == Constant::ALL ? 0 : count($param['pushRule']),
            'illness_group'     => json_encode($param['illnessGroup'], JSON_UNESCAPED_UNICODE)
        ];
        $data['message_title'] = $this->messageTitle($data['pregnancy_state'], $param['pushEvent'], $param['groupLabel'], $param['pushRule']);

        if (isset($param['messageId']) && $param['messageId'] != '') {
            $field = 'rel_outpatient_id, group_label, push_event, pregnancy_state, is_open, push_rule';
            $item  = $this->weiXin->queryCommon($table, ['id' => $param['messageId']], $field);
            if ( !$item) return '未找到对应的事件消息';

            if ($item['is_open'] == 1) {
                $flag = $this->checkCustomMessageOne($item['rel_outpatient_id'], $item['push_event'],
                    $item['pregnancy_state'], $item['group_label'], $param['messageId'], $item['push_rule']);
                if ( !$flag) return '此分组已使用其他消息文案，保存前请先将其关闭';
            }

            $data['update_by'] = $doctorId;
            $this->weiXin->updateCommon($table, ['id' => $param['messageId']], $data);
        } else {
            $data['create_by']  = $doctorId;
            $param['messageId'] = $this->weiXin->insertCommon($table, $data);
        }

        return $param['messageId'];
    }

    public function saveProgestation($id, $relOutpatientId, $doctorId, $pushEvent, $pushMessage, $illnessGroup)
    {
        $table = 't_push_custom_message';
        $model = new Weixin();

        $data                  = [
            'push_message'  => $pushMessage,
            'update_by'     => $doctorId,
            'rule_num'      => 0,
            'illness_group' => json_encode($illnessGroup, JSON_UNESCAPED_UNICODE)
        ];
        $data['message_title'] = $this->messageTitle(Constant::PREGNANCY_STATE[0], $pushEvent, Constant::ALL, Constant::ALL);

        if ($id) {               //修改
            $field = 'rel_outpatient_id, group_label, push_event, pregnancy_state, is_open, push_rule';
            $item  = $model->queryCommon($table, ['id' => $id], $field);
            if ( !$item) return '未找到对应的事件消息';

            if ($item['is_open'] == 1) {
                $flag = $this->checkCustomMessageOne($item['rel_outpatient_id'], $item['push_event'],
                    $item['pregnancy_state'], $item['group_label'], $id, $item['push_rule']);
                if ( !$flag) return '此分组已使用其他消息文案，保存前请先将其关闭';
            }

            $model->updateCommon($table, ['id' => $id], $data);
        } else {
            $data['pregnancy_state']   = Constant::PREGNANCY_STATE[0];
            $data['push_event']        = $pushEvent;
            $data['create_by']         = $doctorId;
            $data['group_label']       = Constant::ALL;
            $data['push_rule']         = Constant::ALL;
            $data['rel_outpatient_id'] = $relOutpatientId;

            $id = $model->insertCommon($table, $data);
        }

        return $id;
    }


    public function checkCustomMessageOne($relOutpatientId, $pushEvent, $pregnancyState, $groupLabel, $id, $pushRule = 'all')
    {
        $cWhere = [
            ['rel_outpatient_id', '=', $relOutpatientId],
            ['push_event', '=', $pushEvent],
            ['pregnancy_state', '=', $pregnancyState],
            ['is_delete', '=', 0],
            ['is_open', '=', 1],
            ['id', '<>', $id],
            ['group_label', '=', $groupLabel]
        ];
        if ($pushRule == Constant::ALL) $cWhere[] = ['push_rule', '=', $pushRule];
        $table = 't_push_custom_message';
        $model = new Weixin();

        //孕前 - 同条件开启状态仅一条;    孕期 - 除全部组，同条件开启状态仅一条
        if ($pregnancyState == Constant::PREGNANCY_STATE[0] || $groupLabel != 'all') {
            $row = $model->queryCommon($table, $cWhere, 'id');
            if ($row) return FALSE;
        }

        return TRUE;
    }


    public function message($consumerId, $pushEvent, $pregnancyState, $pushRule, $groupLabel = NULL, $isSend = 1)
    {

        $weiXin        = new Weixin();
        $relOutpatient = $weiXin->queryCommonOrder('t_attention',
            [
                'attention_user' => $consumerId,
                'user_type'      => 2,
                'source_type'    => 3,
                'is_delete'      => 0,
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
            ['is_open', '=', 1],
//            ['rule_num', 'in', [0, $ruleNum]],
        ];
        $field = 'push_message pushMessage, push_rule pushRule, group_label groupLabel';

        $model = new Weixin();
        $data  = $model->queryCommonsOrder('t_push_custom_message', $where, $field, 'update_time desc');

        $message = [];
        $tMsg    = '';

        if ( !empty($data)) {
            foreach ($data as $item => $value) {
                if ($groupLabel !== NULL && $groupLabel == $value['groupLabel']) {
                    if ($value['pushRule'] != '') {
                        if (Constant::ALL == $value['pushRule']) {
                            array_push($message, $value['pushMessage']);
                        } else {
                            $ruleArr = json_decode($value['pushRule'], TRUE);
                            $flag    = $this->validateCustomMsg($pushRule, $ruleArr);
                            if ( !$flag) {
                                continue;
                            } else {
                                if (count($ruleArr) == count($pushRule)) $tMsg = $value['pushMessage'];
                                array_push($message, $value['pushMessage']);
                            }
                        }
                    }
                }

                if (Constant::ALL == $value['groupLabel']) {
                    array_push($message, $value['pushMessage']);
                }
            }

            if ( !$tMsg && $message) $tMsg = $message[0];
            Cache::store('redis')->set(
                sprintf(Constant::SCREENING_REPORT_TEMPLATE_MESSAGE, $consumerId),
                $tMsg,
                600
            );
        } else {
            $message = (new EventService())->defaultMessagePush($pushEvent, $pregnancyState);
        }

        $messageTitle = Constant::REPORT_MAPPING[$pregnancyState][$pushEvent];

        if ($isSend) MessageService::sendAndRecord($message, $messageTitle, $pushEvent, $consumerId, NULL);

    }

    private function validate($local, $pushRule)
    {
        $i = json_decode($pushRule, TRUE);
        foreach ($i as $i1 => $v1) {
            if ( !in_array($v1, $local)) {
                return FALSE;
            }
        }

        return TRUE;
    }

    private function validateCustomMsg($local, $pushRule)
    {
        if ( !$local) return FALSE;

        foreach ($local as $l) {
            if ( !in_array($l, $pushRule)) {
                return FALSE;
            }
        }

        return TRUE;
    }

    private function messageTitle($pregnancy, $event, $group, $illness)
    {

        $var1 = Constant::REPORT_MAPPING[$pregnancy][$event];

        if ($pregnancy == Constant::PREGNANCY_STATE[1] && isset(Constant::ILLNESS_GROUP[$event][$group])) {
            $local = Constant::ILLNESS_GROUP[$event][$group];
            $var2  = $local['name'];
            $var3  = '';

            if ( !empty($local['illness']) && is_array($illness) && !empty($illness)) {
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