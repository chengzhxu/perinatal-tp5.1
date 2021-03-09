<?php

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\doctor\model\ClientModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\JobModel;
use app\doctor\model\StudioModel;
use app\doctor\model\VisitModel;
use app\doctor\model\WeightModel;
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
     * @author   zhd
     * @date 2020-08-24 16:48:30
     * @name time
     * @param Request $request
     */
    public function getPanelData()
    {

        $result = [
            'bothManagement' => 0,
            'visitManagement' => 0,
            'diseaseGroup' => 0,
            'highRiskGroup' => 0,
            'lowRiskGroup' => 0,
            'otherDiseaseGroup' => 0,
            'nutritionalScreening' => 0,
            'patientManagement' => 0,
            'managementIng' => 0,
            'managementEd'  => 0,
        ];
        // 获取初诊人数
        $raw = '((consumerInfo.is_evaluation = 1) or (consumerInfo.is_evaluation = 0 and reject.id is not null))';
        $studioModel = new StudioModel();
        $countBothManagement =
            $studioModel->countBothManagement($this->userInfo['hospital_id'], $this->userInfo['department_id'], ['attention.attention_source' => $this->userInfo['relOutpatientId']], [], $raw);

        if (!empty($countBothManagement) && $countBothManagement['count'] != '') {
            $result['bothManagement'] = $countBothManagement['count'];
        }

        // 获取随访管理待就诊人数
        $outpatientId = $this->userInfo['relOutpatientId'];
        $visitModel = new VisitModel();
        $date = date('Y-m-d', time());
        // 计算今日预约量
        // $dayTotal = $visitModel->countNum($outpatientId, $date, '%Y-%m-%d', []);
        // 计算今日就诊量
        $dayNoSignNum = $visitModel->countNum($outpatientId, $date, '%Y-%m-%d', ['is_sign' => 0]);
        $result['visitManagement'] = $dayNoSignNum;

        // 获取患者库总数量
        $patient = [
            'hospitalId' => $this->userInfo['hospital_id'],
            'departmentId' => $this->userInfo['department_id'],
            'page' => 1,
            'pageSize' => 15,
        ];

        $patientObject = $studioModel->countMotherListAll($patient, '', []);
        $result['patientManagement'] = $patientObject[0]['num'];

        /** 查询用户分组信息 */
        $groupManagement =
            $studioModel->selectGroupManagement($this->userInfo['hospital_id'], $this->userInfo['department_id']);

        if (!empty($groupManagement)) {
            foreach ($groupManagement as $item => $value) {

                $result[CommonUtil::toCamelCase($value['groupLabel'])] = $value['countNum'];
            }
        }

        /** 查询结束管理的用户数 */
        //$patientObjectEd = $studioModel->countMotherListAdmin($patient, '', '');
        //$patientArrayEd = $patientObjectEd->toArray();

        /*$result['managementIng'] = $patientObjectEd[0]['total'];
        $result['managementEd'] = $result['patientManagement'] - $result['managementIng'];*/

        /** 筛查次数 */
        $clientModel = new ClientModel();
        $screeningList = $clientModel->getScreeningNum($this->userInfo['relOutpatientId']);
        $screenArray = [];
        if (empty($screeningList)) {
            $screeningNum = 0;
        } else {
            foreach ($screeningList as $item => $value) {
                array_push($screenArray, $value['consumerId']);
            }

            $screeningNum = count($screenArray);
        }

        $result['nutritionalScreening'] = $screeningNum;

        /** 24/72小时膳食回顾法 使用人数 */
        $accurateList = $clientModel->countAccurateNum($this->userInfo['hospital_id'], $this->userInfo['department_id']);
        $accurateArray = [];
        if (empty($accurateList)) {
            $accurateNum = 0;
        } else {
            foreach ($accurateList as $item => $value) {
                array_push($accurateArray, $value['consumerId']);
            }

            $accurateNum = count($accurateArray);
        }
        $result['accurateNum'] = $accurateNum;

        // 计算ffq和24小时去重后的数量
        $sum = array_merge($screenArray, $accurateArray);
        if (empty($sum)) {
            $sum = 0;
        } else {
            $sum = count(array_unique($sum));
        }

        $result['ffqAndAccurate'] = $sum;

        // 查询体重信息
        $weightModel = new WeightModel();
        $weightData = $weightModel->countWeightList($this->userInfo['relOutpatientId'], '1=1', '1=1', '1=1');

        $result['weightSum'] = $weightData;
        $result['weightException'] = 0;

        self::returnMsg(200, $result);
    }

    public function userStatus(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $consumerInfo = (new InterventionModel())->selectConsumerInfo($consumerId);

        if ($consumerInfo['groupLabel'] == null || $consumerInfo['groupLabel'] == Constant::LOW_RISK_GROUP) {
            $flag = 1;
        } else {
            $flag = 2;
        }

        self::returnMsg(200, ['flag' => $flag]);
    }
}
