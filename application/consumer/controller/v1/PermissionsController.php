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


use app\common\service\PermissionsService;
use app\consumer\model\BloodSugarModel;
use app\utils\Checkout;
use app\utils\Send;
use think\Controller;
use think\Request;

class PermissionsController extends Controller
{

    use Send;
    use Checkout;


    public function getUserPermissionsList(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $permissionsList = (new PermissionsService())->getUserPermissions(['consumerInfo.id' => $consumerId]);

        $bloodSugarModel = new BloodSugarModel();
        $allList = $bloodSugarModel->selectCommon(
            't_permissions_list',
            ['is_delete' => 0],
            'model_code modelCode, model_name modelName'
        );

        $result = [];
        if (!empty($permissionsList)) {
            foreach ($allList as $item => $value) {
                if (isset($permissionsList[$value['modelCode']])) {
                    $result[$value['modelCode']] = 1;
                } else {
                    $result[$value['modelCode']] = 0;
                }
            }
        } else {
            foreach ($allList as $item => $value) {

                $result[$value['modelCode']] = 0;
            }
        }

        self::returnMsg(200, $result);
    }
}