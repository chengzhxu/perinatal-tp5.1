<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.chen@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/14 11:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\doctor\validate\WxBaseInterFaceValidate;
use app\utils\BaseUtil;
use app\utils\RemarkUtil;

/**
 * Class WxbaseinterfaceController
 *
 * @datetime    2019/8/02 10:28:30
 * @description : 微信jssdk接口
 * @package     app\doctor\controller\v1
 */
class WxbaseinterfaceController extends UserInfoController
{
    /**
     * 方法描述 获取微信JsSdk
     *
     * @author   zhd
     * @date     2019-08-15 15:06:30
     * @param
     * @name time
     */
    public function jsSdk()
    {
        $data = [
            'url'      => input('url'),
            'list'     => input('list'),
            'userType' => input('userType'),
        ];
        $checkOut = new WxBaseInterFaceValidate();
        if (!$checkOut->scene('checkSign')->check($data)) {
            self::returnMsg(4400, [], $checkOut->getError());
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            $data['userType'],
            RemarkUtil::remark('jsSdk')
        );

        if ($data['userType'] = 1) {
            $config = model('Weixin')->queryCommon(
                't_wx_config',
                ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
                '*'
            );
            $signPackage = BaseUtil::jsSdk($data['url'], $data['list'], $config);
        } else {
            $signPackage = BaseUtil::jsSdk($data['url'], $data['list']);
        }

        self::returnMsg(200, $signPackage);
    }

}