<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/9 19:22
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\admin\model\HospitalModel;
use app\common\model\SysDictModel;
use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use think\Request;

class ColumnController extends UserInfoController
{

    /**
     * 方法描述 获取医院列表列权限
     *
     * @author   zhd
     * @date 2020-09-09 17:23:30
     * @param $request
     * @name time
     * @return array
     */
    public function getHospitalColumn(Request $request)
    {

        $hospitalModel = new HospitalModel();
        $columnList = $hospitalModel->getHospitalColumn($this->userInfo['hospital_id']);
        $result = [];
        if (!empty($columnList)) {
            foreach ($columnList as $item => $value) {
                $result[$value['modelCode']] = 1;
            }
        } else {
            $sysDictModel = new SysDictModel();
            $list = $sysDictModel->commonDict('default_hospital_column');
            if (!empty($list)) {
                foreach ($list as $item => $value) {
                    $result[$value['code']] = 1;
                }
            }
        }

        $bloodSugarModel = new BloodSugarModel();
        $listAll = $bloodSugarModel->selectCommon('t_admin_column_permissions', ['is_delete' => 0], 'model_code modelCode');

        foreach ($listAll as $item => $value) {
            if (!isset($result[$value['modelCode']])) {
                $result[$value['modelCode']] = 0;
            }
        }

        self::returnMsg(200, $result);
    }

}