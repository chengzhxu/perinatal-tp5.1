<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/10/21 16:49
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\BioChemicalService;
use app\common\service\DeliveryService;
use app\consumer\model\BiochemicalModel;
use app\consumer\validate\BiochemicalValidate;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Db;
use think\Request;

/**
 * Class BiochemicalController 医生端生化指标
 *
 * @package app\consumer\controller\v1
 */
class BiochemicalController extends UserInfoController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 查询生化指标列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-10-21 16:50:30
     */
    public function selectBiochemicalList(Request $request)
    {
        /** 获取当前用户信息 */
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);
        $reportCode = $request->get('reportCode', '');

        /** 获取查询时间 */
        $startTime = $request->get('startTime');
        $endTime = $request->get('endTime');

        /** 获取时间列表 */
        //$timeType = $request->get('timeType');

        $consumerId = $request->get('consumerId');
        if ($consumerId == NULL) {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $biochemicalModel = new BiochemicalModel();

        $data = [
            'results.consumer_id' => $consumerId,
            'results.delivery_id' => $birthId,
            'report.is_delete' => 0,
            'report.op_status' => 0,
            'results.is_delete' => 0,
            'results.op_status' => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        if ($reportCode != '') {
            $data['report.report_code'] = $reportCode;
        }
        $str = '';
        /*if ($timeType != null) {
            switch ($timeType) {
                // 1个月内
                case 1:
                    $time = date("Y-m-d", strtotime("-1 month"));
                    break;
                case 2:
                    $time = date("Y-m-d", strtotime("-3 month"));
                    break;
                case 3:
                    $time = date("Y-m-d", strtotime("-6 month"));
                    break;
                default:
                    $time = '';
            }
            $str = "results.report_date >= "."'".$time."'";
        }*/

        if ($startTime != NULL) {
            $str .= "results.report_date >= " . "'" . $startTime . "'";
        }
        if ($startTime != NULL && $endTime != NULL) {
            $str .= "and results.report_date <= " . "'" . $endTime . "'";
        }
        if ($startTime == NULL && $endTime != NULL) {
            $str .= "results.report_date <= " . "'" . $endTime . "'";
        }

        /** 查询数据列表 */
        $biochemicalList = $biochemicalModel->selectBiochemicalList($data, $str, $page, $pageSize);
        $array = $biochemicalList->toArray();

        /** count 数据总量 */
        $countBiochemicalList = $biochemicalModel->countBiochemicalList($data, $str);

        self::returnMsg(
            200,
            ['page' => getPage($page, $pageSize, $countBiochemicalList['countNum']), 'data' => $array['data']]
        );
    }

    /**
     * 方法描述  查询生化指标信息
     *
     * @param Request $request
     * @name             time
     * @author   zhd
     * @date     2019-10-21 16:50:30
     */
    public function selectBiochemicalIndicatorInfo(Request $request)
    {

        $data = $request->get();
        $biochemicalValidate = new BiochemicalValidate();
        if (!$biochemicalValidate->scene('check2')->check($data)) {
            self::returnMsg(4400, [], $biochemicalValidate->getError());
        }

        $consumerId = $request->get('consumerId');
        if ($consumerId == NULL) {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $biochemicalModel = new BiochemicalModel();
        $where = [
            'results.consumer_id' => $consumerId,
            'results.delivery_id' => $birthId,
            'results.report_date' => $data['reportDate'],
            'results.report_time' => empty($data['reportTime']) ? null : $data['reportTime'],
            'report.report_code' => $data['reportCode'],
            'report.is_delete' => 0,
            'report.op_status' => 0,
            'results.is_delete' => 0,
            'results.op_status' => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);

        if (!empty($indicatorInfo)) {
            foreach ($indicatorInfo as $item => $value) {
                if ($value['userResultValue'] == '0.00') {
                    $indicatorInfo[$item]['userResultValue'] = "";
                }

            }
        }

        self::returnMsg(200, $indicatorInfo);
    }

    /**
     * 方法描述 查询报告类型列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-10-28 11:09:30
     */
    public function selectReportList(Request $request)
    {
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 99);
        $consumerId = $request->get('consumerId');

        if ($consumerId == NULL) self::returnMsg(4400);

        $model = new Weixin();
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if ($birthId) {
            $deliveryWhere = ['id' => $birthId, 'is_delete' => 0];
            $delivery = $model->queryCommon('t_delivery_result', $deliveryWhere, 'is_born, pregnancy_date');
            if (!$delivery) self::returnMsg(710001, [], '没有找到对应的胎次信息');
//            $pregnancyState = $delivery['is_born'] == 1 ? Constant::PREGNANCY_STATE[0] : Constant::PREGNANCY_STATE[1];
//            $lastMenstrual  = $delivery['pregnancy_date'];
        } else {
//            $consumer       = $model->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'pregnancy_state, last_menstrual');
//            $pregnancyState = $consumer['pregnancy_state'];
//            $lastMenstrual  = $consumer['last_menstrual'];
        }

//        $gestationAge = week($lastMenstrual, '', 1);

        $where = [
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
        ];
        //超声只允许 ≥ 24孕周用户使用
//        if ($pregnancyState == Constant::PREGNANCY_STATE[0] || $gestationAge < 24) {
//            $where[] = ['report_code', '<>', Constant::BIOCHEMICAL_ULTRASONIC_CODE];
//        }

        $weiXin = new Weixin();
        $reportList = $weiXin->selectCommon(
            't_biochemical_report',
            $where,
            'report_name reportName,report_type reportType,report_code reportCode,doctor_pc_thumb_url thumbUrl',
            $page,
            $pageSize,
            'sort'
        );

        self::returnMsg(200, $reportList);
    }

    /**
     * 方法描述 获取生化指标类型列表数据
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-08-31 17:23:30
     * @name time
     */
    public function getBiochemicalList(Request $request)
    {
        $consumerId = $request->get('consumerId', '');
        $reportCode = $request->get('reportCode', '');
        $birthId = $request->get('deliveryId', '');
        if (!$consumerId) self::returnMsg(4400);

        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        list($pregnancyDate, $deliveryDate) = (new DeliveryService())->findDeliveryCycle($birthId);

        $biochemicalModel = new \app\doctor\model\BiochemicalModel();
        $where = [
            ['results.consumer_id', '=', $consumerId],
            ['results.delivery_id', '=', $birthId],
            ['report.is_delete', '=', 0],
            ['report.op_status', '=', 0],
            ['results.is_delete', '=', 0],
            ['results.op_status', '=', 0],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
        ];
        if ($reportCode) $where[] = ['report.report_code', '=', $reportCode];
        if ($pregnancyDate) $where[] = ['results.report_date', '>=', $pregnancyDate];
        if ($deliveryDate) $where[] = ['results.report_date', '<=', $deliveryDate];
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicator($where);

        $result = [];
        $return = [];
        if (!empty($indicatorInfo)) {
            foreach ($indicatorInfo as $value) {
                if (substr($value['userResultValue'], -2) == '00') {

                    $value['userResultValue'] = round($value['userResultValue']);
                }

                if (substr($value['userResultValue'], -1) == '0' && substr($value['userResultValue'], -2) != '00') {
                    $value['userResultValue'] = round($value['userResultValue'], 1);
                }

                $item = [
                    'userResultValue' => $value['userResultValue'],
                    'valueUnit' => $value['valueUnit'],
                    'indicatorCode' => $value['indicatorCode'],
                    'indicatorName' => $value['indicatorName'],
                    'referenceValue' => $value['referenceValue'],
                    'highStandard' => $value['highStandard'],
                    'lowStandard' => $value['lowStandard'],
                ];
                $key = $value['reportDate'];
                if (in_array($value['reportCode'], ['urine_ketone_body', 'urinary_glucose']) && !empty($value['reportTime'])) {
                    $key = $value['reportTime'];
                }
                if (empty($result[$key][$value['reportCode']])) {
                    $row = [
                        'reportCode' => $value['reportCode'],
                        'reportName' => $value['reportName'],
                        'reportDate' => $value['reportDate'],
                        'reportTime' => $value['reportTime'],
                    ];
                    $result[$key][$value['reportCode']] = $row;
                }
                $result[$key][$value['reportCode']]['item'][] = $item;
                //超声检测 显示孕周
//                if ($reportCode == Constant::BIOCHEMICAL_ULTRASONIC_CODE && !empty($consumer['last_menstrual']) && empty($result[$value['reportDate']]['gestationAge'])) {
//                    $result[$value['reportDate']]['gestationAge'] = gestationalWeek($consumer['last_menstrual'], strtotime($value['reportDate']));
//                }
            }
            foreach ($result as &$row) {
                $return = array_merge($return, array_values($row));
            }

        }

        self::returnMsg(200, $return);
    }

    /**
     * 方法描述 新增生化指标报告
     *
     * @param Request $request
     * @author   zhd
     * @date     2021-04-23 11:50:30
     * @name          time
     */
    public function insertBiochemicalInfo(Request $request)
    {
        $data = $request->post();

        $biochemicalValidate = new BiochemicalValidate();
        if (!$biochemicalValidate->scene('checkInsert2')->check($data)) {
            self::returnMsg(4400, [], $biochemicalValidate->getError());
        }
        if (!isset($data['indicatorList']) || $data['indicatorList'] == NULL) {
            self::returnMsg(4400);
        }

        $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId']))
            ? $data['deliveryId'] : findConsumerLastDeliveryId($data['consumerId']);

        /** 添加生化指标信息 */
        $result = BioChemicalService::insertBiochemical($data, $data['consumerId'], $this->userInfo['id'], $birthId);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 方法描述 删除生化指标
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-04-23 11:53:30
     * @name time
     */
    public function deleteBiochemicalInfo(Request $request)
    {
        $data = $request->put();

        if ($data['reportDate'] == NULL || $data['reportCode'] == NULL) {
            self::returnMsg(4400);
        }

        $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId']))
            ? $data['deliveryId'] : findConsumerLastDeliveryId($data['consumerId']);

        /** 删除生化指标 */
        BioChemicalService::deleteBiochemical($data, $data['consumerId'], $birthId);

        self::returnMsg();
    }

    /**
     * 方法描述 修改生化指标
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-04-23 11:54:30
     * @name time
     */
    public function updateBiochemicalInfo(Request $request)
    {
        Db::startTrans();
        try {
            $data = $request->put();

            if ($data['reportDate'] == NULL || !isset($data['indicatorList'])) {
                self::returnMsg(4400);
            }

            $indicatorCodeArr = array_unique(array_column($data['indicatorList'], 'indicatorCode'));
            $indicatorScope = BioChemicalService::getBiochemicalScope($indicatorCodeArr);
            $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId']))
                ? $data['deliveryId'] : findConsumerLastDeliveryId($data['consumerId']);

            $weiXin = new Weixin();
            foreach ($data['indicatorList'] as $item => $value) {
                $scope = isset($indicatorScope[$value['indicatorCode']]) ? $indicatorScope[$value['indicatorCode']] : [];
                if ($scope && is_numeric($value['value'])) {
                    if ($value['value'] < $scope['lowVal'] || $value['value'] > $scope['highVal']) {
                        self::returnMsg(6205, [], $scope['name'] . '正确的输入范围为【' . $scope['lowVal'] . '--' . $scope['highVal'] . '】');
                    }
                }

                $weiXin->updateCommon(
                    't_biochemical_results',
                    [
                        'consumer_id' => $data['consumerId'],
                        'delivery_id' => $birthId,
                        'indicator_code' => $value['indicatorCode'],
                        'report_date' => $data['reportDate'],
                        'report_time' => empty($data['reportTime']) ? null : $data['reportTime'],
                        'is_delete' => 0,
                        'op_status' => 0,
                    ],
                    ['user_result_value' => $value['value'], 'value_unit' => $value['valueUnit']]
                );
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();

            self::returnMsg($e->getCode(), [], $e->getMessage());
        }

        self::returnMsg();
    }
}