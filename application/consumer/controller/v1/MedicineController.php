<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/11 18:24
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;


use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\MedicineModel;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class MedicineController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 添加用药方案
     *
     * @author   zhd
     * @date 2020-08-11 18:28:30
     * @name time
     * @param Request $request
     */
    public function operationMedicinePlan(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $param = $request->post();

        $weiXin = new Weixin();

        // 1. 方案开始时间和结束时间不能为空
        if ($param['startDate'] == null || $param['endDate'] == null) {
            self::returnMsg(4400);
        }
        // 2. 用药记录不能为空
        if ($param['medicineRecords'] == null) {
            self::returnMsg(4400);
        }

        // 将之前所有的方案置为结束状态
        $weiXin->updateCommon('t_medicine_plan', ['consumer_id' => $userInfo['id'], 'is_delete' => 0], ['is_end' => 1]);

        $planId = $weiXin->insertCommon('t_medicine_plan',
            [
                'consumer_id' => $userInfo['id'],
                'start_date' => $param['startDate'],
                'end_date' => $param['endDate'],
            ]);

        $recordIdList = [];
        foreach ($param['medicineRecords'] as $item => $value) {
            $recordId = $weiXin->insertCommon('t_medicine_record',
                [
                    'plan_id' => $planId,
                    'consumer_id' => $userInfo['id'],
                    'use_time' => $value['useTime'],
                    'medicine_name' => $value['medicineName'],
                    'medicine_id' => $value['medicineId'],
                    'medicine_value' => $value['medicineValue'],
                    'medicine_unit' => $value['medicineUnit'],
                ]);
            $recordIdList[] = $recordId;
        }

        // 判断本次用药方案的开始时间是否在历史的方案时间范围内
        $medicineModel = new MedicineModel();
            $res = $medicineModel->getEndDate($userInfo['id'], $param['startDate']);

        $startDate = $param['startDate'];

        if (!empty($res) && $res['endDate'] != null) {
            $startDate = date('Y-m-d', strtotime('+1 day', strtotime($res['endDate'])));
        }

        while ($startDate != $param['endDate'] && strtotime($startDate) < strtotime($param['endDate'])) {
            foreach ($recordIdList as $item => $value) {
                $weiXin->insertCommon('t_medicine_user_record',
                    [
                        'consumer_id' => $userInfo['id'],
                        'record_id' => $value,
                        'record_date' => $startDate,
                    ]
                );
            }

            $startDate = date('Y-m-d', strtotime('+1 day', strtotime($startDate)));
        }

        // 将结束时间插入表数据
        foreach ($recordIdList as $item => $value) {
            $weiXin->insertCommon('t_medicine_user_record',
                [
                    'consumer_id' => $userInfo['id'],
                    'record_id' => $value,
                    'record_date' => $param['endDate'],
                ]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询用药记录
     *
     * @author   zhd
     * @date 2020-08-12 14:13:30
     * @name time
     * @param Request $request
     */
    public function queryMedicineRecord(Request $request)
    {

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

        // 获取查询数据的日期
        $date = $request->get('date', date('Y-m-d', time()));

        $medicineModel = new MedicineModel();
        $result = $medicineModel->queryMedicineRecord($userInfo['id'], $date);


        $array = [
            'recordList' => $result,
            'recordDate' => empty($result) ? '' : $result[0]['recordDate'],
        ];
        self::returnMsg(200, $array);
    }

    /**
     * 方法描述 查询用药计划列表
     *
     * @author   zhd
     * @date 2020-08-12 15:11:30
     * @name time
     * @param Request $request
     */
    public function getMedicinePlanList(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $medicineModel = new MedicineModel();
        $medicinePlanList = $medicineModel->getMedicinePlanList($userInfo['id']);

        $array = [
            'now' => [],
            'history' => [],
        ];

        if (!empty($medicinePlanList)) {
            foreach ($medicinePlanList as $item => $value) {
                if ($value['isEnd'] == 0 && time() >= strtotime($value['startDate']) && time() <= strtotime($value['endDate'])) {
                    $array['now'][] = $value;
                    unset($medicinePlanList[$item]);
                    break;
                }
            }

            $array['history'] = $medicinePlanList;
        }

        self::returnMsg(200, $array);
    }

    /**
     * 方法描述 查询药品列表
     *
     * @author   zhd
     * @date 2020-08-13 14:57:30
     * @name time
     * @param Request $request
     */
    public function getMedicineList(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 10);
        $search = $request->get("search", '');

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $map = [];
        if ($search != '') {
            $map[] = ['medicineList.medicine_name', 'like', "%" . $search. "%"];
        }

        $medicineModel = new MedicineModel();
        $result = $medicineModel->selectMedicineList($userInfo['id'], $map, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 添加自定义药品
     *
     * @author   zhd
     * @date 2020-08-13 14:24:30
     * @param $request
     * @name time
     */
    public function insertCustomMedicine(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $medicineName = $request->post('medicineName', '');
        if ($medicineName == '') {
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
        $weiXin->insertCommon('t_medicine_list', ['consumer_id' => $userInfo['id'], 'medicine_name' => $medicineName]);

        self::returnMsg();
    }

    /**
     * 方法描述 操作自定义药品
     *
     * @author   zhd
     * @date 2020-08-13 15:32:30
     * @name time
     * @param Request $request
     */
    public function operationCustomMedicine(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $param = $request->put();
        if (!isset($param['medicineId']) || $param['medicineId'] == '') {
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
        $weiXin->updateCommon('t_medicine_list', ['id' => $param['medicineId'], 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date ${DATE} ${TIME}
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function getMedicineRecord(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $date = $request->get("date", '');
        $recordCode = $request->get('recordCode', '');

        $resultId = $request->get('resultId', '');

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
            'result.is_delete'      => 0,
            'result.op_status'      => 0,
            'result.consumer_id'    => $userInfo['id'],
            'indicator.report_code' => $recordCode,
            'indicator.is_delete'   => 0,
            'indicator.op_status'   => 0,
        ];

        if ($resultId != '') {
            $where['result.id'] = $resultId;
        }

        $bloodSugarModel = new BloodSugarModel();
        // 若日期不等于空则为精确查询
        if ($date != '') {
            $where['record_date'] = $date;

            // 查询指定日期
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 1, 'result.record_target_date asc, result.id asc');
        } else {

            // 查询最近一天
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 0, 'result.record_target_date asc, result.id asc');
        }

        // 查询药品列表
        $medicine = $bloodSugarModel->selectCommon('t_medicine_list', [], 'id, medicine_name medicineName, medicine_general_name medicineGeneralName');

        $medicineList = [];
        foreach ($medicine as $item => $value) {
            $medicineList[$value['id']] = $value;
        }

        if (!empty($result)) {
            foreach ($result as $item => $value) {

                $result[$item]['recordTargetDate'] = date('H:i', strtotime($value['recordTargetDate']));
                $result[$item]['medicineId'] = $value['recordKey'];
                $result[$item]['recordKey'] = $medicineList[$value['recordKey']]['medicineName'];
            }

            self::returnMsg(200, $result);
        } else {
            self::returnMsg();
        }
    }
}