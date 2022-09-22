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

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $param['pushEvent'] = $param['illnessGroup'];
            $sendService->saveProgestation($this->userInfo['relOutpatientId'], $this->userInfo['id'], $param['pushEvent'], $param['pushMessage'], $param['illnessGroup']);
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
            $sendService->savePregnant($this->userInfo['relOutpatientId'], $this->userInfo['id'], $param);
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

        $sendModel = new SendModel();
        $data      = $sendModel->getCustomMessageList($this->userInfo['relOutpatientId']);

        if ( !empty($data)) {
            foreach ($data as $item => $value) {
                $data[$item]['illnessGroup'] = json_decode($value['illnessGroup']);
            }
        }

        self::returnMsg(200, $data);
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
        if ( !$pushEvent || !$pushContent) self::returnMsg(4400, [], '推送参数传入失败');
        if (strlen($pushContent) > 100) self::returnMsg(4400, [], '推送内容不能超过100个字符');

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