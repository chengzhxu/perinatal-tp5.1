<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/26 11:31
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\doctor\model\OutpatientModel;
use app\utils\RemarkUtil;
use think\Request;

class OutpatientController extends UserInfoController
{

    /**
     * 方法描述 主诊组列表
     *
     * @author   zhd
     * @date 2021-08-26 13:51:30
     * @name time
     * @param Request $request
     */
    public function attendingGroupList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__)
        );

        $outpatientModel = new OutpatientModel();
        $attendingGroup = $outpatientModel->attendingGroup($this->userInfo['relOutpatientId']);

        self::returnMsg(200, $attendingGroup);
    }


    /**
     * 方法描述 医生列表
     *
     * @author   zhd
     * @date 2021-08-26 13:52:30
     * @name time
     * @param Request $request
     */
    public function doctorList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__)
        );

        $outpatientModel = new OutpatientModel();
        $doctorList = $outpatientModel->doctorList($this->userInfo['hospital_id'], $this->userInfo['department_id']);

        self::returnMsg(200, $doctorList);
    }
}