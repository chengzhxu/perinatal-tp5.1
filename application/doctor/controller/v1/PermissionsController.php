<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/7/28 20:21
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\service\PermissionsService;
use app\consumer\model\BloodSugarModel;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class PermissionsController extends UserInfoController
{

    use Send;
    use Checkout;

    /**
     * 方法描述  获取医生的所有权限(若医生无权限 则获取医院的权限)
     *
     * @author   zhd
     * @date     2020-07-28 17:45:30
     * @param    $request
     * @name time
     * @return array
     */
    public function getDoctorPermissionsList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $permissionsList = (new PermissionsService())->getDoctorPermissions(['doctorInfo.id' => $this->userInfo['id']]);

        self::returnMsg(200, $permissionsList);
    }
}