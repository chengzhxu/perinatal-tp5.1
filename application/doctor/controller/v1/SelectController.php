<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/13 11:40
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\SelectModel;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;
use think\Validate;

class SelectController
{

    use Send;

    /**
     * 方法描述 查询医院列表
     *
     * @param
     * @name time
     * @return \think\response\Json
     * @author   zhd
     * @date     2019-07-13 12::07:30
     */
    public function selectHospital()
    {
        if (request()->isGet()) {
            $data = [
                'page'         => input('page'),
                'pageSize'     => input('pageSize'),
                'hospitalName' => input('hospitalName'),
                'province'     => input('province'),
                'city'         => input('city'),
            ];
            trace($data);

            if ($data['page'] == NULL) {
                $data['page'] = 1;
            }
            if ($data['pageSize'] == NULL) {
                $data['pageSize'] = 15;
            }
            $search = [];
            if (isset($data['hospitalName']) && $data['hospitalName'] != NULL) {
                $search[] = ['name', 'like', '%' . $data['hospitalName'] . '%'];
            }
            if (isset($data['province']) && $data['province'] != NULL) {
                $search[] = ['province', '=', $data['province']];
            }
            if (isset($data['city']) && $data['city'] != NULL) {
                $search[] = ['city', '=', $data['city']];
            }

            $search[] = ['op_status', '=', '0'];
            $search[] = ['is_delete', '=', '0'];
            $res      = model('Weixin')->selectCommon('t_hospital', $search, 'id,name', $data['page'], $data['pageSize']);

            self::returnMsg(200, $res);
        } else if (request()->isOptions()) {

            self::returnMsg(200);
        } else {

            self::returnMsg(405);
        }
    }

    /**
     * 方法描述
     *
     * @param    * @param null $subType
     * @name       time
     * @param null $subType 字典目录code
     * @return \think\response\Json
     * @author   zhd
     * @date     2019-07-27 14:59:30
     */
    public function selectDictItem($subType = NULL)
    {
        if (request()->isGet()) {
            $data = [
                'page'     => input('page'),
                'pageSize' => input('pageSize'),
            ];
            if ($subType == NULL || !isset($subType)) {
                self::returnMsg(4400);
            }

            if ($data['page'] == NULL) {
                $data['page'] = 1;
            }
            if ($data['pageSize'] == NULL) {
                $data['pageSize'] = 15;
            }

            $where = [];
            if ($subType == 'user_duty') {
                $where[] = ['di.item_key', '<>', Constant::MEDICAL_COMMUNITY_DEFAULT_CODE];
            }

            $res = (new Weixin())->queryDataDict($subType, $data['page'], $data['pageSize'], 'asc', $where);

            self::returnMsg(200, $res);
        } else if (request()->isOptions()) {

            self::returnMsg();
        } else {

            self::returnMsg(405);
        }
    }

    /**
     * 方法描述 查询医院的科室
     *
     * @param
     * @author   zhd
     * @date     2019-09-30 10:36:30
     */
    public function selectDepartment()
    {
        $data = [
            'hospitalId' => input('hospitalId'),
            'page'       => input('page'),
            'pageSize'   => input('pageSize'),
        ];
        if (empty($data) || $data['hospitalId'] == NULL) {
            self::returnMsg(4400);
        }

        $data['page']     = $data['page'] == NULL ? 1 : $data['page'];
        $data['pageSize'] = $data['pageSize'] == NULL ? 15 : $data['pageSize'];

        $selectModel = new SelectModel();
        $result      = $selectModel->selectDepartment($data);

        self::returnMsg(200, $result);
    }

    public function getProvinceCity(Request $request)
    {

        $type     = $request->get('type', 1);
        $province = $request->get('province', '');
        $city     = $request->get('city', '');

        $selectModel = new SelectModel();
        if ($city != '') {
            $result = $selectModel->getCity($city);
            self::returnMsg(200, $result);
        }

        $result = [];
        switch ($type) {
            case 1 :
                $result = $selectModel->selectProvince();
                break;
            case 2 :
                if ($province == '') {
                    self::returnMsg(4400);
                }
                $result = $selectModel->selectCity($province);
                break;
            default :

        }

        self::returnMsg(200, $result);
    }
}