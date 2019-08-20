<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    JsjdkController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-15 17:38
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use app\common\model\WxUserInfoModel;
use app\consumer\validate\JsjdkValidate;
use app\utils\BaseUtil;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Controller;
use think\Request;

class JsjdkController extends Controller
{

    use Send;
    use Checkout;

    /**
     * 方法描述 获取微信JsSdk
     *
     * @author   Dylan
     * @datetime 2019-08-15 17:44
     *
     * @param  Request $request
     */
    public function index(Request $request)
    {
        $userInfo = $request->userInfo;

        $data = [
            'url'  => input('url'),
            'list' => input('list'),
        ];
        $checkOut = new JsjdkValidate();
        if (!$checkOut->scene('checkSign')->check($data)) {
            self::returnMsg(4400, [], $checkOut->getError());
        }
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark('jsSdk')
        );
        // 查询用户端微信配置
        $config =
            model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0], '*');
        $signPackage = BaseUtil::jsSdk($data['url'], $data['list'], $config, 1);

        self::returnMsg(200, $signPackage);
    }

}