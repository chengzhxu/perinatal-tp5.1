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
use app\common\model\WxUserInfoModel;
use app\doctor\model\SendModel;
use app\doctor\validate\SendValidate;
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
     * @author   zhd
     * @date 2021-02-20 16:34:30
     * @name time
     * @param Request $request
     */
    public function saveCustomMessage(Request $request)
    {

        $param = $request->post();

        $sendValidate = new SendValidate();
        // 校验参数
        if ( !$sendValidate->scene('saveCustomMessage')->check($param)) {
            self::returnMsg(4400, [], $sendValidate->getError());
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $count = $weiXin->countCommon('t_push_custom_message', ['rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0, 'push_event' => $param['pushEvent']]);

        if ($count == 0) {
            $weiXin->insertCommon('t_push_custom_message',
                [
                    'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                    'push_event' => $param['pushEvent'],
                    'push_message' => $param['pushMessage'],
                    'create_by' => $this->userInfo['id']
                ]);
        } else {
            $weiXin->updateCommon('t_push_custom_message',
                [
                    'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                    'push_event' => $param['pushEvent'],
                    'is_delete' => 0
                ], ['push_message' => $param['pushMessage'], 'update_by' => $this->userInfo['id']]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 删除自定义消息
     *
     * @author   zhd
     * @date 2021-02-22 11:02:30
     * @param $request
     * @name time
     */
    public function delCustomMessage(Request $request)
    {

        $param = $request->put();

        if (!isset($param['messageId']) || $param['messageId'] == null) {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_push_custom_message', ['id' => $param['messageId'], 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述 获取自定义消息列表
     *
     * @author   zhd
     * @date 2021-02-22 11:33:30
     * @name time
     * @param Request $request
     */
    public function customMessageList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $sendModel = new SendModel();
        $data = $sendModel->getCustomMessageList($this->userInfo['relOutpatientId']);

        self::returnMsg(200, $data);
    }
}