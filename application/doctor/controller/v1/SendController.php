<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/11 16:49
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxPushRuleModel;
use app\common\model\WxUserInfoModel;
use app\common\service\SendService;
use app\doctor\model\SendModel;
use app\doctor\validate\SendValidate;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

/**
 * Class SendController
 * 描述：消息相关
 *
 * @package app\doctor\controller\v1
 */
class SendController extends UserInfoController
{

    /**
     * 方法描述 保存自定义事件消息推送
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-02-20 16:34:30
     * @name time
     */
    public function saveCustomMessage(Request $request, SendService $sendService)
    {

        $param = $request->post();

        $sendValidate = new SendValidate();
        // 校验参数
        if ( !$sendValidate->scene('saveCustomMessage')->check($param)) {
            self::returnMsg(4400, [], $sendValidate->getError());
        }

        $id = !empty($param['messageId']) ? $param['messageId'] : 0;

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            if ( !empty($param['illnessGroup'])) $param['pushEvent'] = $param['illnessGroup'];
            $rt = $sendService->saveProgestation($id, $this->userInfo['relOutpatientId'], $this->userInfo['id'], $param['pushEvent'], $param['pushMessage'], $param['pushEvent']);
            if ( !is_numeric($rt)) self::returnMsg(4400, [], $rt);

            self::returnMsg(200, ['id' => $rt]);
        }

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            if ( !empty($param['illnessGroup'])) {
                $param['pushEvent'] = $param['illnessGroup'][0][0];
                if (isset($param['illnessGroup'][0][1])) {
                    $param['groupLabel'] = $param['illnessGroup'][0][1];
                } else {
                    $param['groupLabel'] = '';
                }

                $param['pushRule'] = [];
                foreach ($param['illnessGroup'] as $item => $value) {
                    if (isset($value[2])) {
                        array_push($param['pushRule'], $value[2]);
                    }
                }
            }
            $rt = $sendService->savePregnant($this->userInfo['relOutpatientId'], $this->userInfo['id'], $param);
            if ( !is_numeric($rt)) self::returnMsg(4400, [], $rt);

            self::returnMsg(200, ['id' => $rt]);
        }

        self::returnMsg();
    }

    /**
     * 获取指定自定义事件消息推送
     */
    public function findCustomMessage(Request $request)
    {
        $id = $request->get('messageId', 0);

        if ( !$id) self::returnMsg(4400, [], '模板ID不能为空');

        $field = 'id messageId, push_message pushMessage, pregnancy_state pregnancyState, message_title messageTitle, 
        push_event pushEvent, group_label groupLabel, illness_group illnessGroup';
        $item  = (new Weixin())->queryCommon('t_push_custom_message', ['id' => $id], $field);

        self::returnMsg(200, $item);
    }

    /**
     * 开启/关闭 自定义事件消息推送
     */
    public function openCustomMessage(Request $request)
    {

        $status = $request->post('isOpen', 0);
        $id     = $request->post('messageId', 0);

        if ( !$id) self::returnMsg(4400, [], '模板ID不能为空');

        $table = 't_push_custom_message';
        $model = new Weixin();
        if ($status == 0) {
            $model->updateCommon($table, ['id' => $id], ['is_open' => $status]);
        } else {
            $field   = 'rel_outpatient_id, pregnancy_state, group_label, push_event, push_rule';
            $message = $model->queryCommon($table, ['id' => $id], $field);
            if ( !$message) self::returnMsg(4400, [], '消息事件获取失败');

            $flag = (new SendService())->checkCustomMessageOne($message['rel_outpatient_id'], $message['push_event'],
                $message['pregnancy_state'], $message['group_label'], $id, $message['push_rule']);
            if ( !$flag) self::returnMsg(4400, [], '此分组已使用其他消息文案，开启前请先将其关闭');

            $model->updateCommon($table, ['id' => $id], ['is_open' => 1]);
        }

        self::returnMsg();
    }


    /**
     * 方法描述 删除自定义消息
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2021-02-22 11:02:30
     */
    public function delCustomMessage(Request $request)
    {

        $param = $request->put();

        if ( !isset($param['messageId']) || $param['messageId'] == NULL) {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_push_custom_message', ['id' => $param['messageId'], 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述 获取自定义消息列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-02-22 11:33:30
     * @name time
     */
    public function customMessageList(Request $request)
    {
        $isOpen         = $request->get('isOpen', NULL);
        $page           = $request->get('page', 1);
        $pageSize       = $request->get('pageSize', 20);
        $pregnancyState = $request->get('pregnancyState', '');
        $type           = $request->get('type', '');

        $where = [
            'is_delete'         => 0,
            'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
        ];
        if ($pregnancyState) $where['pregnancy_state'] = $pregnancyState;
        if ($type) $where['push_event'] = $type;
        if (is_numeric($isOpen)) $where['is_open'] = $isOpen;

        $field = 'id messageId, push_message pushMessage, pregnancy_state pregnancyState, message_title messageTitle, 
        push_event pushEvent, group_label groupLabel, illness_group illnessGroup, is_open isOpen';

        $res = (new Weixin())->selectCommon('t_push_custom_message',
            $where, $field, $page, $pageSize, 'is_open desc, id desc');
        foreach ($res as &$row) {
            $row['illnessGroup'] = json_decode($row['illnessGroup'], TRUE);
        }

        self::returnMsg(200, $res);
    }


    /**
     * 获取推送规则内容
     */
    public function findPushRuleMessage(Request $request)
    {
        $param = $request->get();

        $hospitalId = $this->userInfo['hospitalId'];
        $pushEvent  = !empty($param['pushEvent']) ? $param['pushEvent'] : '';
        if ( !$pushEvent) self::returnMsg(4400, [], '推送参数传入失败');

        $pushType = 0;
        switch ($pushEvent) {
            case "subscribe":
                $pushType = WxPushRuleModel::PUSH_TYPE_SUBSCRIBE;
                break;
        }
        if ( !$pushType || intval($pushType) <= 0) self::returnMsg(4400, [], '无效的场景值');

        $where = [
            'hospital_id'  => $hospitalId,
            'wechat_code'  => 2,
            'push_type'    => $pushType,
            'wechat_event' => 1,
            'is_delete'    => 0,
            'is_close'     => 0
        ];
        $rule  = (new Weixin())->queryCommon('t_wx_push_rule', $where, 'push_content as pushContent');

        if (empty($rule)) $rule['pushContent'] = '';

        self::returnMsg(200, $rule);
    }


    /**
     * 新增推送规则内容
     */
    public function savePushRuleMessage(Request $request)
    {
        $param = $request->post();

        $hospitalId  = $this->userInfo['hospitalId'];
        $pushEvent   = !empty($param['pushEvent']) ? $param['pushEvent'] : '';
        $pushContent = !empty($param['pushContent']) ? $param['pushContent'] : '';
        if ( !$pushEvent) self::returnMsg(4400, [], '推送参数传入失败');
        if (mb_strlen($pushContent) > 100) self::returnMsg(4400, [], '推送内容不能超过100个字符');

        $pushType = 0;
        switch ($pushEvent) {
            case "subscribe":
                $pushType = WxPushRuleModel::PUSH_TYPE_SUBSCRIBE;
                break;
        }
        if ( !$pushType || intval($pushType) <= 0) self::returnMsg(4400, [], '无效的场景值');

        $model    = new Weixin();
        $table    = 't_wx_push_rule';
        $rule     = [
            'hospital_id'  => $hospitalId,
            'wechat_code'  => 2,
            'push_type'    => $pushType,
            'wechat_event' => 1,
            'is_delete'    => 0,
            'is_close'     => 0
        ];
        $ruleData = $model->queryCommon($table, $rule, 'id');
        if ( !$ruleData) {         //新增
            $rule['push_title']      = '妈妈扫码关注';
            $rule['push_content']    = $pushContent;
            $rule['push_start_time'] = date('Y-m-d H:i:s');
            $rule['push_end_time']   = '2030-12-31 23:59:59';
            $model->insertCommon($table, $rule);
        } else {              //编辑
            $set = [
                'push_content'    => $pushContent,
                'push_start_time' => date('Y-m-d H:i:s'),
                'push_end_time'   => '2030-12-31 23:59:59'
            ];
            $model->updateCommon($table, $rule, $set);
        }

        self::returnMsg(200, []);
    }
}