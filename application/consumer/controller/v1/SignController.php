<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/31 14:44
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\SignService;
use app\consumer\model\MyModel;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class SignController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 我的标记状态
     *
     * @author   zhd
     * @date 2021-05-31 11:22:30
     * @param $request
     * @name time
     */
    public function mySignStatus(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $myModel = new MyModel();
        $list = $myModel->getSignStatus($consumerId);

        $result = [];
        foreach (Constant::SIGH_LIST as $item => $value) {
            $result[$value] = 0;
        }

        if (!empty($list)) {
            foreach ($list as $item => $value) {
                $result[Constant::SIGH_LIST[$value['signType']]] = $value['isSign'];
            }
        }

        if ($result[Constant::SIGH_LIST[1]] == 1 || $result[Constant::SIGH_LIST[1]] == 2) {
            $result['pregnancy'] = 1;
        } else {
            $result['pregnancy'] = 0;
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 取消红点标记
     *
     * @author   zhd
     * @date 2021-06-01 11:19:30
     * @param SignService $signService
     * @name time
     * @param Request $request
     */
    public function cancelSign(Request $request, SignService $signService)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $param = $request->put();
        $weiXin = new Weixin();

        $data = $weiXin->queryCommon('t_sign_center', ['id' => $param['signId']], 'id, message_id messageId');
        if (!empty($data)) {
            $weiXin->updateCommon('t_sign_center', ['id' => $param['signId'], 'consumer_id' => $consumerId], ['is_sign' => 1]);

            if (isset($data['messageId']) && $data['messageId'] != '') {
                $weiXin->updateCommon('t_message_center', ['id' => $data['messageId']], ['is_review' => 1]);
            }
        }

        self::returnMsg();
    }
}