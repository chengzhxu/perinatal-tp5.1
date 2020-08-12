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
use app\consumer\model\MedicineModel;
use app\utils\Checkout;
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


}