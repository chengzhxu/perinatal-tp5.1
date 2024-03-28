<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/12/4 11:13
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\service\DoctorOperationService;
use app\common\service\EventService;
use app\common\service\SignService;
use app\common\service\StandardRecordService;
use app\common\service\WeightService;
use app\doctor\service\WeightService as DWeightService;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\service\BirthService;
use app\consumer\service\ReportCollectService;
use app\doctor\model\InterventionModel;
use app\doctor\model\WeightModel;
use app\test\model\TestModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Request;

class WeightController extends UserInfoController
{

    /**
     * 方法描述 获取体重列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-04 14:49:30
     * @name time
     */
    public function getWeightList(Request $request)
    {

        $search = $request->get('search', '');
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);
        $weightStatus = $request->get("weightStatus", '');
        $bmiStatus = $request->get("bmiStatus", '');

        $raw = ' 1 = 1';
        if ($search != '') {
            $raw = 'consumerInfo.real_name like "%' . $search . '%"  or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $where = ' 1 = 1 ';
        $weightWhere = ' 1 = 1 ';
        if ($weightStatus != '') {
            switch ($weightStatus) {
                case 1 :
//                    $where .= ' and (warningPush.is_push = 0 or warningPush.is_push IS NULL) and warning.weight_warning = 1 ';
//                    $weightWhere .= ' and (tt.weightChange < tt.weightLowLimit or tt.weightChange > tt.weightUpperLimit) ';
                    $where .= ' and weightWarning = 2';
                    break;

                case 2 :
//                    $where .= ' and (warningPush.is_push = 1)';
                    $where .= ' and weightWarning = 1';
                    break;

                case 3 :
                    $where .= ' and weightWarning = 0';
//                    $where .= ' and (warningPush.is_push = 0 or warningPush.is_push IS NULL) and (warning.weight_warning = 0 or warning.weight_warning is null)';
                    break;
            }
        }

        $bmiWhere = ' 1=1 ';
        if ($bmiStatus != '') {
            $sc = 'round(consumerInfo.pregnancy_weight / ((consumerInfo.height / 100) * (consumerInfo.height / 100)), 2)';
            switch ($bmiStatus) {
                case 1 :
                    $bmiWhere = "{$sc} < 18.5";
                    break;
                case 2 :
                    $bmiWhere = "{$sc} >= 18.5 and {$sc} < 23.9";
                    break;
                case 3 :
                    $bmiWhere = "{$sc} >= 24 and {$sc} < 27.9";
                    break;
                case 4 :
                    $bmiWhere = "{$sc} >= 28";
                    break;
            }
        }

        $weightModel = new WeightModel();
        $weightList = $weightModel->getWeightList($this->userInfo['relOutpatientId'], $raw, $where, $weightWhere, $bmiWhere, $page, $pageSize);

//        $count = $weightModel->countWeightList($this->userInfo['relOutpatientId'], $raw, $where, $weightWhere, $bmiWhere);

        $weightArray = $weightList->toArray();
        $data = $weightArray['data'];

        if (!empty($data)) {
            $idList = array_column($data, 'consumerId');

            $pregnancyWeight = $weightModel->getPregnancyWeight($idList);
            $pregnancy = [];
            foreach ($pregnancyWeight as $value) {
                foreach ($data as $item) {
                    if ($value['deliveryId'] === $item['deliveryId']) {
                        $pregnancy[$value['consumerId']] = $value;
                        break;
                    }
                }
            }

            $birthService = new BirthService();
            $model = new Weixin();

            foreach ($data as $item => $value) {
                $data[$item]['age'] = $value['birthDate'] != NULL ? birthday($value['birthDate'], '-') : NULL;
                $data[$item]['gestationalWeek'] = gestationalWeek($value['lastMenstrual']);
                $bmi = sprintf("%.2f", CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']));
                $data[$item]['bmi'] = $bmi;
                if (isset($pregnancy[$value['consumerId']])) {
                    if ($pregnancy[$value['consumerId']]['weightChange'] == NULL) {
                        $data[$item]['weightChange'] = '未记录';
                        $data[$item]['weightWarningString'] = Constant::NO_WEEK_WEIGHT;
                    } else {
                        $data[$item]['weightChange'] = $pregnancy[$value['consumerId']]['weightChange'];
                    }
                    $data[$item]['weightLowLimit'] = $pregnancy[$value['consumerId']]['weightLowLimit'];
                    $data[$item]['weightUpperLimit'] = $pregnancy[$value['consumerId']]['weightUpperLimit'];
                }

                // 检查是否体重异常
                $exception = (new EventService())->sendEvent('check_weight_exception', ['consumerId' => $value['consumerId'], 'bmi' => $bmi]);
                $data[$item]['weightException'] = $exception['warningFlag'];

                if ($value['groupLabel'] != '') {
                    $data[$item]['groupLabelString'] = Constant::GROUP_LIST[$value['groupLabel']];
                } else {
                    $data[$item]['groupLabelString'] = '';
                }

                $birthService->initConsumerBirth($value['consumerId'], Constant::PREGNANCY_STATE[1], $value['lastMenstrual'], $model);
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $weightArray['total']), 'data' => $data]);
    }

    /**
     * 方法描述 体重报告信息
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-12-10 14:26:30
     */
    public function weightInfo(Request $request)
    {

        $consumerId = $request->get('consumerId', '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);

        $bmi = round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 2);

        // 取医生的医院信息，科室信息返回数据
        $hospitalName = model('Weixin')->queryCommon(
            't_hospital',
            ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
            'name hospitalName'
        );

        $result = [
            'userInfo' => [
                'realName' => $consumerInfo['realName'],
                'age' => birthday($consumerInfo['birthDate']),
                'profession' => $consumerInfo['profession'],
                'height' => $consumerInfo['height'],
                'pregnancyWeight' => $consumerInfo['pregnancyWeight'],
                'bmi' => $bmi,
                'outpatientName' => $this->userInfo['outpatientName'],
                'hospitalName' => $hospitalName['hospitalName'],
                'registrationNumber' => $consumerInfo['registrationNumber'],
                'groupLabel' => $consumerInfo['groupLabel'],
                'births' => $consumerInfo['births'],
                'gestationalWeek' => gestationalWeek($consumerInfo['lastMenstrual']),
            ],
        ];

        // 加入体重曲线信息
        $consumer = new WxConsumerInfoModel();
        $consumer->id = $consumerId;
        $consumer->height = $consumerInfo['height'];
        $consumer->pregnancy_weight = $consumerInfo['pregnancyWeight'];
        $consumer->last_menstrual = $consumerInfo['lastMenstrual'];
        $consumer->is_evaluation = $consumerInfo['isEvaluation'];
        $consumer->births = $consumerInfo['births'];
        //3.1 加入体重模块信息
        $standardRecordService = new StandardRecordService();
        $weightDate = $standardRecordService->weightReport($consumer, $bmi, date('Y-m-d', time()));

        $result['weight'] = $weightDate;

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 保存体重报告
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-10 15:11:30
     * @name time
     */
    public function saveWeightReport(Request $request)
    {

        $param = $request->post();

        if (!isset($param['consumerId']) || $param['consumerId'] == '') {
            self::returnMsg(4400);
        }

        // 查询孕妇信息
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($param['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);
        $gestationalWeek = gestationalWeek($consumerInfo['lastMenstrual']);
        $week = getGestationalWeek($consumerInfo['lastMenstrual'], date('Y-m-d', time()));
        $week = $week == 'mid' ? 'middle' : $week;

        $weiXin = new Weixin();
        if (!empty($param['reportId'])) {
            $reportId = $param['reportId'];
        } else {

            // 过滤空字符
            $param['dietAdvice'] = $this->filter($param['dietAdvice']);
            $param['otherDietAdvice'] = $this->filter($param['otherDietAdvice']);
            $param['sportAdvice'] = $this->filter($param['sportAdvice']);

            $reportId = $weiXin->insertCommon('t_weight_report',
                [
                    'consumer_id' => $param['consumerId'],
                    'delivery_id' => $birthId,
                    'record_date' => date('Y-m-d', time()),
                    'last_menstrual' => $consumerInfo['lastMenstrual'],
                    'current_group' => $consumerInfo['groupLabel'],
                    'current_gestational_week' => $gestationalWeek,
                    'current_births' => $consumerInfo['births'],
                    'during_pregnancy' => $week,
                    'diet_advice' => json_encode($param['dietAdvice'], JSON_UNESCAPED_UNICODE),
                    'other_diet_advice' => json_encode($param['otherDietAdvice'], JSON_UNESCAPED_UNICODE),
                    'sport_advice' => json_encode($param['sportAdvice'], JSON_UNESCAPED_UNICODE),
                    'doctor_advice' => $param['doctorAdvice'],
                    'is_save' => 1,
                    'saver' => $this->userInfo['id'],
                    'weight_curve' => json_encode($param['weightCurve'], JSON_UNESCAPED_UNICODE),
                    'message_array' => json_encode($param['messageArray'], JSON_UNESCAPED_UNICODE),
                    'weight_flag' => $param['weightFlag']
                ]
            );
            (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'weight', ['isSave' => 1], ['saver' => $this->userInfo['id']]);
        }

        switch ($param['type']) {
            // 打印报告
            case 2 :
                $weiXin->updateCommon('t_weight_report', ['id' => $reportId, 'is_delete' => 0], ['is_print' => 1]);
                (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'weight', ['isPrint' => 1]);
                $weiXin->insertCommon('t_log_print',
                    [
                        'consumer_id' => $param['consumerId'],
                        'delivery_id' => $birthId,
                        'doctor_id' => $this->userInfo['id'],
                        'report_type' => Constant::WEIGHT,
                        'report_id' => $reportId,
                    ]);
                break;

            // 发送报告
            case 3 :
                $weiXin->updateCommon('t_weight_report', ['id' => $reportId, 'is_delete' => 0], ['is_send' => 1, 'sender' => $this->userInfo['id']]);
                (new ReportCollectService())->syncReport($param['consumerId'], $reportId, 'weight', ['isSend' => 1, 'sender' => $this->userInfo['id']]);
                $array = [
                    'first' => CommonUtil::hideFirstWord($consumerInfo['realName']) . "的增重指导报告已生成",
                    'keyword1' => $this->userInfo['hospitalName'],
                    'keyword2' => '增重指导报告',
                    'keyword3' => $this->userInfo['outpatientName'] . '医生',
                    'keyword4' => date('Y-m-d H:i', time()),
                ];
                $send = BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::WEIGHT_REPORT_TEMPLATE, $param['consumerId'], $reportId);

                if (!empty($send) && $send['messageId'] != '') {
                    $signService = new SignService();
                    $signService->operationSign($param['consumerId'], $reportId, 7, 0, $send['messageId']);
                }
                break;
        }

        DoctorOperationService::doctorOperation(
            $consumerInfo,
            $this->userInfo['id'],
            'weight',
            Constant::INSTRUCT_TYPE[$consumerInfo['pregnancyState']]['weight'],
            $this->userInfo['relOutpatientId'],
            1);

        self::returnMsg(200, ['reportId' => $reportId]);
    }

    /**
     * 方法描述 获取体重记录列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-10 16:21:30
     * @name time
     */
    public function getWeightReportListByDoctor(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);

        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $WeightModel = new WeightModel();
        $where = ['report.consumer_id' => $consumerId, 'report.delivery_id' => $birthId];
        $data = $WeightModel->getWeightReportList($where, $page, $pageSize);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 查询体重报告详情
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-12-10 16:51:30
     * @name time
     */
    public function getWeightReportInfoByDoctor(Request $request)
    {

        $reportId = $request->get('reportId', '');
        $consumerId = $request->get('consumerId', '');

        if ($reportId == '') {
            self::returnMsg(4400);
        }

        $weightService = new WeightService();
        $result = $weightService->getWeightReportInfo($consumerId, $reportId);

        if (isset($result['weight']['weightInfo']['currentWeight'])) {
            $result['weight']['currentWeight'] = $result['weight']['weightInfo']['currentWeight'];
            unset($result['weight']['weightInfo']['currentWeight']);
        }

        // 取医生的医院信息，科室信息返回数据
        $hospitalName = model('Weixin')->queryCommon(
            't_hospital',
            ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
            'name hospitalName'
        );

        $result['userInfo']['outpatientName'] = $this->userInfo['outpatientName'];
        $result['userInfo']['hospitalName'] = $hospitalName['hospitalName'];

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 体重日历
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-12-14 15:32:30
     */
    public function weightCalendar(Request $request)
    {
        $date = $request->get("date", '');
        $consumerId = $request->get("consumerId", '');
        $birthId = $request->get("deliveryId", '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if ($date == '') {
            self::returnMsg(4400);
        }

        $list = ConsumerWeightRepo::getMonthWeight($consumerId, $date, $birthId);

        $data = ['list' => $list];

        $data['weightMethod'] = 0;

        self::returnMsg(200, $data);
    }


    /**
     * 方法描述 医生更新孕妈指定孕周体重
     *
     * @param id
     * @name consumerId
     * @name doctorId
     * @name weight
     * @author   kevin
     * @date 2022-03-24
     */
    public function updateWeightByDoctor(Request $request)
    {
        $params = $request->post();

        $params['doctorId'] = $this->userInfo['id'];
        $birthId = !empty($params['deliveryId']) ? $params['deliveryId'] : '';
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
        $result = (new ConsumerWeightRepo())->updateWeightByDate($params, $birthId);

        self::returnMsg($result['code'], [], $result['msg']);
    }


    /**
     * 体重曲线数据
     */
    public function getChartData(Request $request)
    {
        $consumerId = $request->get('consumerId', '');
        $deliveryId = $request->get('deliveryId', '');
        $date = $request->get('date', '');

        $consumerInfo = [];
        if ($consumerId) {
            $interventionModel = new InterventionModel();
            $field = "consumerInfo.id, consumerInfo.pregnancy_state, consumerInfo.last_menstrual, 
                consumerInfo.now_weight, consumerInfo.pregnancy_weight, consumerInfo.height, consumerInfo.birth_date";
            $consumerInfo = $interventionModel->selectConsumerInfo($consumerId, $field);
            if ($consumerInfo && $deliveryId) $consumerInfo['birthId'] = $deliveryId;
        }

        $result = (new ConsumerWeightRepo())->getChartData($consumerInfo, $date);

        self::returnMsg(200, $result);
    }

    private function filter($array)
    {

        $local = [];

        if (!empty($array)) {
            $local = [];
            foreach ($array as $item => $value) {
                if ($value != '') {
                    array_push($local, $value);
                }
            }
        }

        return $local;
    }




    /****** 医学减重食谱相关接口 ******/

    /**
     * 初始化医学减重报告
     */
    public function initLoseWeightReport(Request $request)
    {
        $data = $request->get();
        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($data['consumerId']);
        // 现在注册没选性别，后面注册添加后放开 强制修改为女性
        $consumerInfo['sex'] = 2;
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        if (Constant::PREGNANCY_STATE[1] == $consumerInfo['pregnancyState']) {
            self::returnMsg(4400, [], '请确认当前用户为非孕期');
        }
        $permission = (new Weixin())->queryCommon('t_hospital_permissions', ['hospital_id' => $this->userInfo['hospital_id'], 'is_delete' => 0, 'permissions_code' => 'hospital_lose_weight_permission'], '*');
        if (empty($permission)) {
            //没有权限
            self::returnMsg(200, ['noPermission' => true]);
        }
        $result = (new DWeightService())->initLoseWeightReport($consumerInfo, $data);

        self::returnMsg(200, $result);
    }

    /**
     * 根据热卡值查食谱
     */
    public function selectHotCardTemplate($hotCardValue)
    {
        $result = (new DWeightService())->selectHotCardTemplate($hotCardValue);
        self::returnMsg(200, $result);
    }

    /**
     * 保存减重报告
     */
    public function saveLoseWeightReport(Request $request)
    {
        $param = $request->post();
        if (!isset($param['consumerId']) || $param['consumerId'] == '') {
            self::returnMsg(4400);
        }

        // 查询孕妇信息
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($param['consumerId']);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        // 没reportId即保存报告，食谱不能为空
        if (empty($param['reportId']) && (empty($param['distributionList']) || empty($param['recipe']))) {
            self::returnMsg(4400, [], '食谱不能为空');
        }

        $reportId = (new DWeightService())->saveLoseWeightReport($consumerInfo, $param, $this->userInfo);
        self::returnMsg(200, ['reportId' => $reportId]);
    }

    /**
     * 根据reportId查询减重报告
     */
    public function queryLoseWeightReport(Request $request)
    {
        $reportId = $request->param('reportId', '');
        if (empty($reportId)) {
            self::returnMsg(4400);
        }
        $result = (new DWeightService())->requestLoseWeightReport($reportId, $this->userInfo);
        self::returnMsg($result['code'], $result['data'], $result['message']);
    }
}
