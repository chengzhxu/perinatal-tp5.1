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
        $data = [
            'rel_outpatient_id' => $relOutpatientId,
            'push_event' => $param['pushEvent'],
            'pregnancy_state' => Constant::PREGNANCY_STATE[1],
            'push_rule' => json_encode($param['pushRule'], JSON_UNESCAPED_UNICODE),
            'push_message' => $param['pushMessage'],
            'group_label' => $param['groupLabel']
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
}