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

use app\common\model\Weixin;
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
     * @param    $request
     * @name time
     * @return array
     * @author   zhd
     * @date     2020-07-28 17:45:30
     */
    public function getDoctorPermissionsList(Request $request)
    {
        $permissionsList = (new PermissionsService())->getDoctorPermissions(['doctorInfo.id' => $this->userInfo['id']]);

        $weixin = new Weixin();
        //驾驶舱标识
        $flagWhere = ['hospital_id' => $this->userInfo['hospitalId'], 'is_enable' => 1];
        $cageFlag = $weixin->queryCommon('t_hospital_cage_config', $flagWhere, 'id');
        $permissionsList['cage_flag'] = $cageFlag ? 1 : 0;

        $loseWeight = $weixin->queryCommon('t_hospital_permissions', ['hospital_id' => $this->userInfo['hospital_id'], 'is_delete' => 0, 'permissions_code' => 'hospital_lose_weight_permission'], 'id');
        $permissionsList['lose_weight'] = empty($loseWeight) ? 0 : 1;

        self::returnMsg(200, $permissionsList);
    }
}