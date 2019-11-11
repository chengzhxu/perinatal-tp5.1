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
use app\consumer\model\BiochemicalModel;
use app\consumer\validate\BiochemicalValidate;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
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
     * @author   zhd
     * @date     2019-10-21 16:50:30
     * @param
     * @name time
     */
    public function selectBiochemicalList(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $biochemicalModel = new BiochemicalModel();

        $data = [
            'results.consumer_id' => $userInfo['id'],
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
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
     * @author   zhd
     * @date     2019-10-21 16:50:30
     * @param    Request $request
     * @name             time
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
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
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
            'results.report_date' => $data['reportDate'],
            'report.report_code'  => $data['reportCode'],
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);
        if (!empty($indicatorInfo)) {
            foreach ($indicatorInfo as $item => $value) {
                if ($value['userResultValue'] == '0.00'){
                    $indicatorInfo[$item]['userResultValue'] = "";
                }

            }
        }

        self::returnMsg(200, $indicatorInfo);
    }

    /**
     * 方法描述 修改用户的生化指标
     *
     * @author   zhd
     * @date     2019-10-21 18:44:30
     * @param    Request $request
     * @name             time
     */
    public function updateBiochemicalIndicatorInfo(Request $request)
    {

        $data = $request->put();
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        if ($data['reportDate'] == null || !isset($data['indicatorList'])) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $weiXin = new Weixin();
        foreach ($data['indicatorList'] as $item => $value) {
            $weiXin->updateCommon(
                't_biochemical_results',
                [
                    'consumer_id'    => $userInfo['id'],
                    'indicator_code' => $value['indicatorCode'],
                    'report_date'    => $data['reportDate'],
                    'is_delete'      => 0,
                    'op_status'      => 0,
                ],
                ['user_result_value' => $value['value'], 'value_unit' => $value['valueUnit']]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述 新增生化指标报告
     *
     * @author   zhd
     * @date     2019-10-22 10:21:30
     * @name          time
     * @param Request $request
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
        if (!isset($data['indicatorList']) || $data['indicatorList'] == null) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $biochemicalModel = new BiochemicalModel();
        $where = [
            'results.consumer_id' => $userInfo['id'],
            'results.report_date' => $data['reportDate'],
            'report.report_code'  => $data['reportCode'],
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        /** 查询今日是否已经添加郭相应的测评 */
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);
        if (!empty($indicatorInfo) || $indicatorInfo != null) {
            self::returnMsg(6201);
        }

        $weiXin = new Weixin();
        foreach ($data['indicatorList'] as $item => $value) {
            $weiXin->insertCommon(
                't_biochemical_results',
                [
                    'consumer_id'       => $userInfo['id'],
                    'indicator_code'    => $value['indicatorCode'],
                    'report_date'       => $data['reportDate'],
                    'user_result_value' => $value['value'],
                    'value_unit'        => $value['valueUnit'],
                ]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述 删除生化指标(修改指标状态)
     *
     * @author   zhd
     * @date     2019-10-22 13:57:30
     * @name          time
     * @param Request $request
     */
    public function deleteBiochemicalIndicatorInfo(Request $request)
    {
        $data = $request->put();
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        if ($data['reportDate'] == null || $data['reportCode'] == null) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $where = [
            'results.consumer_id' => $userInfo['id'],
            'results.report_date' => $data['reportDate'],
            'report.report_code'  => $data['reportCode'],
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        $biochemicalModel = new BiochemicalModel();
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);

        $weiXin = new Weixin();
        foreach ($indicatorInfo as $item => $value) {
            $weiXin->updateCommon(
                't_biochemical_results',
                [
                    'consumer_id'    => $userInfo['id'],
                    'indicator_code' => $value['indicatorCode'],
                    'report_date'    => $data['reportDate'],
                    'is_delete'      => 0,
                    'op_status'      => 0,
                ],
                ['op_status' => 1, 'op_update_time' => date('Y-m-d H:i:s', time())]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询报告类型列表
     *
     * @author   zhd
     * @date     2019-10-28 11:09:30
     * @param
     * @name time
     */
    public function selectReportList(Request $request)
    {
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 99);

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $reportList = $weiXin->selectCommon(
            't_biochemical_report',
            ['is_delete' => 0, 'op_status' => 0],
            'report_name reportName,report_type reportType,report_code reportCode,thumb_url thumbUrl',
            $page,
            $pageSize,
            'sort'
        );

        self::returnMsg(200, $reportList);
    }
}