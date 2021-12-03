<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/11/22 17:45
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\WxUserInfoModel;
use app\common\service\BloodSugarService;
use app\consumer\model\BloodSugarModel;
use app\utils\RemarkUtil;
use think\Request;

class BloodReportController extends UserInfoController
{

    /**
     * 方法描述 血糖报告列表
     *
     * @author   zhd
     * @date 2021-11-23 13:45:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function bloodReportListByDoctor(Request $request)
    {

        $consumerId = $request->get('consumerId');
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $type = $request->get('type', 0);
        /** 校验签名 */
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $bloodSugarModel = new BloodSugarModel();
        $list = $bloodSugarModel->bloodSugarList($consumerId, $type, $page, $pageSize);

        self::returnMsg(200, $list);
    }

    /**
     * 方法描述 血糖报告
     *
     * @author   zhd
     * @date 2021-11-23 13:45:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function bloodReportDetailByDoctor(Request $request, BloodSugarService $bloodSugarService)
    {

        $reportId = $request->get('reportId', '');
        if ($reportId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $report = $bloodSugarService->reportDetail($reportId);

        self::returnMsg(200, $report);
    }

    public function operationReport(Request $request)
    {

        $reportId = $request->put("reportId", '');
        if ($reportId == '') {
            self::returnMsg(4400);
        }

        $update = [];
        $request->put('operationType', '');
    }
}