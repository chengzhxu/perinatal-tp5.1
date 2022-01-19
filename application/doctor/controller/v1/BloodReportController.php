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


use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\BloodSugarService;
use app\common\service\SignService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\InterventionModel;
use app\doctor\validate\BloodReportValidate;
use app\utils\BaseUtil;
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
        $list = $bloodSugarModel->bloodSugarList($consumerId, ['report.is_send' => $type == 0 ? $type : 1], $page, $pageSize);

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

    public function operationReportByDoctor(Request $request)
    {
        $param = $request->put();
        $bloodReportValidate = new BloodReportValidate();
        // 校验 不合法添加信息
        if (!$bloodReportValidate->scene('operationReport')->check($param)) {

            self::returnMsg(4400, [], $bloodReportValidate->getError());
        }

        $intervention = new InterventionModel();
        $consumerInfo = $intervention->selectConsumerInfo($param['consumerId']);
        if (empty($consumerInfo) || $consumerInfo == null) {
            self::returnMsg(5601);
        }
        $weiXin = new Weixin();
        $report = $weiXin->queryCommon('t_blood_report', ['id' => $param['reportId'], 'is_delete' => 0], '*');
        if (empty($report)) {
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

        $update = [];
        if ($report['hospital_name'] == null) $update['hospital_name'] = $param['hospitalName'];
        if ($report['outpatient_name'] == null) $update['outpatient_name'] = $param['outpatientName'];

        switch ($param['operationType']) {
            case 1 : $update['is_print'] = 1;break;
            case 2 :
                if ($report['sender'] == null) $update['sender'] = $this->userInfo['id'];
                $update['is_send'] = 1;
                $array = [
                    'keyword1' => $consumerInfo['realName'],
                    'keyword2' => date('Y-m-d H:i', time()),
                ];
                $url = $param['reportId'];
                $send = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, 'blood_report_template', $param['consumerId'], $url);
                if (!empty($send) && $send['messageId'] != '') {
                    $signService = new SignService();
                    $signService->operationSign($param['consumerId'], $param['reportId'], 8, 0, $send['messageId']);
                }
                break;
            case 0 :
                break;
            default :
                self::returnMsg(4400);
        }
        if ($report['is_save'] == 0) {
            $update['is_save'] = 1;
            $update['doctor_advice'] = $param['doctorAdvice'];
        }

        $weiXin->updateCommon('t_blood_report', ['id' => $param['reportId']], $update);

        self::returnMsg();
    }
}