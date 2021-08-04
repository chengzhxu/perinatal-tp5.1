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
     * @author   zhd
     * @date     2019-07-13 12::07:30
     * @param
     * @name time
     * @return \think\response\Json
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

            if ($data['page'] == null) {
                $data['page'] = 1;
            }
            if ($data['pageSize'] == null) {
                $data['pageSize'] = 15;
            }
            $search = [];
            if (isset($data['hospitalName']) && $data['hospitalName'] != null) {
                $search[] = ['name', 'like', '%'.$data['hospitalName'].'%'];
            }
            if (isset($data['province']) && $data['province'] != null) {
                $search[] = ['province', '=', $data['province']];
            }
            if (isset($data['city']) && $data['city'] != null) {
                $search[] = ['city', '=', $data['city']];
            }

            $search[] = ['op_status', '=', '0'];
            $search[] = ['is_delete', '=', '0'];
            $res = model('Weixin')->selectCommon('t_hospital', $search, 'id,name', $data['page'], $data['pageSize']);

            self::returnMsg(200, $res);
        } elseif (request()->isOptions()) {

            self::returnMsg(200);
        } else {

            self::returnMsg(405);
        }
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-27 14:59:30
     * @param    * @param null $subType
     * @name       time
     * @param null $subType 字典目录code
     * @return \think\response\Json
     */
    public function selectDictItem($subType = null)
    {
        if (request()->isGet()) {
            $data = [
                'page'     => input('page'),
                'pageSize' => input('pageSize'),
            ];
            if ($subType == null || !isset($subType)) {
                self::returnMsg(4400);
            }

            if ($data['page'] == null) {
                $data['page'] = 1;
            }
            if ($data['pageSize'] == null) {
                $data['pageSize'] = 15;
            }

            $res = model('Weixin')->queryDataDict($subType, $data['page'], $data['pageSize']);

            self::returnMsg(200, $res);
        } elseif (request()->isOptions()) {

            self::returnMsg();
        } else {

            self::returnMsg(405);
        }
    }

    /**
     * 方法描述 查询医院的科室
     *
     * @author   zhd
     * @date     2019-09-30 10:36:30
     * @param
     */
    public function selectDepartment()
    {
        $data = [
            'hospitalId' => input('hospitalId'),
            'page'       => input('page'),
            'pageSize'   => input('pageSize'),
        ];
        if (empty($data) || $data['hospitalId'] == null) {
            self::returnMsg(4400);
        }

        $data['page'] = $data['page'] == null ? 1 : $data['page'];
        $data['pageSize'] = $data['pageSize'] == null ? 15 : $data['pageSize'];

        $selectModel = new SelectModel();
        $result = $selectModel->selectDepartment($data);

        self::returnMsg(200, $result);
    }

    public function getProvinceCity(Request $request)
    {

        $type = $request->get('type', 1);
        $province = $request->get('province', '');
        $city = $request->get('city', '');

        if ($city != '') {
            $bloodSugarModel = new BloodSugarModel();
            $city = $bloodSugarModel->selectCommon('t_hospital',
                [
                    ['city', 'like', '%' . $city . '%'],
                    ['is_delete', '=', 0],
                    ['op_status', '=', 0],
                ], 'city');
            self::returnMsg(200, $city);
        }
        $selectModel = new SelectModel();
        $result = [];
        switch ($type) {
            case 1 : $result = $selectModel->selectProvince();break;
            case 2 :
                if ($province == '') {
                    self::returnMsg(4400);
                }
                $result = $selectModel->selectCity($province);break;
            default :

        }

        self::returnMsg(200, $result);
    }
}