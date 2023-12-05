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

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\BioChemicalService;
use app\consumer\model\BiochemicalModel;
use app\consumer\validate\BiochemicalValidate;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Db;
use think\Exception;
use think\Request;

/**
 * Class BiochemicalController 妈妈端生化指标
 *
 * @package app\consumer\controller\v1
 */
class BiochemicalController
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
        $userInfo = $request->userInfo;
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);

        $biochemicalModel = new BiochemicalModel();

        $data = [
            'results.consumer_id' => $userInfo['id'],
            'results.delivery_id' => $userInfo['birthId'],
            'report.is_delete' => 0,
            'report.op_status' => 0,
            'results.is_delete' => 0,
            'results.op_status' => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        /** 查询数据列表 */
        $biochemicalList = $biochemicalModel->selectBiochemicalList($data, '', $page, $pageSize);
        $array = $biochemicalList->toArray();

        /** count 数据总量 */
        $countBiochemicalList = $biochemicalModel->countBiochemicalList($data, '');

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
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $biochemicalValidate = new BiochemicalValidate();
        if ($data['type'] == 0) {
            if (!$biochemicalValidate->scene('checkInsert')->check($data)) {
                self::returnMsg(4400, [], $biochemicalValidate->getError());
            }
        } else {
            if (!$biochemicalValidate->scene('check')->check($data)) {
                self::returnMsg(4400, [], $biochemicalValidate->getError());
            }
        }

        $biochemicalModel = new BiochemicalModel();
        // type == 0 新增类查询题目返回
        if ($data['type'] == 0) {
            $problemList = $biochemicalModel->selectBiochemicalProblem($data['reportCode']);

            foreach ($problemList as $item => $value) {
                $targetUnitArray = explode(',', $value['targetUnit']);
                if (count($targetUnitArray) == 1) {
                    $problemList[$item]['targetUnitArray'] = $targetUnitArray[0];
                } else {
                    $problemList[$item]['targetUnitArray'] = $targetUnitArray;
                }
            }

            self::returnMsg(200, $problemList);
        }
        $where = [
            'results.consumer_id' => $userInfo['id'],
            'results.delivery_id' => $userInfo['birthId'],
            'results.report_date' => $data['reportDate'],
            'report.report_code' => $data['reportCode'],
            'report.is_delete' => 0,
            'report.op_status' => 0,
            'results.is_delete' => 0,
            'results.op_status' => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        if (!empty($data['reportTime'])) {
            $where['results.report_time'] = $data['reportTime'];
        }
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
     * 方法描述 修改用户的生化指标
     *
     * @param Request $request
     * @name             time
     * @author   zhd
     * @date     2019-10-21 18:44:30
     */
    public function updateBiochemicalIndicatorInfo(Request $request)
    {
        Db::startTrans();
        try {
            $data = $request->put();
            /** 获取当前用户信息 */
            $userInfo = $request->userInfo;

            if ($data['reportDate'] == NULL || !isset($data['indicatorList'])) {
                self::returnMsg(4400);
            }

            $indicatorCodeArr = array_unique(array_column($data['indicatorList'], 'indicatorCode'));
            $indicatorScope = BioChemicalService::getBiochemicalScope($indicatorCodeArr);

            $weiXin = new Weixin();
            foreach ($data['indicatorList'] as $item => $value) {
                $scope = isset($indicatorScope[$value['indicatorCode']]) ? $indicatorScope[$value['indicatorCode']] : [];
                if ($scope && is_numeric($value['value'])) {
                    if ($value['value'] < $scope['lowVal'] || $value['value'] > $scope['highVal']) {
                        self::returnMsg(6205, [], $scope['name'] . '正确的输入范围为【' . $scope['lowVal'] . '--' . $scope['highVal'] . '】');
                    }
                }
                $where = [
                    'consumer_id' => $userInfo['id'],
                    'delivery_id' => $userInfo['birthId'],
                    'indicator_code' => $value['indicatorCode'],
                    'report_date' => $data['reportDate'],
                    'is_delete' => 0,
                    'op_status' => 0,
                ];
                if (!empty($data['reportTime'])) {
                    $where['report_time'] = $data['reportTime'];
                }

                $weiXin->updateCommon(
                    't_biochemical_results',
                    $where,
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

    /**
     * 方法描述 新增生化指标报告
     *
     * @param Request $request
     * @author   zhd
     * @date     2019-10-22 10:21:30
     * @name          time
     */
    public function insertBiochemicalIndicatorInfo(Request $request)
    {
        $data = $request->post();
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $biochemicalValidate = new BiochemicalValidate();
        if (!$biochemicalValidate->scene('checkInsert2')->check($data)) {
            self::returnMsg(4400, [], $biochemicalValidate->getError());
        }
        if (!isset($data['indicatorList']) || $data['indicatorList'] == NULL) {
            self::returnMsg(4400);
        }

        $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId'])) ? $data['deliveryId'] : $userInfo['birthId'];

        /** 添加生化指标信息 */
        $result = BioChemicalService::insertBiochemical($data, $userInfo['id'], NULL, $birthId);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 方法描述 删除生化指标(修改指标状态)
     *
     * @param Request $request
     * @author   zhd
     * @date     2019-10-22 13:57:30
     * @name          time
     */
    public function deleteBiochemicalIndicatorInfo(Request $request)
    {
        $data = $request->put();
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        if ($data['reportDate'] == NULL || $data['reportCode'] == NULL) {
            self::returnMsg(4400);
        }

        $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId'])) ? $data['deliveryId'] : $userInfo['birthId'];

        /** 删除生化指标 */
        BioChemicalService::deleteBiochemical($data, $userInfo['id'], $birthId);

        self::returnMsg();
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

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $weiXin = new Weixin();
        if ($birthId) {
            $deliveryWhere = ['id' => $birthId, 'is_delete' => 0];
            $delivery = $weiXin->queryCommon('t_delivery_result', $deliveryWhere, 'is_born, pregnancy_date');
            if (!$delivery) self::returnMsg(710001, [], '没有找到对应的胎次信息');
            $pregnancyState = $delivery['is_born'] == 1 ? Constant::PREGNANCY_STATE[0] : Constant::PREGNANCY_STATE[1];
            $lastMenstrual = $delivery['pregnancy_date'];
        } else {
            $pregnancyState = $userInfo['pregnancy_state'];
            $lastMenstrual = $userInfo['last_menstrual'];
        }
        $gestationAge = week($lastMenstrual, '', 1);

        $where = [
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
        ];
        //超声只允许 ≥ 24孕周用户使用
        if ($pregnancyState == Constant::PREGNANCY_STATE[0] || $gestationAge < 24) {
            $where[] = ['report_code', '<>', Constant::BIOCHEMICAL_ULTRASONIC_CODE];
        }

        $reportList = $weiXin->selectCommon(
            't_biochemical_report',
            $where,
            'report_name reportName,report_type reportType,report_code reportCode,thumb_url thumbUrl',
            $page,
            $pageSize,
            'sort'
        );

        self::returnMsg(200, $reportList);
    }
}