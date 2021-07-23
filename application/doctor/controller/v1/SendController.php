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
     * @author   zhd
     * @date 2021-02-20 16:34:30
     * @name time
     * @param Request $request
     */
    public function saveCustomMessage(Request $request, SendService $sendService)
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
            RemarkUtil::remark(__FUNCTION__)
        );

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
            $param['pushEvent'] = $param['illnessGroup'];
            $sendService->saveProgestation($this->userInfo['relOutpatientId'], $this->userInfo['id'], $param['pushEvent'], $param['pushMessage'], $param['illnessGroup']);
        }

        if ($param['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            if (!empty($param['illnessGroup'])) {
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
            RemarkUtil::remark(__FUNCTION__)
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
            RemarkUtil::remark(__FUNCTION__)
        );

        $sendModel = new SendModel();
        $data = $sendModel->getCustomMessageList($this->userInfo['relOutpatientId']);

        if (!empty($data)) {
            foreach ($data as $item => $value) {
                $data[$item]['illnessGroup'] = json_decode($value['illnessGroup']);
            }
        }

        self::returnMsg(200, $data);
    }
}