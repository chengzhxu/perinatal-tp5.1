<?php

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\service\DataService;
use app\doctor\model\ClientModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\doctor\model\StudioModel;
use app\doctor\model\VisitModel;
use app\doctor\model\VisitRecordModel;
use app\doctor\model\WeightModel;
use app\doctor\service\MedicalCommunityService;
use app\utils\CommonUtil;
use app\utils\Constant;
use think\Request;

/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/24 16:44
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */
class ClientController extends UserInfoController
{

    /**
     * 方法描述 获取面板数据（初诊人数、随访管理待就诊人数、患者库总数量、体重异常人数）
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-08-24 16:48:30
     * @name time
     */
    public function getPanelData()
    {

        $outpatientId = $this->userInfo['relOutpatientId'];

        $result = [
            'bothManagement'   => 0,
            'visitManagement'  => 0,
            'noSignVisit'      => 0,
            'signVisit'        => 0,
            'weightWarningNum' => 0,
        ];
        // 获取初诊人数
        $row[]               = ['attention.attention_source', '=', $this->userInfo['relOutpatientId']];
        $studioModel         = new StudioModel();
        $countBothManagement = $studioModel->countBoth($row, []);

        if ( !empty($countBothManagement) && isset($countBothManagement[0])) {
            $result['bothManagement'] = $countBothManagement[0]['num'];
        }

        // 获取随访管理待就诊人数
        $visitModel            = new VisitModel();
        $date                  = date('Y-m-d', time());
        $dayNoSignNum          = $visitModel->countNum($outpatientId, $date, '%Y-%m-%d', ['is_sign' => 0]);
        $result['noSignVisit'] = $dayNoSignNum;

        // 查询今日随访总人数
        $signNum                   = $visitModel->countNum($outpatientId, $date, '%Y-%m-%d', []);
        $result['visitManagement'] = $signNum;

        // 计算 已就诊人数
        $result['signVisit'] = $signNum - $dayNoSignNum;

        $visitRecordModel          = new VisitRecordModel();
        $result['dayVisitNum']     = $visitRecordModel->countVisitNum($outpatientId, $date);    //今日复诊量
        $result['daySignVisitNum'] = $visitRecordModel->countUnVisitNum($outpatientId, $date);//今日预约到诊量

        // 计算体重异常的人数
        $clientModel                = new ClientModel();
        $weightWarningNum           = $clientModel->countWeightWarning($outpatientId);
        $result['weightWarningNum'] = isset($weightWarningNum[0]['total']) ? $weightWarningNum[0]['total'] : 0;

        //医共体引流数据
        list($mcConsumerCount, $mcReportCount) = (new MedicalCommunityService())->getWorkbenchMcData($this->userInfo['hospital_id']);
        $result['mcConsumerCount'] = $mcConsumerCount;
        $result['mcReportCount']   = $mcReportCount;

        $dataService                 = new DataService();
        $result['dayRegisterCount']  = $dataService->registerCount($this->userInfo['hospital_id'], 'day');
        $result['dayReportCount']    = $dataService->reportCount($this->userInfo['hospital_id'], 'day');
        $result['dayPushVisitCount'] = $dataService->visitCount($this->userInfo['hospital_id'], 'day');

        $model               = new Weixin();
        $flagWhere           = ['hospital_id' => $this->userInfo['hospital_id'], 'is_enable' => 1];
        $storeFlag           = $model->queryCommon('t_hospital_store_config', $flagWhere, 'id');
        $result['storeFlag'] = $storeFlag ? 1 : 0;              //商城标识

        $cageFlag           = $model->queryCommon('t_hospital_cage_config', $flagWhere, 'id');
        $result['cageFlag'] = $cageFlag ? 1 : 0;              //驾驶舱标识

        self::returnMsg(200, $result);
    }

    public function userStatus(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $consumerInfo = (new InterventionModel())->selectConsumerInfo($consumerId);

        if ($consumerInfo['groupLabel'] == NULL || $consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP) {
            $flag = 1;
        } else {
            $flag = 2;
        }

        self::returnMsg(200, ['flag' => $flag]);
    }


    /**
     * 记录医院服务到期提醒 log
     */
    public function rememberServiceRemind()
    {
        $doctorId   = $this->userInfo['id'];
        $hospitalId = $this->userInfo['hospital_id'];

        if ($doctorId && $hospitalId) {
            $model   = new Weixin();
            $nowTime = date('Y-m-d H:i:s');

            $params = [
                'hospital_id' => $hospitalId,
                'doctor_id'   => $doctorId
            ];
            $remind = $model->queryCommon('t_hospital_service_remind_log', $params, 'id');
            if (empty($remind)) {
                $params['remind_time'] = $nowTime;
                $model->insertCommon('t_hospital_service_remind_log', $params);
            } else {
                $model->updateCommon(
                    't_hospital_service_remind_log',
                    ['id' => $remind['id']],
                    ['remind_time' => $nowTime]
                );
            }
        }

        self::returnMsg(200, []);
    }
}
