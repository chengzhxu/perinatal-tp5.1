<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/9
 * Time: 10:47
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\BloodSugarService;
use app\common\service\DeliveryService;
use app\common\service\PushService;
use app\consumer\model\BloodSugarModel;
use app\consumer\validate\BloodSugarValidate;
use app\doctor\service\BloodPressureService;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use function GuzzleHttp\Psr7\str;
use Monolog\Handler\IFTTTHandler;
use function PHPSTORM_META\elementType;
use think\Request;

class BloodSugarController extends UserInfoController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 查询食物记录信息
     *
     * @param Request $request
     * @name          time
     * @param Request $request
     * @author   zhd
     * @date     2020-07-09 10：31：30
     */
    public function queryFoodRecordForDoctor(Request $request)
    {
        $consumerId = $request->get("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $date = $request->get("date", '');
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $bloodSugarModel = new BloodSugarModel();

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $consumerId,
            'result.delivery_id' => $birthId,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        // 若日期不为空
        // 若date为空 则查询最后的记录时间
        if ($date == '') {
            $max = $bloodSugarModel->getMaxRecordTime($consumerId, $birthId);
            if (!empty($max)) {
                $date = $max['maxDate'];
            } else {
                self::returnMsg(200, $this->resentFiled([], "meals_record_plus"));
            }
        }

        $where['result.record_date'] = $date;

        $info = $bloodSugarModel->getDateRecordByFood($date, $consumerId, $birthId);
        if (!empty($info)) {

            if ($info[0]['report_code'] == "meals_record") {
                $where['indicator.report_code'] = "meals_record";

                $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
                self::returnMsg(200, $this->resentFiled($result, "meals_record"));
            } else {
                $where = [
                    'result.is_delete' => 0,
                    'indicator.is_delete' => 0,
                    'result.op_status' => 0,
                    'indicator.op_status' => 0,
                    'result.record_date' => $date,
                    'result.consumer_id' => $consumerId,
                    'result.delivery_id' => $birthId,
                    'indicator.report_code' => 'meals_record_plus',
                    'dict.code' => 'standard_food_unit',
                ];
                // 查询标准食物信息
                $standardFood = $bloodSugarModel->selectStandardFoodForPlus($where);

                // 查询营养补充剂信息
                $where['dict.code'] = 'nutrition_agent_unit';
                $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($where);

                self::returnMsg(200, $this->resentFiled(array_merge($standardFood, $nutritionAgent), "meals_record_plus"));
            }
        } else {

            self::returnMsg(200, $this->resentFiled($info, "meals_record_plus"));
        }
    }

    /**
     * 方法描述 查询饮食记录列表
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-09-23 18:51:30
     */
    public function queryFoodRecordList(Request $request)
    {
        $consumerId = $request->get('consumerId', '');
        $type = $request->get('type', '7');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $endDate = date('Y-m-d', time());
        $startDate = date('Y-m-d', strtotime('-' . $type . ' day', strtotime($endDate)));
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $bloodSugarModel = new BloodSugarModel();

        $where = [
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['result.is_delete', '=', 0],
            ['indicator.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $endDate],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['dict.code', '=', 'standard_food_unit'],
        ];
        // 查询标准食物信息
        $standardFood = $bloodSugarModel->selectStandardFoodForPlus($where);

        // 查询营养补充剂信息
        $where1 = [
            ['indicator.report_code', '=', 'meals_record_plus'],
            ['result.is_delete', '=', 0],
            ['indicator.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $endDate],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['dict.code', '=', 'nutrition_agent_unit'],
        ];
        $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($where1);
        $res = $this->resentFiledList(array_merge($standardFood, $nutritionAgent),
            "meals_record_plus", $startDate, $endDate, $consumerId, $birthId);

        krsort($res);

        //未食用 数据
        $noRecords = $bloodSugarModel->fetchNoRecord($startDate, $endDate, $consumerId, $birthId);
        foreach ($noRecords as $r) {
            $res[$r['record_date']][$r['record_type']]['noEat'] = 1;
        }

        self::returnMsg(200, $res);
    }


    /**
     * 方法描述 获取血糖记录信息 如传时期则查询指定日期的信息 如不传日期则查询最近一天的信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-09 10:14:30
     */
    public function queryRecodeInfoForDoctor(Request $request)
    {

        /** 查询数据时间 */
        $infoData = $request->get('date', '');

        /** 记录报告code类型 */
        $recordCode = $request->get('recordCode', '');

        /** 用户id */
        $consumerId = $request->get('consumerId', '');

        if ($consumerId == NULL) self::returnMsg(4400, [], '用户id不能为空');
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if ($recordCode == '') {

            self::returnMsg(4400, [], '记录报告类型不能为空');
        }

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $consumerId,
            'result.delivery_id' => $birthId,
            'indicator.report_code' => $recordCode,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        $bloodSugarModel = new BloodSugarModel();

        // 若日期不等于空则为精确查询
        if ($infoData != '') {
            $where['record_date'] = $infoData;

            // 查询指定日期
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
        } else {

            // 查询最近一天
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 0);
        }

        $resArray = $this->resentFiled($result, $recordCode);

        self::returnMsg(200, $resArray);
    }

    /**
     * 方法描述 查询 血糖表格
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020:05:11 10:14:30
     */
    public function queryBloodSugarTableForDoctor(Request $request)
    {

        $page = $request->get('page', '1');

        // 获取用户id
        $consumerId = $request->get('consumerId', '');

        // 获取请求类型
        $type = $request->get("type", 0);

        $startDateParam = $request->get("startDate", '');

        $endDateParam = $request->get("endDate", '');

        if ($consumerId == NULL) {

            self::returnMsg(4400, [], '用户id不能为空');
        }
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400, [], '记录报告类型不能为空');
        }

        $target = [];
        if ($startDateParam != '' && $endDateParam != '') {
            $target['startDate'] = $startDateParam;
            $target['endDate'] = $endDateParam;
        }

        $bloodSugarModel = new BloodSugarModel();
        if (empty($target)) {
            $endDate = date("Y-m-d", time());

            $where = [
                'result.is_delete' => 0,
                'result.op_status' => 0,
                'result.consumer_id' => $consumerId,
                'result.delivery_id' => $birthId,
                'indicator.report_code' => $recordCode,
                'indicator.is_delete' => 0,
                'indicator.op_status' => 0,
            ];
            $recordDate = $bloodSugarModel->querySpecifiedInfo($where, 'min(record_date) recordDateMin');

            if (!empty($recordDate) && $recordDate[0]['recordDateMin'] != NULL) {
                $startDate = $recordDate[0]['recordDateMin'];

                $lastTime = [];
                if ($page > 1) {
                    $lastTime = $this->computationTime($page - 1, $endDate, $startDate);
                }
                $target = $this->computationTime($page, $endDate, $startDate, $lastTime);

                $one = $this->computationTime(1, $endDate, $startDate);

                if ($page != 1 && $target['startDate'] == $one['startDate'] && $target['endDate'] == $one['endDate']) {
                    self::returnMsg();
                }

                if (strtotime($target['endDate']) < strtotime($target['startDate'])) {
                    self::returnMsg();
                }
            }
        }

        if (!empty($target)) {

            $whereTwo = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $consumerId],
                ['result.delivery_id', '=', $birthId],
                ['result.record_date', '>=', $target['startDate']],
                ['result.record_date', '<=', $target['endDate']],
                ['indicator.report_code', '=', $recordCode],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
            ];

            // 查询相应数据
            $raw = '';
            if ($type == 1) {
                $raw = 'result.record_target_date asc, result.id asc';
            }
            $result = $bloodSugarModel->queryBloodSugarInfo($whereTwo, 1, $raw);

            // 组装结果集的时间序列
            if ($type == 0) {
                list($pregnancyDate, $deliveryDate) = (new DeliveryService())->findDeliveryCycle($birthId);
                $result = $this->dateSequence($result, $recordCode, $target['startDate'], $target['endDate'], $birthId, $pregnancyDate);
            } else if ($type == 1) {
                // type = 1 表示查询用药记录表格
                $result = $this->sequenceRepeat($result, $recordCode, $target['startDate'], $target['endDate']);

                if (!empty($result)) {
                    // 查询药品列表
                    $medicine = $bloodSugarModel->selectCommon('t_medicine_list', [], 'id, medicine_name medicineName, medicine_general_name medicineGeneralName');
                    $medicineList = [];
                    foreach ($medicine as $item => $value) {
                        $medicineList[$value['id']] = $value;
                    }

                    foreach ($result as $item => $value) {
                        if (!empty($value)) {
                            foreach ($value as $i => $v) {
                                $result[$item][$i]['recordTargetDate'] = date('H:i', strtotime($v['recordTargetDate']));
                                $result[$item][$i]['recordKey'] = $medicineList[$v['recordKey']]['medicineName'];
                                $result[$item][$i]['valueKey'] = $medicineList[$v['recordKey']]['medicineGeneralName'];
                            }
                        }
                    }
                }

            } else if ($type == 2) {
                $result = $this->sequenceRepeat($result, $recordCode, $target['startDate'], $target['endDate']);
            }

            self::returnMsg(200, $result);
        } else {

            self::returnMsg();
        }
    }

    /**
     * 方法描述 查询 血糖曲线
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020:05:12 15:00:00
     */
    public function queryBloodSugarCurveForDoctor(Request $request)
    {

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400, [], '记录报告类型不能为空');
        }

        $consumerId = $request->get('consumerId', '');
        if ($consumerId == NULL) {

            self::returnMsg(4400, [], '用户id不能为空');
        }
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $bloodSugarModel = new BloodSugarModel();

        $field = 'value_days valueDays, is_interval isInterval, is_today isToday, interval_days intervalDays';

        $curveRule = $bloodSugarModel->selectCommon('t_user_record_curve_rule', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], $field);

        if (empty($curveRule)) {
            self::returnMsg(444, [], '曲线规则信息不存在');
        }

        $maxValueDay = $this->countMaxValueDay($curveRule);

        $startDate = date('Y-m-d', strtotime('-' . $maxValueDay . ' day', time()));
        $where = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $consumerId],
            ['result.delivery_id', '=', $birthId],
            ['result.record_date', '>=', $startDate],
            ['indicator.report_code', '=', $recordCode],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
        ];

        // 查询相应数据
        $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);

        list($pregnancyDate, $deliveryDate) = (new DeliveryService())->findDeliveryCycle($birthId);
        // 加载时间序列结果
        $res = $this->dateSequence($result, $recordCode, $startDate, date('Y-m-d', time()), $birthId, $pregnancyDate);

        $collection = ['pregnancyLimit' => config('bloodsugar.value'), 'nonPregnancyLimit' => config('bloodsugar.non_value'), 'data' => [], 'pregnancyDate' => $pregnancyDate];
        foreach ($curveRule as $item => $value) {
            $data = $this->extractIntervalData($res, $value['valueDays'], $value['isInterval'], $value['isToday'], $value['intervalDays']);

            $collection['data'][$value['valueDays']] = $data;
        }

        self::returnMsg(200, $collection);
    }

    /**
     * 方法描述 查询 血糖曲线 （暂不用）
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020:05:12 15:00:00
     */
    public function queryBloodSugarCurveOld(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        $bloodSugarModel = new BloodSugarModel();

        $field = 'curve_alias curveAlias, indicator_code_list indicatorCodeList, value_days valueDays, is_interval isInterval, is_today isToday, interval_days intervalDays, indicator_alias indicatorAlias';

        $curveRule = $bloodSugarModel->selectCommon('t_user_record_curve_rule', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], $field);

        if (empty($curveRule)) {

            self::returnMsg(444);
        }

        $collection = [];
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($userInfo['id']);

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'result.delivery_id' => $birthId,
            'indicator.report_code' => $recordCode,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        foreach ($curveRule as $item => $value) {
            $alias = $value['curveAlias'];
            // 若没有 , 号 则直接进行查询
            if (strpos($value['indicatorCodeList'], ',') === FALSE) {

                $last = $this->curveDataConversion($where, $value, $userInfo, $recordCode, $birthId);

                $collection[$alias][$value['valueDays']][$value['indicatorAlias']] = $last;
            } else {

                // 指标code
                $indicatorCodeList = explode(',', $value['indicatorCodeList']);
                // 指标别名
                $indicatorAlias = explode(',', $value['indicatorAlias']);
                foreach ($indicatorCodeList as $k => $v) {

                    $value['indicatorCodeList'] = $v;
                    $last = $this->curveDataConversion($where, $value, $userInfo, $recordCode, $birthId);

                    $collection[$alias][$value['valueDays']][$indicatorAlias[$k]] = $last;
                }
            };
        }

        self::returnMsg(200, $collection);
    }

    /**
     * 方法描述 获得用户饮食信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-10 11:29:30
     */
    public function getUserEatInfo(Request $request)
    {

        $consumerId = $request->get('consumerId', '');
        $date = $request->get('date', date('Y-m-d', time()));

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();

        // 查询用户信息
        $consumerInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if (empty($consumerInfo)) {
            self::returnMsg(5601, [], '该用户不存在');
        }
        list($pregnancyDate, $deliveryDate) = (new DeliveryService())->findDeliveryCycle($birthId);
        $result = [];

        $summary = $weiXin->queryCommon('t_user_kcal_summary',
            [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'is_delete' => 0,
                'record_date' => $date
            ], 'if(breakfast_kcal = 0.0, null, ROUND(breakfast_kcal)) breakfastKcal, 
            if(breakfast_plus_kcal = 0.0, null, ROUND(breakfast_plus_kcal)) breakfastPlusKcal,
            if(lunch_kcal = 0.0, null, ROUND(lunch_kcal)) lunchKcal,
            if(lunch_plus_kcal = 0.0, null, ROUND(lunch_plus_kcal)) lunchPlusKcal,
            if(dinner_kcal = 0.0, null, ROUND(dinner_kcal)) dinnerKcal,
            if(dinner_plus_kcal = 0.0, null, ROUND(dinner_plus_kcal)) dinnerPlusKcal,
            if(total_kcal = 0.0, null, ROUND(total_kcal)) totalKcal,
            ROUND(target_kcal) targetKcal,
            record_date recordDate,
            current_group currentGroup');
        if (empty($summary) || $summary['totalKcal'] == '') {
            self::returnMsg();
        }

        $summary['status'] = (new BloodSugarService())->getKcalStatuses([$summary], $consumerId, 1)[$date];
        $result['userKcalInfo'] = $summary;
        $bloodSugarModel = new BloodSugarModel();

        // 计算三大营养素供热比
        if ($summary['totalKcal'] == '') {
            $dayNutrientIntake = [];
        } else {
            $dayNutrient = $bloodSugarModel->queryDayNutrientIntake($consumerId, $date, $date, $birthId);

            $totalKcal = ($dayNutrient['cho'] * 4) + ($dayNutrient['protein'] * 4) + ($dayNutrient['fat'] * 9);
            $dayNutrientIntake['cho'] = round(($dayNutrient['cho'] * 4) / $totalKcal * 100);
            $dayNutrientIntake['protein'] = round(($dayNutrient['protein'] * 4) / $totalKcal * 100);
            $dayNutrientIntake['fat'] = round(($dayNutrient['fat'] * 9) / $totalKcal * 100);
        }

        $cpfRecommendRatio = config('nutrition.cpf_recommend');
        $cpfRecommendValue = config('nutrition.cpf_recommend_intake');
        $peopleType = 'pregnant';
        // 判断孕期状态 和 gdm
        if ($birthId > 0 && $date >= $pregnancyDate) {
            $cpfRecommendRatio = $cpfRecommendRatio['pregnant'];
            $cpfRecommendValue = $cpfRecommendValue['pregnant'];
            if ($consumerInfo['group_label'] == Constant::HIGH_RISK_GROUP || $consumerInfo['group_label'] == Constant::DISEASE_GROUP) {
                // gdm
                $cpfRecommendRatio = $cpfRecommendRatio['GDM'];
                $cpfRecommendValue = $cpfRecommendValue['GDM'];
            } else {
                $cpfRecommendRatio = $cpfRecommendRatio['normal'];
                $cpfRecommendValue = $cpfRecommendValue['normal'];
            }
            $gestationalWeek = getGestationalWeek($pregnancyDate, $date);
            $result['pregnancyStatus'] = 1;
        } else {
            $cpfRecommendRatio = $cpfRecommendRatio['adult_female']['normal'];
            $cpfRecommendValue = $cpfRecommendValue['adult_female']['normal'];
            $gestationalWeek = 'value';
            $peopleType = 'adult_female';
            $result['pregnancyStatus'] = 0;
        }


        // 推荐比例
        $result['recommended'] = [
            'cho' => $cpfRecommendRatio['cho'][$gestationalWeek],
            'protein' => $cpfRecommendRatio['protein'][$gestationalWeek],
            'fat' => $cpfRecommendRatio['fat'][$gestationalWeek]
        ];

        $result['dayNutrientIntake'] = $dayNutrientIntake;

        // 推荐摄入值
        $result['recommendedIntake'] = [
            'cho' => $cpfRecommendValue['cho'][$gestationalWeek],
            'protein' => $cpfRecommendValue['protein'][$gestationalWeek],
            'fat' => $cpfRecommendValue['fat'][$gestationalWeek],
        ];
        // 当前摄入值
        $result['currentIntake'] = [
            'cho' => isset($dayNutrient['cho']) ? round($dayNutrient['cho']) . 'g' : '',
            'protein' => isset($dayNutrient['protein']) ? round($dayNutrient['protein']) . 'g' : '',
            'fat' => isset($dayNutrient['fat']) ? round($dayNutrient['fat']) . 'g' : '',
        ];

        $result['otherNutrition'] = [];

        // 判断是否展示其他营养素
        $info = $bloodSugarModel->getDateRecordByFood($date, $consumerId, $birthId);
        if (!empty($info) && $info[0]['report_code'] == "meals_record_plus") {
//            $gestationalWeek = getGestationalWeek($consumerInfo['last_menstrual'], $date);
            $other = $bloodSugarModel->queryOtherNutrition($consumerId, $date, $date, $birthId);
            $nutrientIntake = $bloodSugarModel->queryDayNutrientIntake($consumerId, $date, $date, $birthId);

//            $elementList = ['ca', 'fe', 'i', 'vitA', 'vitD', 'thiamin', 'folate', 'dietFiber'];
            $otherDate = [];
            // 展示更多的营养素
//            foreach ($elementList as $item => $value) {
//                $otherDate[$value] = [
//                    'intake' => sprintf("%.1f", $other[$value] + $nutrientIntake[$value]),
//                    'recommended' => config('nutrition.' . $value)['pregnant'][$gestationalWeek],
//                    'maxIntake' => config('nutrition.' . $value)['max_intake'],
//                    'chineseName' => config('nutrition.' . $value)['chinese_name'],
//                    'recommendedValue' => config('nutrition.' . $value)['pregnant_value'][$gestationalWeek],
//                    'unit' => config('nutrition.' . $value)['unit'],
//                ];
//            }

            foreach ($other as $item => $value) {
                $otherDate[$item] = [
                    'intake' => sprintf("%.1f", $other[$item] + $nutrientIntake[$item]),
                    'recommended' => config('nutrition.' . $item)[$peopleType][$gestationalWeek . '_recommend'],
                    'maxIntake' => config('nutrition.' . $item)[$peopleType]['max_intake'],
                    'chineseName' => config('nutrition.' . $item)['chinese_name'],
                    'recommendedValue' => config('nutrition.' . $item)[$peopleType][$gestationalWeek],
                    'unit' => config('nutrition.' . $item)['unit'],
                ];
            }
            $result['otherNutrition'] = $otherDate;
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取查询其他营养素是否时合法日期数据
     *
     * @param Request $request
     * @name          time
     * @param Request $request
     * @author   zhd
     * @date     2020-07-13 20:01:30
     */
    public function getLegalDate(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $date = $request->get("date", '');

        $date = $date == '' ? date('Y-m', time()) : date('Y-m', strtotime($date));
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $dateList = [
            date('Y-m', strtotime('-1 month', strtotime($date))),
            $date,
            date('Y-m', strtotime('+1 month', strtotime($date))),
        ];
        $result = [];

        $bloodSugarModel = new BloodSugarModel();
        foreach ($dateList as $item1 => $value1) {
            $res = $bloodSugarModel->getMonthStatus($value1,
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0]);

            if (!empty($res)) {
                foreach ($res as $item => $value) {
                    if (($value['breakfastKcal'] == NULL && $value['lunchKcal'] == NULL) || ($value['breakfastKcal'] == NULL && $value['dinnerKcal'] == NULL)
                        || ($value['lunchKcal'] == NULL && $value['dinnerKcal'] == NULL)) {
                        $result[$value['recordDate']] = FALSE;
                    } else {
                        $result[$value['recordDate']] = TRUE;
                    }
                }
            }
        }

        self::returnMsg(200, $this->buildDateSequence($result));
    }

    /**
     * 方法描述 获取其他营养素更多信息
     *
     * @param  $request
     * @name time
     * @author   zhd
     * @date     2020-07-14 19:00:00
     */
    public function getOtherNutrientsInfo(Request $request)
    {
        $consumerId = $request->get('consumerId', '');
        $startDate = $request->get('startDate', '');
        $endDate = $request->get('endDate', '');
        if ($consumerId == '' || $startDate == '' || $endDate == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weiXin = new Weixin();

        // 查询用户信息
        $consumerInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId], '*');

        if (empty($consumerInfo)) {
            self::returnMsg(5601, [], '该用户不存在');
        }

        $bloodSugarModel = new BloodSugarModel();
        $other = $bloodSugarModel->queryOtherNutrition($consumerId, $startDate, $endDate, $birthId);
        $nutrientIntake = $bloodSugarModel->queryDayNutrientIntake($consumerId, $startDate, $endDate, $birthId);

        // 计算两个日期之前相差的天数
        $difference = 1;
        if ($startDate != $endDate) {
            $difference = round((strtotime($endDate) - strtotime($startDate)) / 3600 / 24) + $difference;
        }

        // 孕期或成年女性
        if ($birthId > 0) {
            $peopleType = 'pregnant';
            $startGestationalWeek = getGestationalWeek($consumerInfo['last_menstrual'], $startDate);
            $endGestationalWeek = getGestationalWeek($consumerInfo['last_menstrual'], $endDate);
        } else {
            $peopleType = 'adult_female';
            $startGestationalWeek = 'value';
            $endGestationalWeek = 'value';
        }

        $result = [];
        foreach ($other as $item => $value) {
            $recommend = [];
            $recommendValue = [];
            $configData = config('nutrition.' . $item);

            if ($startGestationalWeek != $endGestationalWeek) {
                $recommend[] = $configData[$peopleType][$startGestationalWeek . '_recommend'];
                $recommend[] = $configData[$peopleType][$endGestationalWeek . '_recommend'];

                $recommendValue[] = $configData[$peopleType][$startGestationalWeek];
                $recommendValue[] = $configData[$peopleType][$endGestationalWeek];
            } else {
                $recommend[] = $configData[$peopleType][$startGestationalWeek . '_recommend'];
                $recommendValue[] = $configData[$peopleType][$startGestationalWeek];
            }
            $result[$item] = [
                'intake' => sprintf("%.1f", ($other[$item] + $nutrientIntake[$item]) / $difference),
                'recommended' => $recommend,
                'maxIntake' => $configData[$peopleType]['max_intake'],
                'chineseName' => $configData['chinese_name'],
                'unit' => $configData['unit'],
                'recommendedValue' => $recommendValue,
            ];
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询月每天热量摄入状态
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date     2020-07-14 10:55:30
     */
    public function getMonthStatus(Request $request)
    {

        /** 获取当前用户信息 */
        $consumerId = $request->get("consumerId", '');
        $date = $request->get("date", '');

        $date = $date == '' ? date('Y-m', time()) : date('Y-m', strtotime($date));

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $consumerInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId, 'register_status' => 1], 'last_menstrual');
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if (empty($consumerInfo) || $consumerInfo['last_menstrual'] == NULL) {
            self::returnMsg(4400);
        }

        self::returnMsg(200, (new BloodSugarService())->getMonthStatus($date, $consumerId, $consumerInfo['last_menstrual'], $birthId));
    }

    /**
     * 方法描述 获取用户热量趋势图数据
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date     2020-07-14 11:25:30
     */
    public function getUserRecodeKcalCurve(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $consumerInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId, 'is_delete' => 0, 'register_status' => 1], 'id, group_label');

        if (empty($consumerInfo)) {
            self::returnMsg(6601);
        }

        // 获取记录的最大时间
        $maxRecodeDate = date('Y-m-d', strtotime('-1 day', time()));
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 获取开始时间
        $startTime = date('Y-m-d', strtotime('-29 day', strtotime($maxRecodeDate)));

        $bloodSugarModel = new BloodSugarModel();
        $userKcalSummary = $bloodSugarModel->getUserRecodeKcalCurve($consumerId, $startTime, $maxRecodeDate, $birthId);

        if (empty($userKcalSummary)) {
            self::returnMsg();
        }

        $result = [];
        foreach ($userKcalSummary as $item => $value) {
            $value['targetKcal'] = round($value['targetKcal']);
            $value['totalKcal'] = round($value['totalKcal']);
            $result[$value['recordDate']] = $value;
        }

        // 循环生成序列
        while ($startTime != $maxRecodeDate) {
            if (!isset($result[$maxRecodeDate])) {
                $array = [
                    'recordDate' => $maxRecodeDate,
                    'totalKcal' => 0,
                    'targetKcal' => round((new BloodSugarService())->getAllKcalByDate($consumerId, $maxRecodeDate, $birthId)),
                ];
                // 获取推荐热卡值
                $result[$maxRecodeDate] = $array;
            }

            $maxRecodeDate = date('Y-m-d', strtotime('-1 day', strtotime($maxRecodeDate)));
        }

        if (!isset($result[$startTime])) {
            // 获取推荐热卡值
            $result[$startTime] = [
                'recordDate' => $startTime,
                'totalKcal' => 0,
                'targetKcal' => round((new BloodSugarService())->getAllKcalByDate($consumerId, $startTime, $birthId)),
            ];
        }

        ksort($result);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取用户总览信息
     *
     * @param Request $request
     * @name          time
     * @return array
     * @author   zhd
     * @date     2020-07-15 11::23:30
     */
    public function getUserOverviewData(Request $request)
    {
        $consumerId = $request->get('consumerId', '');
        $startDate = $request->get('startDate', '');
        $endDate = $request->get('endDate', '');
        $type = $request->get('type', 'all');
        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        list($pregnancyDate, $deliveryDate) = (new DeliveryService())->findDeliveryCycle($birthId);

        if ($consumerId == '' || $startDate == '' || $endDate == '') {
            self::returnMsg(4400);
        }
        $types = $type == 'all' ? $type : explode(',', $type);
        $consumerInfo = (new Weixin())->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'last_menstrual, group_label');

        $bloodSugarModel = new BloodSugarModel();

        $startDate = date('Y-m-d', strtotime($startDate));
        $endDate = date('Y-m-d', strtotime($endDate));
        $recommendedConfig = config('nutrition.cpf_recommend');
        $hasGdm = $consumerInfo['group_label'] == Constant::HIGH_RISK_GROUP || $consumerInfo['group_label'] == Constant::DISEASE_GROUP;

        // 构建全部时间
        $dateList = [];
        if ($startDate != $endDate) {
            $dateList[] = $endDate;
            $localEndDate = $endDate;
            while ($startDate != $localEndDate) {
                $localEndDate = date('Y-m-d', strtotime('-1 day', strtotime($localEndDate)));
                $dateList[] = $localEndDate;
            }
        }

        $dateList[] = $startDate;

        $result = [];

        if ($types == 'all' || in_array('bloodSugar', $types)) {
            // 查询血糖记录信息
            $bloodSugarRecord = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $consumerId],
                ['result.delivery_id', '=', $birthId],
                ['indicator.report_code', '=', 'blood_sugar_record'],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
                ['result.record_date', '>=', $startDate],
                ['result.record_date', '<=', $endDate]
            ];
//            if ($pregnancyDate) $bloodSugarRecord[] = ['result.record_date', '>=', $pregnancyDate];
//            if ($deliveryDate) $bloodSugarRecord[] = ['result.record_date', '<=', $deliveryDate];
            $bloodSugarResult = $bloodSugarModel->queryBloodSugarInfo($bloodSugarRecord, 1);

            if (!empty($bloodSugarModel)) {
                $bloodSugarService = new BloodSugarService();
                foreach ($bloodSugarResult as $item => $value) {
                    $valueKey = ($birthId > 0 && $value['recordDate'] >= $pregnancyDate) ? 'pregnancy' : 'non-pregnancy';

                    $result[$value['recordDate']]['bloodSugar'][$value['indicatorCode']] = ['value' => empty($value['value']) ? '' : $value['value'], 'status' => $bloodSugarService->bloodWarning($value['indicatorCode'], $value['value'], $valueKey)];
                    $result[$value['recordDate']]['date'] = $value['recordDate'];
                }
            }
        }

        if ($types == 'all' || in_array('kcalInfo', $types)) {
            // 查询摄入热卡
            $kcalInfo = $bloodSugarModel->selectCommon('t_user_kcal_summary',
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['is_delete', '=', 0],
                    ['record_date', '>=', $startDate],
                    ['record_date', '<=', $endDate],
                ],
                'record_date recordDate, round(breakfast_kcal) breakfastKcal, round(breakfast_plus_kcal) breakfastPlusKcal, round(lunch_kcal) lunchKcal, round(lunch_plus_kcal) lunchPlusKcal, 
        round(dinner_kcal) dinnerKcal, round(dinner_plus_kcal) dinnerPlusKcal, round(total_kcal) totalKcal, round(target_kcal) targetKcal'
            );

            if (!empty($kcalInfo)) {
                foreach ($kcalInfo as $item => $value) {
                    $result[$value['recordDate']]['kcalInfo'] = $value;
                    $result[$value['recordDate']]['date'] = $value['recordDate'];
                }
            }
        }

        if ($types == 'all' || in_array('food', $types)) {
            // 查询膳食记录
            $standard = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $consumerId],
                ['result.delivery_id', '=', $birthId],
                ['indicator.report_code', '=', 'meals_record_plus'],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
                ['result.record_date', '>=', $startDate],
                ['result.record_date', '<=', $endDate],
                ['dict.code', '=', 'standard_food_unit'],
            ];
            $standardFood = $bloodSugarModel->selectStandardFoodForPlus($standard);

            // 2. 查询营养补充剂信息
            $nutritionAgent = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $consumerId],
                ['result.delivery_id', '=', $birthId],
                ['indicator.report_code', '=', 'meals_record_plus'],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
                ['result.record_date', '>=', $startDate],
                ['result.record_date', '<=', $endDate],
                ['dict.code', '=', 'nutrition_agent_unit'],
            ];
            $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($nutritionAgent);
            $foodRecord = array_merge($standardFood, $nutritionAgent);

            if (!empty($foodRecord)) {
                foreach ($foodRecord as $item => $value) {
                    $gestationalWeek = 'value';
                    // $birthId有值且时间比怀孕时间大才取孕期
                    if ($birthId > 0 && $value['recordDate'] >= $pregnancyDate) {
                        $gestationalWeek = getGestationalWeek($pregnancyDate, $value['recordDate']);
                        $recommended = $recommendedConfig['pregnant'][$hasGdm ? 'GDM' : 'normal'];
                    } else {
                        $recommended = $recommendedConfig['adult_female']['normal'];
                    }

                    $result[$value['recordDate']]['food'][$value['indicatorCode']]['food'][] = $value['recordKey'] . '/' . $value['value'] . $value['valueUnit'];
                    $result[$value['recordDate']]['date'] = $value['recordDate'];
                    $kcal = 0;
                    if (!empty($result[$value['recordDate']]['food'][$value['indicatorCode']]['kcal'])) {
                        $kcal = $result[$value['recordDate']]['food'][$value['indicatorCode']]['kcal'];
                    }
                    $result[$value['recordDate']]['food'][$value['indicatorCode']]['kcal'] = !empty($value['kcal']) ? $value['kcal'] + $kcal : $kcal;

                    //总摄入量
                    $totalValue = !empty($result[$value['recordDate']]['food']['totalValue']) ? $result[$value['recordDate']]['food']['totalValue'] : 0;
                    if (!empty($value['value'])) $totalValue += $value['value'];
                    $result[$value['recordDate']]['food']['totalValue'] = $totalValue;
                    //碳水 & 摄入百分比
                    $cho = 0;
                    if (!empty($result[$value['recordDate']]['food']['cho'])) $cho = $result[$value['recordDate']]['food']['cho'];
                    $chos = !empty($value['cho']) ? $cho + $value['value'] / 100 * $value['cho'] : $cho;
                    $result[$value['recordDate']]['food']['cho'] = round($chos);
                    $result[$value['recordDate']]['food']['choPercent'] = $totalValue ? round($chos / $totalValue * 100) : 0;
                    $result[$value['recordDate']]['food']['reChoPercent'] = $recommended['cho'][$gestationalWeek];
                    //蛋白质 & 摄入百分比
                    $protein = 0;
                    if (!empty($result[$value['recordDate']]['food']['protein'])) $protein = $result[$value['recordDate']]['food']['protein'];
                    $proteins = !empty($value['protein']) ? $protein + $value['value'] / 100 * $value['protein'] : $protein;
                    $result[$value['recordDate']]['food']['protein'] = round($proteins);
                    $result[$value['recordDate']]['food']['proteinPercent'] = $totalValue ? round($proteins / $totalValue * 100) : 0;
                    $result[$value['recordDate']]['food']['reProteinPercent'] = $recommended['protein'][$gestationalWeek];
                    //脂肪 & 摄入百分比
                    $fat = 0;
                    if (!empty($result[$value['recordDate']]['food']['fat'])) $fat = $result[$value['recordDate']]['food']['fat'];
                    $fats = !empty($value['fat']) ? $fat + $value['value'] / 100 * $value['fat'] : $fat;
                    $result[$value['recordDate']]['food']['fat'] = round($fats);
                    $result[$value['recordDate']]['food']['fatPercent'] = $totalValue ? round($fats / $totalValue * 100) : 0;
                    $result[$value['recordDate']]['food']['reFatPercent'] = $recommended['fat'][$gestationalWeek];
                }
            }

            //未食用 数据
            $noRecords = $bloodSugarModel->fetchNoRecord($startDate, $endDate, $consumerId, $birthId);
            foreach ($noRecords as $r) {
                $result[$r['record_date']]['food'][$r['record_type']]['noEat'] = 1;
            }
        }

        if ($types == 'all' || in_array('weight', $types)) {
            // 查询体重信息
            $weight = $bloodSugarModel->selectCommon('t_consumer_weight',
                [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['is_delete', '=', 0],
                    ['record_date', '>=', $startDate],
                    ['record_date', '<=', $endDate],
                ], 'record_date recordDate, weight');

            if (!empty($weight)) {
                foreach ($weight as $item => $value) {
                    $result[$value['recordDate']]['weight'] = $value['weight'];
                    $result[$value['recordDate']]['date'] = $value['recordDate'];
                }
            }
        }

        if ($types == 'all' || in_array('motion', $types)) {
            // 查询运动信息
            $whereTwo = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $consumerId],
                ['result.delivery_id', '=', $birthId],
                ['result.record_date', '>=', $startDate],
                ['result.record_date', '<=', $endDate],
                ['indicator.report_code', '=', 'motion_record'],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
            ];

            // 查询相应数据
            $motion = $bloodSugarModel->queryBloodSugarInfo($whereTwo, 1);
            if (!empty($motion)) {
                foreach ($motion as $item => $value) {
                    $totalValue = 0;
                    if (isset($result[$value['recordDate']]['motion']['totalValue'])) $totalValue = $result[$value['recordDate']]['motion']['totalValue'];
                    $result[$value['recordDate']]['motion']['records'][] = $value['recordKey'] . '：' . $value['value'];
                    $result[$value['recordDate']]['motion']['totalValue'] = $totalValue + $value['value'];
                    $result[$value['recordDate']]['date'] = $value['recordDate'];
                }
            }
        }

        if ($types == 'all' || in_array('medicine', $types)) {
            // 查询用药记录信息
            $medicine = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $consumerId],
                ['result.delivery_id', '=', $birthId],
                ['result.record_date', '>=', $startDate],
                ['result.record_date', '<=', $endDate],
                ['indicator.report_code', '=', 'use_medicine_record'],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
            ];
            // 查询相应数据
            $medicineRecord = $bloodSugarModel->queryBloodSugarInfo($medicine, 1, 'result.record_target_date asc, result.id asc');
            // 查询药品列表
            $medicine = $bloodSugarModel->selectCommon('t_medicine_list', [], 'id, medicine_name medicineName, medicine_general_name medicineGeneralName');
            $medicineList = [];
            foreach ($medicine as $item => $value) {
                $medicineList[$value['id']] = $value;
            }

            foreach ($medicineRecord as $item => $value) {
                $value['recordTargetDate'] = date('H:i', strtotime($value['recordTargetDate']));
                $value['valueKey'] = $medicineList[$value['recordKey']]['medicineGeneralName'];
                $value['recordKey'] = $medicineList[$value['recordKey']]['medicineName'];

                $result[$value['recordDate']]['medicine'][] = $value;
                $result[$value['recordDate']]['date'] = $value['recordDate'];
            }
        }

        if ($types == 'all' || in_array('bloodPressure', $types)) {
            //血压记录
            $bpWhere = ['consumerId' => $consumerId, 'delivery_id' => $birthId, 'startDate' => $startDate, 'endDate' => $endDate];
            $bpRes = (new BloodPressureService())->getLastItemGroupDate($bpWhere);
            foreach ($bpRes as $row) {
                $result[$row['record_date']]['bloodPressure'][] = [
                    'time' => date('H:i', strtotime($row['record_time'])),
                    'highPressure' => $row['high_pressure'],
                    'lowPressure' => $row['low_pressure'],
                ];
                $result[$row['record_date']]['date'] = $row['record_date'];
            }
        }

        foreach ($dateList as $item => $value) {
            if (!isset($result[$value])) {
                $result[$value] = ['date' => $value];
            }
        }
        krsort($result);

        self::returnMsg(200, array_values($result));
    }

    /**
     * 过滤数据库查询结果集
     * @param $result
     * @return array
     */
    private function resentFiled($result, $reportCode)
    {

        $bloodSugarModel = new BloodSugarModel();
        $res = $bloodSugarModel->selectCommon(
            't_user_indicator',
            ['report_code' => $reportCode, 'is_delete' => 0, 'op_status' => 0],
            'indicator_code indicatorCode, one_day_only oneDayOnly'
        );

        $template = [];
        if (empty($res)) {

            return $result;
        } else {
            foreach ($res as $item => $value) {
                $template[$value['indicatorCode']] = ['oneDayOnly' => $value['oneDayOnly']];
            }
        }

        if (empty($result)) {
            $data = [];
            foreach ($res as $item => $value) {
                if ($value['oneDayOnly'] == 0) {
                    $data[$value['indicatorCode']] = [
                        'resultId' => '',
                        'recordDate' => '',
                        'value' => '',
                        'indicatorCode' => $value['indicatorCode'],
                        'valueUnit' => '',
                        'recordKey' => '',
                    ];
                } else {
                    $data[$value['indicatorCode']] = [];
                }
            }

            return $data;
        } else {

            $data = [];
            foreach ($result as $item => $value) {

                if ($template[$value['indicatorCode']]['oneDayOnly'] == 1) {
                    $data[$value['indicatorCode']][] = $value;
                } else {
                    $data[$value['indicatorCode']] = $value;
                }
            }

            foreach ($template as $item => $value) {

                if (isset($data[$item])) {

                    $template[$item] = $data[$item];
                } else {
                    if ($value['oneDayOnly'] == 0) {
                        $template[$item] = [
                            'resultId' => '',
                            'recordDate' => '',
                            'value' => '',
                            'indicatorCode' => $item,
                            'valueUnit' => '',
                            'recordKey' => '',
                        ];
                    } else {
                        $template[$item] = [];
                    }
                }
            }

            return $template;
        }
    }

    private function resentFiledList($result, $reportCode, $startDate, $endDate, $consumerId, $birthId = '')
    {

        $bloodSugarModel = new BloodSugarModel();
        $res = $bloodSugarModel->selectCommon(
            't_user_indicator',
            ['report_code' => $reportCode, 'is_delete' => 0, 'op_status' => 0],
            'indicator_code indicatorCode, one_day_only oneDayOnly'
        );
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $template = [];
        if (empty($res)) {

            return $result;
        } else {
            foreach ($res as $item => $value) {
                $template[$value['indicatorCode']] = ['oneDayOnly' => $value['oneDayOnly']];
            }
        }

        if (empty($result)) {
            $data = [];
            while ($startDate != $endDate) {

                foreach ($res as $item => $value) {

                    $data[$endDate][$value['indicatorCode']] = [];
                }

                $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
            }

            return $data;
        } else {

            $data = [];

            // 查询热卡记录表
            $bloodSugarModel = new BloodSugarModel();
            $where = [
                ['consumer_id', '=', $consumerId],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0],
                ['record_date', '>=', $startDate],
                ['record_date', '<=', $endDate]
            ];

            $summary = $bloodSugarModel->selectCommon('t_user_kcal_summary', $where,
                'record_date recordDate, breakfast_kcal "3001", breakfast_plus_kcal "3002", lunch_kcal "3003", lunch_plus_kcal "3004", dinner_kcal "3005", dinner_plus_kcal "3006", total_kcal totalKcal, target_kcal targetKcal');

            $map = [];
            if (!empty($summary)) {
                foreach ($summary as $i => $v) {
                    $map[$v['recordDate']] = $v;
                }
            }

            while ($startDate != $endDate) {

                foreach ($res as $item => $value) {

                    $data[$endDate][$value['indicatorCode']] = [];
                }

                $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
            }

            foreach ($res as $item => $value) {

                $data[$endDate][$value['indicatorCode']] = [];
            }

            foreach ($result as $item => $value) {

                $data[$value['recordDate']][$value['indicatorCode']][] = $value;
                if (!empty($map) && isset($map[$value['recordDate']][$value['indicatorCode']])) {
                    //$data[$value['recordDate']][$value['indicatorCode']]['kcal'] = $map[$value['recordDate']][$value['indicatorCode']];
                    $data[$value['recordDate']]['kcal'] = $map[$value['recordDate']];
                }
            }

            return $data;
        }
    }

    /**
     * 构建日期结果序列
     * $birthId  $pregnancyDate 判断记录当天是孕期还是孕前 用于判断值的范围
     */
    private function dateSequence($data, $recordCode, $startDate, $endDate, $birthId, $pregnancyDate)
    {
        $bloodSugarModel = new BloodSugarModel();
        $resCodeList = $bloodSugarModel->selectCommon('t_user_indicator', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], 'indicator_code indicatorCode');

        $template = [];
        if (empty($resCodeList)) {

            return $resCodeList;
        } else {
            foreach ($resCodeList as $item => $value) {
                $template[$value['indicatorCode']] = ['value' => '', 'status' => ''];
            }
        }

        $res = [];
        $bloodSugarService = new BloodSugarService();
        $fieldData = [];
        // 处理查询结果集
        foreach ($data as $item => $value) {
            $valueKey = ($birthId > 0 && $value['recordDate'] >= $pregnancyDate) ? 'pregnancy' : 'non-pregnancy';

            if (isset($fieldData[$value['recordDate']])) {

                $fieldData[$value['recordDate']][$value['indicatorCode']] = ['value' => empty($value['value']) ? '' : $value['value'], 'status' => $bloodSugarService->bloodWarning($value['indicatorCode'], $value['value'], $valueKey)];

            } else {
                $template[$value['indicatorCode']] = ['value' => empty($value['value']) ? '' : $value['value'], 'status' => $bloodSugarService->bloodWarning($value['indicatorCode'], $value['value'], $valueKey)];

                $fieldData[$value['recordDate']] = $template;

                $template[$value['indicatorCode']] = ['value' => '', 'status' => ''];
            }
        }

        while ($endDate != $startDate) {

            // 若查询结果为空 则拼装空结果集放入总结果集中 ； 若不为空则将数据组装放入结果集中
            if (isset($fieldData[$endDate])) {

                $fieldData[$endDate]['date'] = date('m/d', strtotime($endDate));
                $fieldData[$endDate]['dateStr'] = date('m月d日', strtotime($endDate));
                $fieldData[$endDate]['timeStamp'] = strtotime($endDate);
                $res[] = $fieldData[$endDate];
            } else {

                $template['date'] = date('m/d', strtotime($endDate));
                $template['dateStr'] = date('m月d日', strtotime($endDate));
                $template['timeStamp'] = strtotime($endDate);

                $res[] = $template;

                // 重置该字段值
                $template['date'] = '';
                $template['dateStr'] = '';
                $template['timeStamp'] = '';
            }

            $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
        }

        // 对开始时间 进行处理(及数据集的最后一条记录)
        if (isset($fieldData[$startDate])) {

            $fieldData[$startDate]['date'] = date('m/d', strtotime($startDate));
            $fieldData[$endDate]['dateStr'] = date('m月d日', strtotime($endDate));
            $fieldData[$endDate]['timeStamp'] = strtotime($endDate);
            $res[] = $fieldData[$startDate];
        } else {

            $template['date'] = date('m/d', strtotime($startDate));
            $template['dateStr'] = date('m月d日', strtotime($endDate));
            $template['timeStamp'] = strtotime($endDate);
            $res[] = $template;

            // 重置该字段值
            $template['date'] = '';
            $template['dateStr'] = '';
            $template['timeStamp'] = '';
        }

        return $res;
    }

    /**
     * 方法描述 构建重复序列
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-08-11 15:20:30
     */
    public function sequenceRepeat($result, $recordCode, $startDate, $endDate)
    {
        $bloodSugarModel = new BloodSugarModel();
        $resCodeList = $bloodSugarModel->selectCommon('t_user_indicator', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], 'indicator_code indicatorCode');

        $template = [];
        if (empty($resCodeList)) {

            return $resCodeList;
        } else {
            foreach ($resCodeList as $item => $value) {
                $template[$value['indicatorCode']] = '';
            }
        }

        $res = [];

        // 处理查询结果集
        foreach ($result as $item => $value) {
            $res[$value['recordDate']][] = $value;
        }

        while ($endDate != $startDate) {

            // 若查询结果为空 则拼装空结果集放入总结果集中 ； 若不为空则将数据组装放入结果集中
            if (!isset($res[$endDate])) {

                $res[$endDate] = [];
            }

            $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
        }

        if (!isset($res[$startDate])) {
            $res[$startDate] = [];
        }

        krsort($res);

        return $res;
    }

    public function disposeBloodMark(Request $request)
    {

        $consumerId = $request->put("consumerId");
        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->put('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_log_blood_sugar',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'is_sign' => 1], ['is_sign' => 0]);

        self::returnMsg();
    }

    /**
     * 处理血糖记录表的开始、结束时间判定
     * @param $page
     * @param $endDate
     * @param $startDate
     * @return array
     */
    private function computationTime($page, $endDate, $startDate, $lastTime = [])
    {
        // 计算天数
        $day = Constant::BLOOD_SUGAR_END_DATE + ($page - 1) * 30;

        $targetDate = date("Y-m-d", strtotime('-' . $day . ' day', strtotime($endDate)));

        if (strtotime($targetDate) >= strtotime($startDate)) {
            $startDate = $targetDate;
        }

        $endDate = date("Y-m-d", strtotime('+' . Constant::BLOOD_SUGAR_END_DATE . ' day', strtotime($startDate)));

        if (!empty($lastTime)) {
            $endDate = date("Y-m-d", strtotime('-' . 1 . ' day', strtotime($lastTime['startDate'])));
        }

        if (strtotime($endDate) > time()) {
            $endDate = date("Y-m-d", time());
        }

        return ['startDate' => $startDate, 'endDate' => $endDate];
    }


    /**
     * 构建图形数据
     * @param $where
     * @param $value
     * @param $userInfo
     * @param $recordCode
     * @return array
     */
    private function curveDataConversion($where, $value, $userInfo, $recordCode, $birthId = '')
    {

        $where['result.record_type'] = $value['indicatorCodeList'];

        // 查询
        $bloodSugarModel = new BloodSugarModel();
        $recordDate = $bloodSugarModel->querySpecifiedInfo($where, 'max(record_date) recordDateMax');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($userInfo['id']);

        // 如果为空 则直接将空结果集放入结果集合中
        if (empty($recordDate) || $recordDate[0]['recordDateMax'] == NULL) {

            return [];
        }

        // 1.若不为空 则查询数据集
        // 2.判断是否需要间隔时间 isInterval == 0 为不间隔时间 ; isInterval == 1 为需要间隔时间计算
        $day = $value['valueDays'] - 1;
        $startDate = date('Y-m-d', strtotime('-' . $day . ' day', strtotime($recordDate[0]['recordDateMax'])));

        $where = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $userInfo['id']],
            ['result.delivery_id', '=', $birthId],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $recordDate[0]['recordDateMax']],
            ['indicator.report_code', '=', $recordCode],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_type', '=', $value['indicatorCodeList']],
        ];

        // 查询相应数据
        $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
        // 该方法没使用 后面两个值随便传
        $resultArr = $this->dateSequence($result, $recordCode, $startDate, $recordDate[0]['recordDateMax'], '', '');

        if ($value['isInterval'] == 0) {

            // 切换数据排序顺序
            $last = [];
            $count = count($resultArr);

            for ($i = 0; $i < count($resultArr); $i++) {
                $last[] = ['value' => $resultArr[$count - 1][$value['indicatorCodeList']], 'date' => $resultArr[$count - 1]['date'], 'dateStr' => $resultArr[$count - 1]['dateStr'], 'timeStamp' => $resultArr[$count - 1]['timeStamp']];
                $count--;
            }

        } else {

            $intervalDate = $value['isToday'] == 0 ? $value['intervalDays'] - 1 : $value['intervalDays'];

            $first = strtotime('-' . $day . ' day', strtotime($recordDate[0]['recordDateMax']));

            $last = [];

            $stop = TRUE;

            $dayFlag = 0;

            // 判断减去天数是否是奇数 0 = 奇数 1 = 偶数
            if ($day % 2 == 0) {
                $dayFlag = 1;
            }

            while ($stop) {
                if ($first <= strtotime($recordDate[0]['recordDateMax'])) {
                    foreach ($resultArr as $i2 => $v2) {
                        if ($first == $v2['timeStamp']) {

                            $last[] = ['value' => $v2[$value['indicatorCodeList']], 'date' => $v2['date'], 'dateStr' => $v2['dateStr'], 'timeStamp' => $v2['timeStamp']];
                        }
                    }

                    $first = strtotime('+' . $intervalDate . ' day', $first);
                    if ($dayFlag == 0 && strtotime('+1 day', $first) == strtotime($recordDate[0]['recordDateMax'])) {
                        $first = strtotime('+1 day', $first);
                    }
                } else {

                    $stop = FALSE;
                }
            }
        }

        return $last;
    }

    /**
     * 提取间隔数据
     * $data 数据集
     * @param $valueDays 取值天数
     * @param $isInterval 是否间隔
     * @param $isToday 是否计算今天
     * @param $intervalDays 间隔天数
     */
    private function extractIntervalData($data, $valueDays, $isInterval, $isToday, $intervalDays)
    {

        // 如果不间隔 则取目标天数的数据
        $last = [];

        if ($isInterval == 0) {

            // 获取指定天数的数据
            foreach ($data as $item => $value) {
                if ($item >= $valueDays) {
                    break;
                }

                $last[] = $value;
            }
            $last = array_reverse($last);

        } else {

            $current = strtotime(date('Y-m-d'), time());
            $intervalDate = $isToday == 0 ? $intervalDays - 1 : $intervalDays;

            $day = $isToday == 0 ? $valueDays - 1 : $valueDays;

            $first = strtotime('-' . $day . ' day', $current);

            $stop = TRUE;

            while ($stop) {

                // 如果开始时间不大于当前时间 就需要去寻找相同时间戳的数据
                if ($first <= $current) {
                    foreach ($data as $i2 => $v2) {
                        if ($first == $v2['timeStamp']) {

                            $last[] = $v2;
                        }
                    }

                    $first = strtotime('+' . $intervalDate . ' day', $first);
                    if (strtotime('+' . $intervalDate . ' day', $first) > $current && $first < $current) {
                        $first = $current;
                    }
                } else {

                    $stop = FALSE;
                }
            }
        }

        return $last;
    }

    /**
     * 计算最大时间区间
     *
     */
    private function countMaxValueDay($data)
    {

        $day = 0;
        foreach ($data as $i => $v) {
            $valueDays = $v['isToday'] == 0 ? $v['valueDays'] - 1 : $v['valueDays'];
            if ($valueDays > $day) {
                $day = $valueDays;
            }
        }

        return $day;
    }

    private function buildDateSequence($result)
    {
        // 获取本月第一天
        $beginDate = date('Y-m-01', strtotime('-1 month', strtotime(date("Y-m-d"))));

        // 获取本月最后一天
        $endDate = date('Y-m-d', strtotime("$beginDate +3 month -1 day"));

        while ($beginDate != $endDate) {
            if (!isset($result[$endDate])) {
                $result['noChoose'][] = $endDate;
            } else {
                unset($result[$endDate]);
            }

            $endDate = date("Y-m-d", strtotime("-1 day", strtotime($endDate)));
        }

        if (!isset($result[$beginDate])) {
            $result['noChoose'][] = $beginDate;
        }

        return $result;
    }

    private function pushResult($data, $result)
    {
        if (!empty($data)) {
            foreach ($data as $item => $value) {
                if (isset($result[$value['recordDate']])) {
                    array_push($result[$value['recordDate']], $value);
                } else {
                    $result[$value['recordDate']][] = $value;
                }
            }
        }

        return $result;
    }
}
