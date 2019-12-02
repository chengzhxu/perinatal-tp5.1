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


use app\doctor\model\SelectModel;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Validate;

class SelectController extends UserInfoController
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
            /** 校验签名 */
            self::checkSign(
                $this->userInfo['unionid'],
                $this->userInfo['openid'],
                __METHOD__,
                0,
                RemarkUtil::remark(__FUNCTION__),
                0
            );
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
                $search[] = ['city', '=', $data['city'].'市'];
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

            /** 校验签名 */
            self::checkSign(
                $this->userInfo['unionid'],
                $this->userInfo['openid'],
                __METHOD__,
                0,
                RemarkUtil::remark(__FUNCTION__).'-'.$subType,
                0
            );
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
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $data['page'] = $data['page'] == null ? 1 : $data['page'];
        $data['pageSize'] = $data['pageSize'] == null ? 15 : $data['pageSize'];

        $selectModel = new SelectModel();
        $result = $selectModel->selectDepartment($data);

        self::returnMsg(200, $result);
    }
}