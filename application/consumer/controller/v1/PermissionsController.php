<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/7/28 19:41
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;

use app\common\model\WxUserInfoModel;
use app\common\service\PermissionsService;
use app\consumer\model\BloodSugarModel;
use app\utils\Checkout;
use app\utils\DateUtil;
use app\utils\RemarkUtil;
use app\utils\RequestUtil;
use app\utils\Send;
use think\Controller;
use think\Request;

class PermissionsController extends Controller
{

    use Send;
    use Checkout;

    public function getUserPermissionsList(Request $request)
    {
        $starttimes = DateUtil::getMsecTime();

        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $permissionsList = (new PermissionsService())->getUserPermissions(['consumerInfo.id' => $consumerId]);

        $logArr = [
            'route'      => $request->url(),
            'role_id'    => $consumerId,
            'params'     => json_encode($request->param()),
            'return'     => json_encode($permissionsList),
            'starttimes' => $starttimes,
        ];
        RequestUtil::log($logArr);

        self::returnMsg(200, $permissionsList);
    }
}