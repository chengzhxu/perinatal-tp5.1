<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/9
 * Time: 10:47
 */

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\BloodSugarService;
use app\common\service\DoctopiaService;
use app\common\service\EventService;
use app\common\service\PermissionsService;
use app\common\service\StandardRecordService;
use app\common\service\StudioService;
use app\consumer\model\BloodSugarModel;
use app\consumer\validate\BloodSugarValidate;
use app\doctor\model\InterventionModel;
use app\doctor\service\CgmService;
use app\utils\CalculatUtil;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\InterventionTemplateUtil;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\facade\Log;
use function PHPSTORM_META\map;
use think\Request;

class BloodSugarController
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
    public function queryFoodRecord(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $date = $request->get("date", '');

        $bloodSugarModel = new BloodSugarModel();

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'result.delivery_id' => $userInfo['birthId'],
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        // 若日期不为空
        // 若date为空 则查询最后的记录时间
        if ($date == '') {
            $max = $bloodSugarModel->getMaxRecordTime($userInfo['id'], $userInfo['birthId']);
            if (!empty($max)) {
                $date = $max['maxDate'];
            } else {
                self::returnMsg(200, $this->resentFiled([], "meals_record_plus"));
            }
        }

        $where['result.record_date'] = $date;

        $info = $bloodSugarModel->getDateRecordByFood($date, $userInfo['id'], $userInfo['birthId']);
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
                    'result.consumer_id' => $userInfo['id'],
                    'result.delivery_id' => $userInfo['birthId'],
                    'indicator.report_code' => 'meals_record_plus',
                    'dict.code' => 'standard_food_unit',
                ];
                // 查询标准食物信息
                $standardFood = $bloodSugarModel->selectStandardFoodForPlus($where);

                // 查询营养补充剂信息
                $where['dict.code'] = 'nutrition_agent_unit';
                $nutritionAgent = $bloodSugarModel->selectNutritionAgentForPlus($where);
                $end = $this->resentFiled(array_merge($standardFood, $nutritionAgent), "meals_record_plus");

                $image = Constant::NO_MEALS_RECORD_IMAGE;
                $noRecord = $bloodSugarModel->selectCommon('t_user_record_result',
                    ['record_date' => $date, 'consumer_id' => $userInfo['id'], 'delivery_id' => $userInfo['birthId'],
                        'is_delete' => 0, 'op_status' => 0, 'extra_type' => 1
                    ],
                    "record_type recordType, id resultId");
                if (!empty($noRecord)) {
                    foreach ($noRecord as $i => $v) {
                        $recordKey = $v['recordType'] == 3007 ? '未食用营养补充剂' : '未食用任何食物';
                        $enter = ['recordKey' => $recordKey, 'resultId' => $v['resultId'], 'recordDate' => $date, 'extraType' => 1, 'imageUrl' => $image];
                        isset($end[$v['recordType']]) && array_push($end[$v['recordType']], $enter);
                    }
                }

                self::returnMsg(200, $end);
            }
        } else {

            self::returnMsg(200, $this->resentFiled($info, "meals_record_plus"));
        }
    }

    /**
     * 方法描述 查询月每天热量摄入状态
     *
     * @param $request
     * @name time
     * @return array
     * @author   zhd
     * @date     2020-07-01 16:58:30
     */
    public function getMonthStatusConsumer(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $date = $request->get("date", '');
        $date = $date == '' ? date('Y-m', time()) : date('Y-m', strtotime($date));
        self::returnMsg(200, (new BloodSugarService())->getMonthStatus($date, $userInfo['id'], $userInfo['last_menstrual'], $userInfo['birthId']));
    }

    /**
     * 方法描述 查询食物列表
     *
     * @param
     * @name          time
     * @param Request $request
     * @author   zhd
     * @date     2020-07-06 14:35:30
     */
    public function getFoodList(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 1);
        $search = $request->get("search", "");

        // type = 0为查询食物 1 = 为查询营养素列表 2 = 查自定义营养元素列表
        $type = $request->get("type", 0);

        $weiXin = new Weixin();
        $field = "food.id foodId, round(IF(food.energy_kcal>0,food.energy_kcal,0)) energyKcal, food.food_name foodName, food.image_url imageUrl, '100克' as weight, $type as type";

        $table = $type == 0 ? 't_standard_food' : 't_nutrition_agent';
        $where = $type == 0 ? 'food.is_delete = 0' : 'food.is_delete = 0 and food.consumer_id is null ';

        /*if ($search != '') {
            $res = [];

            $array = preg_split('/(?<!^)(?!$)/u', $search);
            foreach ($array as $item => $value) {
                $res[] = "food_name like '%{$value}%'";
            };

            $where .= ' and ('.join(" or ", $res).')';
        }*/
        if ($search != '') {
            $target = ['*', '$', '\\', '/', "'", '"'];
            $search = str_replace($target, '', $search);
            $where .= " and food.food_name like '%{$search}%'";
        }

        if ($type == 2) {
            $field = "id foodId, round(energy_kcal) energyKcal, food_name foodName, image_url imageUrl, '100克' as weight, $type as type";
            $w = 'is_delete = 0 and consumer_id = ' . $userInfo['id'];
            $custom = $weiXin->selectCommon($table, $w, $field, $page, 99);
            self::returnMsg(200, $custom);
        }

        if ($type == 0) {

            $field .= ',food.gi_type giType';
        }
        $bloodSugarModel = new BloodSugarModel();
        $result = $bloodSugarModel->getFoodList($table, $userInfo['id'], $type, $field, $where, $page, $pageSize, $userInfo['birthId']);
        //$result = $weiXin->selectCommon($table, $where, $field, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询记录食物详情
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-06 14:35:30
     */
    public function getRecordFoodInfo(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $resultId = $request->get("resultId", '');
        $type = $request->get("type", 0);
        if ($resultId == '') {
            self::returnMsg(4400);
        }

        if ($type == 0) {
            $table = 't_standard_food';
            $code = 'standard_food_unit';
            $field = "food.id foodId, food.food_name foodName, food.image_url imageUrl, round(IF(food.energy_kcal>0,food.energy_kcal,0)) energyKcal, 100 as weight, result.record_value recordValue, result.value_unit valueUnit, food.gi_type giType";
        } else {
            $table = 't_nutrition_agent';
            $code = 'nutrition_agent_unit';
            $field = 'food.id foodId, food.food_name foodName, food.image_url imageUrl, "" as energyKcal, "" as weight, result.record_value recordValue, result.value_unit valueUnit';
        }

        $bloodSugarModel = new BloodSugarModel();
        $foodInfo = $bloodSugarModel->getRecordFoodInfo($resultId, $table, $field);

        $unit = $bloodSugarModel->queryDict($code, $foodInfo['foodId']);

        $weiXin = new Weixin();
        $itemInfo = $weiXin->queryCommon('t_sys_dict_item', ['id' => $foodInfo['valueUnit']], 'dict_id, id, item_value, item_value1, item_value2');

        $unitList = [];
        $unitList[] = $itemInfo;

        foreach ($unit as $item => $value) {
            if ($value['id'] != $itemInfo['id']) {
                $unitList[] = $value;
            }
        }
        $foodInfo['unit'] = $unitList;

        $foodInfo['isEstimate'] = 0;
        if ($table == 't_standard_food') {
            $isEstimate = $weiXin->queryCommon('t_food_estimate_weight', ['food_id' => $foodInfo['foodId'], 'is_delete' => 0], 'id');
            $foodInfo['isEstimate'] = empty($isEstimate) ? 0 : 1;
        }

        self::returnMsg(200, $foodInfo);
    }

    /**
     * 方法描述 添加自定义营养元素表
     *
     * @param $request
     * @name  time
     * @author   zhd
     * @date
     */
    public function insertCustomNutrition(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $params = $request->post();
        $data = [
            'consumer_id' => $userInfo['id'],
            'image_url' => $params['imageUrl'] == '' ? Constant::DEFAULT_IMAGE : $params['imageUrl'],
            'food_name' => $params['foodName'],
            'vit_a' => $params['vitA'],
            'vit_d' => $params['vitD'],
            'vit_e' => $params['vitE'],
            'vit_k' => $params['vitK'],
            'thiamin' => $params['thiamin'],
            'riboflavin' => $params['riboflavin'],
            'b6' => $params['b6'],
            'b12' => $params['b12'],
            'folate' => $params['folate'],
            'choline' => $params['choline'],
            'vit_c' => $params['vitC'],
            'ca' => $params['ca'],
            'fe' => $params['fe'],
            'i' => $params['i'],
            'zn' => $params['zn'],
            'se' => $params['se'],
            'diet_fiber' => $params['dietFiber'],
        ];

        $weiXin = new Weixin();
        $nutritionAgentId = $weiXin->insertCommon('t_nutrition_agent', $data);

        // 为本营养素添加量词
        $interventionModel = new InterventionModel();
        $dict = $interventionModel->queryDict('nutrition_agent_base_unit', $params['unit']);
        if (!empty($dict)) {
            $dictId = $weiXin->queryCommon('t_sys_dict_new', ['code' => 'nutrition_agent_unit', 'is_delete' => 0, 'op_status' => 0], 'id');
            $weiXin->insertCommon('t_sys_dict_item',
                [
                    'dict_id' => $dictId['id'],
                    'item_key' => $nutritionAgentId,
                    'item_value' => $dict['item_value'],
                    'sort' => $nutritionAgentId,
                    'item_value1' => 1,
                    'item_value2' => $dict['item_value'],
                ]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述  获取自定义营养剂信息
     *
     * @param Request $request
     * @author   zhd
     * @date     2020-07-30 14:35:30
     * @name          time
     */
    public function getCustomNutrition(Request $request)
    {

        $foodId = $request->get("foodId", '');

        if ($foodId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $field = 'image_url imageUrl, food_name foodName, 
        if(vit_a = 0.000, 0, round(vit_a, 1)) vitA, 
        if(vit_d = 0.000, 0, round(vit_d, 1)) vitD, 
        if(vit_e = 0.000, 0, round(vit_e, 1)) vitE, 
        if(vit_k = 0.000, 0, round(vit_k, 1)) vitK, 
        if(thiamin = 0.000, 0, round(thiamin, 1)) thiamin, 
        if(riboflavin = 0.000, 0, round(riboflavin, 1)) riboflavin, 
        if(b6 = 0.000, 0, round(b6, 1)) b6, 
        if(b12 = 0.000, 0, round(b12, 1)) b12, 
        if(folate = 0.000, 0, round(folate, 1)) folate, 
        if(choline = 0.000, 0, round(choline, 1)) choline, 
        if(vit_c = 0.000, 0, round(vit_c, 1)) vitC, 
        if(ca = 0.000, 0, round(ca, 1)) ca, 
        if(fe = 0.000, 0, round(fe, 1)) fe, 
        if(i = 0.000, 0, round(i, 1)) i, 
        if(zn = 0.000, 0, round(zn, 1)) zn, 
        if(se = 0.000, 0, round(se, 1)) se, 
        if(diet_fiber = 0.000, 0, round(diet_fiber, 1)) dietFiber';

        $res = $weiXin->queryCommon('t_nutrition_agent', ['id' => $foodId, 'is_delete' => 0], $field);

        $bloodSugarModel = new BloodSugarModel();
        $unit = $bloodSugarModel->queryDict('nutrition_agent_unit', $foodId);

        $res['unit'] = $unit[0]['item_value2'];

        self::returnMsg(200, $res);
    }

    /**
     * 方法描述  删除自定义营养剂
     *
     * @param Request $request
     * @author   zhd
     * @date     2020-07-30 14:35:30
     * @name          time
     */
    public function deleteCustomNutrition(Request $request)
    {

        $foodId = $request->put("foodId", '');

        if ($foodId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_nutrition_agent', ['id' => $foodId, 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }

    /**
     * 方法描述 获得用户热卡记录值
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-07 19:06:30
     */
    public function getUserKcalSummary(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $date = $request->get("date", date('Y-m-d', time()));
        $type = $request->get("type", '');
//        $birthId = $request->get('deliveryId', '');
//        if (!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $weiXin = new Weixin();
        // date对应的孕育状态
        $bloodSugarService = new BloodSugarService();
        $pregnancyData = $bloodSugarService->getPregnancyDataByDate($userInfo['id'], $date);
        $birthId = $pregnancyData['deliveryId'];
        if ($pregnancyData['isPregnancy']) {
            //孕期
            $res = $weiXin->queryCommonOrder('t_log_intervention',
                [
                    'consumer_id' => $userInfo['id'],
                    'delivery_id' => $birthId,
                    'is_delete' => 0, 'op_status' => 0,
                    'pregnancy_state' => Constant::PREGNANCY_STATE[1]
                ],
                'id, total_heat totalHeat, physical_activity_level physicalActivityLevel, create_time createTime',
                'id desc'
            );
        } else {
            //非孕期
            $res = $weiXin->queryCommonOrder('t_lose_weight_report', [
                'consumer_id' => $userInfo['id'],
                'delivery_id' => $birthId,
                'is_delete' => 0,
                'is_send' => 1
            ], 'id, total_heat totalHeat, activity_level activityLevel, create_time createTime', 'id desc');
        }

        // 查询用户热卡记录表
        $userKcalSummary = $weiXin->queryCommon('t_user_kcal_summary',
            [
                'consumer_id' => $userInfo['id'],
                'delivery_id' => $birthId,
                'record_date' => $date,
                'is_delete' => 0,
            ],
            '*'
        );

        if (empty($res) || $res['id'] == NULL) {

            if ($pregnancyData['isPregnancy']) {
                if ((new StandardRecordService)->getStandardStatus($userInfo['id'], $birthId) === 1) {
                    // 孕期 是否有做标准记录
                    $target = (new StudioService())->calculateKcal($userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], 'light_physical_activity', $date);
                    if (empty($userKcalSummary)) {
                        $kcalItem = [
                            'consumer_id' => $userInfo['id'],
                            'delivery_id' => $birthId,
                            'record_date' => $date,
                            'target_kcal' => $target,
                            'current_group' => $userInfo['group_label']
                        ];
                        $weiXin->insertCommon('t_user_kcal_summary', $kcalItem);
                    } else {
                        if (empty($userKcalSummary['target_kcal']) || floatval($userKcalSummary['target_kcal']) <= 0) {
                            $userKcalSummary['target_kcal'] = $target;
                            $weiXin->updateCommon('t_user_kcal_summary', ['id' => $userKcalSummary['id']], ['target_kcal' => $target]);
                        }
                    }
                    $return = [
                        'breakfastKcal' => !empty($userKcalSummary) && $userKcalSummary['breakfast_kcal'] != NULL ? round($userKcalSummary['breakfast_kcal']) : 0,
                        'breakfastPlusKcal' => !empty($userKcalSummary) && $userKcalSummary['breakfast_plus_kcal'] != NULL ? round($userKcalSummary['breakfast_plus_kcal']) : 0,
                        'lunchKcal' => !empty($userKcalSummary) && $userKcalSummary['lunch_kcal'] != NULL ? round($userKcalSummary['lunch_kcal']) : 0,
                        'lunchPlusKcal' => !empty($userKcalSummary) && $userKcalSummary['lunch_plus_kcal'] != NULL ? round($userKcalSummary['lunch_plus_kcal']) : 0,
                        'dinnerKcal' => !empty($userKcalSummary) && $userKcalSummary['dinner_kcal'] != NULL ? round($userKcalSummary['dinner_kcal']) : 0,
                        'dinnerPlusKcal' => !empty($userKcalSummary) && $userKcalSummary['dinner_plus_kcal'] != NULL ? round($userKcalSummary['dinner_plus_kcal']) : 0,
                        'totalKcal' => !empty($userKcalSummary) && $userKcalSummary['total_kcal'] != NULL ? round((float)$userKcalSummary['total_kcal']) : 0,
                        'targetKcal' => !empty($userKcalSummary) && $userKcalSummary['target_kcal'] != NULL ? $userKcalSummary['target_kcal'] : $target,
                        'recordDate' => $date,
                    ];
                    $return['status'] = (new BloodSugarService())->getKcalStatuses([$return], $userInfo['id'], 1)[$date];
                    $return['pregnancyStatus'] = 1;
                    self::returnMsg(200, $return);
                } else {
                    // 8未做标准测评
                    self::returnMsg(200, ['status' => 8, 'pregnancyStatus' => 1]);
                }
            }
            // 孕期是5没做gdm 非孕期是7没有减重报告
            self::returnMsg(200, ['status' => $pregnancyData['isPregnancy'] ? 5 : 7, 'pregnancyStatus' => $pregnancyData['isPregnancy'] ? 1 : 0]);
        }

        $group = $userInfo['group_label'];

        if ($date != date('Y-m-d', time())) {

            /*if (empty($userKcalSummary) && $group == Constant::OTHER_DISEASE_GROUP) {
                $weiXin->insertCommon('t_user_kcal_summary', ['consumer_id' => $userInfo['id'], 'record_date' => $date, 'current_group' => $group]);
            }
        } else {*/

            if (!empty($userKcalSummary)) {
                $group = $userKcalSummary['current_group'];
            }
        }

        // 如果是其他疾病组则不能进行饮食记录
        /*if ($group == Constant::OTHER_DISEASE_GROUP) {

            self::returnMsg(200, ['status' => 6]);
        }*/

        // 判断当前日期是否是普通版记录 如果是普通版则返回空
        $bloodSugarModel = new BloodSugarModel();
        $info = $bloodSugarModel->getDateRecordByFood($date, $userInfo['id'], $birthId);
        if (!empty($info)) {
            if ($info[0]['report_code'] == "meals_record") {

                self::returnMsg();
            }
        }

        if ($pregnancyData['isPregnancy']) {
            // 低危组处理
            if ($group == Constant::LOW_RISK_GROUP || $group == Constant::OTHER_DISEASE_GROUP) {
                // 如果目标日期是今天 则计算推荐热卡
                if (date('Y-m-d', time()) == $date) {
                    $target = (new StudioService())->calculateKcal($userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $res['physicalActivityLevel'], $date);
                } else {
                    if (empty($userKcalSummary) || floatval($userKcalSummary['target_kcal']) <= 0) {
                        $target = (new StudioService())->calculateKcal($userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $res['physicalActivityLevel'], $date);
                    } else {
                        $target = $userKcalSummary['target_kcal'];
                    }
                }
            } else {
                // 如果目标日期是今天 则计算推荐热卡
                if (date('Y-m-d', strtotime($res['createTime'])) <= $date) {
                    $target = $res['totalHeat'];
                    if ($res['totalHeat'] == 0) {
                        $target = (new StudioService())->calculateKcal($userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $res['physicalActivityLevel'], $date);
                    }
                } else {
                    if (empty($userKcalSummary)) {
                        $target = (new BloodSugarService())->getKcalByDate($userInfo['id'], $userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $date, $birthId);
                        if ($target == NULL) {
                            $target = (new StudioService())->calculateKcal($userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $res['physicalActivityLevel'], $date);
                        }
                    } else {
                        $target = floatval($userKcalSummary['target_kcal']) <= 0 ? (new StudioService())->calculateKcal($userInfo['height'], $pregnancyData['pregnancyWeight'], $pregnancyData['preDate'], $res['physicalActivityLevel'], $date) : $userKcalSummary['target_kcal'];
                    }
                }
            }
        } else {
            if (date('Y-m-d', strtotime($res['createTime'])) <= $date) {
                $target = !empty($res['totalHeat']) ? $res['totalHeat'] : (new StudioService())->calculateLoseWeightKcal($userInfo, $res['activityLevel']);
            } else {
                if (empty($userKcalSummary)) {
                    $target = (new StudioService())->calculateLoseWeightKcal($userInfo, $res['activityLevel']);
                } else {
                    $target = floatval($userKcalSummary['target_kcal']) > 0 ? $userKcalSummary['target_kcal']
                        : (new StudioService())->calculateLoseWeightKcal($userInfo, $res['activityLevel']);
                }
            }
        }

        if (empty($userKcalSummary)) {
            $weiXin->insertCommon('t_user_kcal_summary',
                ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'record_date' => $date, 'target_kcal' => $target, 'current_group' => $group]);
        } else {
            if (date('Y-m-d', strtotime($res['createTime'])) <= $date || floatval($userKcalSummary['target_kcal']) <= 0) {
                $weiXin->updateCommon('t_user_kcal_summary',
                    ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'record_date' => $date],
                    ['target_kcal' => $target, 'current_group' => $group]);
            }
        }

        $return = [
            'breakfastKcal' => !empty($userKcalSummary) && $userKcalSummary['breakfast_kcal'] != NULL ? round($userKcalSummary['breakfast_kcal']) : 0,
            'breakfastPlusKcal' => !empty($userKcalSummary) && $userKcalSummary['breakfast_plus_kcal'] != NULL ? round($userKcalSummary['breakfast_plus_kcal']) : 0,
            'lunchKcal' => !empty($userKcalSummary) && $userKcalSummary['lunch_kcal'] != NULL ? round($userKcalSummary['lunch_kcal']) : 0,
            'lunchPlusKcal' => !empty($userKcalSummary) && $userKcalSummary['lunch_plus_kcal'] != NULL ? round($userKcalSummary['lunch_plus_kcal']) : 0,
            'dinnerKcal' => !empty($userKcalSummary) && $userKcalSummary['dinner_kcal'] != NULL ? round($userKcalSummary['dinner_kcal']) : 0,
            'dinnerPlusKcal' => !empty($userKcalSummary) && $userKcalSummary['dinner_plus_kcal'] != NULL ? round($userKcalSummary['dinner_plus_kcal']) : 0,
            'totalKcal' => !empty($userKcalSummary) && $userKcalSummary['total_kcal'] != NULL ? round((float)$userKcalSummary['total_kcal']) : 0,
            'targetKcal' => round($target),
            'recordDate' => $date,
        ];

        $return['status'] = (new BloodSugarService())->getKcalStatuses([$return], $userInfo['id'], 1)[$date];
        $return['pregnancyStatus'] = $pregnancyData['isPregnancy'] ? 1 : 0;
        self::returnMsg(200, $return);
    }

    /**
     * 方法描述 获取记录表单
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-13 15:14:30
     */
    public function queryRecordForm(Request $request)
    {

    }

    /**
     * 方法描述 获取血糖记录信息 如传时期则查询指定日期的信息 如不传日期则查询最近一天的信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-09 10:14:30
     */
    public function queryRecodeInfo(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $infoData = $request->get('date', '');

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'result.delivery_id' => $userInfo['birthId'],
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

        if ($recordCode == 'motion_record') {             //运动
            $totalSportsCount = count($result);

            $sportsWays = (new BloodSugarModel())->selectCommon(
                't_consumer_sport_way',
                ['is_enable' => 1],
                'name, icon',
                'use_count desc');
            $sportsRes = [];
            foreach ($sportsWays as $row) {
                $sportsRes[$row['name']] = $row['icon'];
            }

            $totalSportsMin = 0;                    //运动总时长
            foreach ($result as &$row) {
                //todo 运动ICON
                $row['icon'] = !empty($sportsRes[$row['recordKey']]) ? $sportsRes[$row['recordKey']] : Constant::CONSUMER_SPORTS_DEFAULT_ICON;
                $totalSportsMin += floatval($row['value']);
            }
            $resArray = $this->resentFiled($result, $recordCode);

            $result = [
                'res' => $resArray,
                'totalSportsCount' => $totalSportsCount,            //运动总次数
                'totalSportsMin' => $totalSportsMin
            ];

            self::returnMsg(200, $result);
        }

        $resArray = $this->resentFiled($result, $recordCode);

        /*$data = array_values($resArray);

        if (key($resArray) != NULL) {
            $data[0]['recordDate'] = key($resArray);
        }*/

        self::returnMsg(200, $resArray);
    }

    public function queryLastRecode(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        $date = $request->param('date', '');

        $cgm = (new CgmService())->getLastRecord($consumerId, $date);

        $bloodSugarModel = new BloodSugarModel();
        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $consumerId,
            'result.delivery_id' => $userInfo['birthId'],
            'indicator.report_code' => 'blood_sugar_record',
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        // 若日期不等于空则为精确查询
        if ($date != '') {
            $where['record_date'] = $date;
            // 查询指定日期
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
        } else {
            // 查询最近一天
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 0);
        }
        if (empty($cgm)) {
            $resData = ['type' => 1, 'list' => $this->resentFiled($result, 'blood_sugar_record')];
        } else if (empty($result)) {
            $resData = ['type' => 2, 'list' => [date('H:i', strtotime($cgm[0]['time'])) => $cgm[0]]];
        } else {
            if (strtotime($cgm[0]['time']) > strtotime($result[0]['recordDate'])) {
                $resData = ['type' => 2, 'list' => [date('H:i', strtotime($cgm[0]['time'])) => $cgm[0]]];
            } else {
                $resData = ['type' => 1, 'list' => $this->resentFiled($result, 'blood_sugar_record')];
            }
        }

        self::returnMsg(200, $resData);
    }


    public function getFoodInfo(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $type = $request->get("type", 0);
        $foodId = $request->get("foodId", '');

        if ($foodId == '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        if ($type == 0) {
            $table = 't_standard_food';
            $code = 'standard_food_unit';
            $field = "id foodId, food_name foodName, image_url imageUrl, round(IF(energy_kcal>0,energy_kcal,0)) energyKcal, 100 as weight, gi_type giType";
        } else {
            $table = 't_nutrition_agent';
            $code = 'nutrition_agent_unit';
            $field = 'id foodId, food_name foodName, image_url imageUrl, "" as energyKcal, "" as weight';
        }

        $foodInfo = $weiXin->queryCommon($table,
            [
                'id' => $foodId,
                'is_delete' => 0
            ], $field);
        $bloodSugarModel = new BloodSugarModel();
        $unit = $bloodSugarModel->queryDict($code, $foodId);

        // 判断是否具有量词的权限
        $permissionsList = (new PermissionsService())->getUserPermissions($userInfo['id']);

        if (empty($permissionsList) || $permissionsList['dict_unit'] == 0) {
            if (empty($unit)) {
                $foodInfo['unit'] = $unit;
            } else {
                foreach ($unit as $item => $value) {
                    if ($value['item_value'] == Constant::G) {
                        $foodInfo['unit'] = [$value];
                        break;
                    }
                }
            }
        } else {
            $foodInfo['unit'] = $unit;
        }
        $foodInfo['unit'] = $unit;
        $foodInfo['baseInfo'] = $foodInfo['energyKcal'] . '千卡/100克';
        $foodInfo['isEstimate'] = 0;

        if ($table == 't_standard_food') {
            $isEstimate = $weiXin->queryCommon('t_food_estimate_weight', ['food_id' => $foodId, 'is_delete' => 0], 'id');
            $foodInfo['isEstimate'] = empty($isEstimate) ? 0 : 1;
        }

        self::returnMsg(200, $foodInfo);
    }

    /**
     * 方法描述 获取估算重量图片
     *
     * @param
     * @name time
     * @return array
     * @author   zhd
     * @date 2020-10-12 15:42:30
     */
    public function getEstimateWeight(Request $request)
    {

        $foodId = $request->get('foodId', '');
        if ($foodId == '') {
            self::returnMsg(4400);
        }

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $bloodSugarModel = new BloodSugarModel();
        $result = $bloodSugarModel->selectCommon('t_food_estimate_weight', ['food_id' => $foodId, 'is_delete' => 0], 'estimate_img estimateImg, estimate_name estimateName, food_id foodId');

        self::returnMsg(200, $result);
    }


    /**
     * 获取用户运动方式
     */
    public function getSportsWay()
    {
        $where = ['is_enable' => 1];
        $list = (new BloodSugarModel())->selectCommon('t_consumer_sport_way',
            $where, 'name, icon', 'use_count desc');

        self::returnMsg(200, $list);
    }

    /**
     * 方法描述 添加血糖记录 或 修改血糖记录
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-09 10:14:30
     */
    public function operationBloodSugarInfo(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $param = $request->post();
        $bloodSugarValidate = new BloodSugarValidate();

        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : $userInfo['birthId'];

        if (!$bloodSugarValidate->scene('checkData')->check($param)) {
            self::returnMsg(4400, []);
        }

        if (!isset($param['indicatorList']) || $param['indicatorList'] == NULL) {
            self::returnMsg(4400);
        }

        // 记录时间不能大于当前时间
        if (strtotime($param['recordDate']) > time()) {
            self::returnMsg(4400, [], '记录时间不能大于当前时间');
        }

        // 参数校验
        $bloodSugarModel = new BloodSugarModel();
        $field =
            'indicator_code indicatorCode, low_standard lowStandard, high_standard highStandard, one_day_only oneDayOnly';
        $indicator = $bloodSugarModel->selectCommon(
            't_user_indicator',
            ['report_code' => $param['recordCode'], 'is_delete' => 0, 'op_status' => 0],
            $field
        );

        if (empty($indicator)) {
            self::returnMsg(444);
        }

        $bloodSugarService = new BloodSugarService();

        // 进行参数校验
        $flag = 0;
        foreach ($param['indicatorList'] as $item => &$value) {
            if (!empty($value['startTime']) && !empty($value['endTime'])) {
                $diffMinutes = DateUtil::calculateTimeDiffMinutes($value['startTime'], $value['endTime']);            //计算分钟
                if ($diffMinutes < 0) self::returnMsg(4400, [], '请选择正确的时间段');

                $value['value'] = $diffMinutes;
                $value['valueUnit'] = '分钟';
            }

            if ($value['value'] != '' || $value['value'] === 0) {

                $flag = 1;

                $key = '';
                foreach ($indicator as $i1 => $v1) {

                    if (!array_search($value['indicatorCode'], $v1)) {
                        continue;
                    } else {
                        $key = $i1;
                    };
                }

                if ($key === '') {
                    self::returnMsg(4400, [], '未知的指标类型');
                }

                // 参数值校验
                if ($indicator[$key]['lowStandard'] != NULL && $indicator[$key]['highStandard'] != NULL) {
                    // 低标准值
                    $lowStandard = $indicator[$key]['lowStandard'];

                    // 高标准值
                    $highStandard = $indicator[$key]['highStandard'];

                    if (!($lowStandard < $value['value'] && $value['value'] <= $highStandard)) {
                        self::returnMsg(4400, [], '参数值必须在' . $lowStandard . '-' . $highStandard . '之间');
                    }
                }
            }
            if (isset($value['baseValue']) && $value['baseValue'] != '') {
                if ($value['baseValue'] < 0) {
                    self::returnMsg(4400, [], '基础值不正确');
                }
                $flag = 1;
            }
        }

        if ($flag == 0) {
            self::returnMsg(4400);
        }

        $template = [];
        foreach ($indicator as $item1 => $value1) {
            $template[$value1['indicatorCode']] = $value1['oneDayOnly'];
        }

        // 进行 新增 或 修改操作
        foreach ($param['indicatorList'] as $item) {

            //if ($item['value'] != '') {

            if ($item['value'] == '') {
                $item['value'] = NULL;
            }
            if (!isset($value['baseValue']) || $item['baseValue'] == '' || $item['baseValue'] < 0) {
                $item['baseValue'] = NULL;
            }

            $startTime = !empty($item['startTime']) ? $item['startTime'] : '';
            $endTime = !empty($item['endTime']) ? $item['endTime'] : '';

            $weiXin = new Weixin();

            $recordKey = isset($item['recordKey']) ? $item['recordKey'] : NULL;
            $extraType = isset($item['extraType']) ? $item['extraType'] : NULL;

            $event = [
                'consumerId' => $userInfo['id'],
                'recordDate' => $param['recordDate'],
                'recordType' => $item['indicatorCode'],
                'recordKey' => $recordKey,
                'recordValue' => $item['value'],
                'valueUnit' => $item['valueUnit'],
            ];

            // 加入精准法记录
            if ($param['recordCode'] == 'meals_record_plus' && isset($param['isAccurate']) && $param['isAccurate'] == 1) {

                $filter = [
                    'record_date' => $param['recordDate'],
                    'is_delete' => 0,
                    'consumer_id' => $userInfo['id'],
                    'delivery_id' => $birthId
                ];
                $log = $weiXin->queryCommon('t_log_accurate', $filter, 'id');
                if (empty($log)) {
                    $filter['operate_time'] = date('Y-m-d H:i:s', time());
                    $weiXin->insertCommon('t_log_accurate', $filter);
                } else {
                    $weiXin->updateCommon('t_log_accurate', $filter, ['operate_time' => date('Y-m-d H:i:s', time())]);
                }
            }

            //同步参数
            $syncData = [
                'mobile' => $userInfo['mobile'],
                'sportsName' => $recordKey,
                'startTime' => $startTime,
                'endTime' => $endTime,
                'recordDate' => $param['recordDate'],
            ];

            // 若传id则直接进行修改操作
            if (isset($item['resultId']) && $item['resultId'] != NULL) {
                $syncData['resultId'] = $item['resultId'];
                $syncData['isUpdate'] = 1;
                // 对饮食plus进行计算热卡
                if ($param['recordCode'] == 'meals_record_plus' && $item['indicatorCode'] != 3007) {
                    // 修改热卡
                    $this->sendEventPlus('calculate_plus_kcal', $event, 2, $birthId);
                }
                $where = [
                    'consumer_id' => $userInfo['id'],
                    'delivery_id' => $birthId,
                    'record_date' => $param['recordDate'],
                    'record_type' => $item['indicatorCode'],
                    'id' => $item['resultId'],
                ];

                $recordTargetDate = isset($item['recordTargetDate']) ? $item['recordTargetDate'] : NULL;
                $weiXin->updateCommon(
                    't_user_record_result',
                    $where,
                    ['record_key' => $recordKey, 'record_value' => $item['value'], 'base_value' => $item['baseValue'],
                        'value_unit' => $item['valueUnit'],
                        'record_target_date' => $recordTargetDate, 'extra_type' => $extraType, 'start_time' => $startTime, 'end_time' => $endTime
                    ]
                );
            } else {
                $res = NULL;
                if ($item['indicatorCode'] != 4001) {
                    // 查询数据是否存在
                    $queryWhere = [
                        'consumer_id' => $userInfo['id'],
                        'delivery_id' => $birthId,
                        'record_date' => $param['recordDate'],
                        'record_type' => $item['indicatorCode'],
                        'op_status' => 0,
                        'is_delete' => 0,
                    ];
                    $res = $weiXin->queryCommon('t_user_record_result', $queryWhere, 'id');
                }

                // 若目标日没有数据 则直接插入数据
                if (empty($res) || $res['id'] == NULL) {

                    // 对饮食plus进行计算热卡
                    if ($param['recordCode'] == 'meals_record_plus' && $item['indicatorCode'] != 3007) {
                        // 修改热卡
                        $this->sendEventPlus('calculate_plus_kcal', $event, 1, $birthId);

                    }
                    // TODO 操作食物记录信息
                    if ($param['recordCode'] == 'meals_record_plus') {
                        if ($item['indicatorCode'] != 3007) {
                            $this->chooseFoodRecord($userInfo['id'], $recordKey, 0, $birthId);
                        } else {
                            $this->chooseFoodRecord($userInfo['id'], $recordKey, 1, $birthId);
                        }
                    }

                    // TODO 操作药品记录信息
                    if ($param['recordCode'] == 'use_medicine_record') {
                        $this->chooseMedicineRecord($userInfo['id'], $recordKey, $birthId);
                    }

                    $newResultId = $weiXin->insertCommon(
                        't_user_record_result',
                        [
                            'record_key' => $recordKey,
                            'record_date' => $param['recordDate'],
                            'record_type' => $item['indicatorCode'],
                            'record_value' => $item['value'],
                            'base_value' => $item['baseValue'],
                            'consumer_id' => $userInfo['id'],
                            'delivery_id' => $birthId,
                            'value_unit' => $item['valueUnit'],
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'record_target_date' => isset($item['recordTargetDate']) ? $item['recordTargetDate'] : NULL,
                            'extra_type' => $extraType
                        ]
                    );
                    $syncData['resultId'] = $newResultId;
                } else {

                    // 若目标日有数据 则判断是否当日数据唯一
                    if (isset($template[$item['indicatorCode']]) && $template[$item['indicatorCode']] == 1) {

                        // 对饮食plus进行计算热卡
                        if ($param['recordCode'] == 'meals_record_plus' && $item['indicatorCode'] != 3007) {
                            // 修改热卡
                            $this->sendEventPlus('calculate_plus_kcal', $event, 2, $birthId);
                        }

                        // 若不唯一的数据出现重复记录 则覆盖之前的值
                        $queryWhere['record_key'] = $recordKey;

                        // 若类型为用药记录 不检查重复数据
                        if ($param['recordCode'] == 'use_medicine_record') {
                            $isExist = [];
                        } else {
                            $isExist = $weiXin->queryCommon('t_user_record_result', $queryWhere, 'id');
                        }

                        if (!empty($isExist) && $isExist['id'] != NULL) {
                            $weiXin->updateCommon('t_user_record_result', $queryWhere,
                                ['record_value' => $item['value'], 'base_value' => $item['baseValue'], 'value_unit' => $item['valueUnit'], 'start_time' => $startTime, 'end_time' => $endTime]);
                        } else {

                            // TODO 操作食物记录信息
                            if ($param['recordCode'] == 'meals_record_plus') {
                                if ($item['indicatorCode'] != 3007) {
                                    $this->chooseFoodRecord($userInfo['id'], $recordKey, 0, $birthId);
                                } else {
                                    $this->chooseFoodRecord($userInfo['id'], $recordKey, 1, $birthId);
                                }
                            }

                            if ($param['recordCode'] == 'use_medicine_record') {
                                $this->chooseMedicineRecord($userInfo['id'], $recordKey, $birthId);
                            }

                            $weiXin->insertCommon(
                                't_user_record_result',
                                [
                                    'record_key' => $recordKey,
                                    'record_date' => $param['recordDate'],
                                    'record_type' => $item['indicatorCode'],
                                    'record_value' => $item['value'],
                                    'base_value' => $item['baseValue'],
                                    'consumer_id' => $userInfo['id'],
                                    'delivery_id' => $birthId,
                                    'value_unit' => $item['valueUnit'],
                                    'start_time' => $startTime,
                                    'end_time' => $endTime,
                                    'record_target_date' => isset($item['recordTargetDate']) ? $item['recordTargetDate'] : NULL,
                                    'extra_type' => $extraType
                                ]
                            );
                        }
                    }

                    if (isset($template[$item['indicatorCode']]) && $template[$item['indicatorCode']] == 0) {

                        // 对饮食plus进行计算热卡
                        if ($param['recordCode'] == 'meals_record_plus' && $item['indicatorCode'] != 3007) {
                            // 修改热卡
                            $this->sendEventPlus('calculate_plus_kcal', $event, 2, $birthId);
                        }

                        $where1 = [
                            'consumer_id' => $userInfo['id'],
                            'delivery_id' => $birthId,
                            'record_date' => $param['recordDate'],
                            'record_type' => $item['indicatorCode'],
                        ];
                        $weiXin->updateCommon(
                            't_user_record_result',
                            $where1,
                            [
                                'record_key' => $recordKey,
                                'record_value' => $item['value'],
                                'base_value' => $item['baseValue'],
                                'value_unit' => $item['valueUnit'],
                                'record_target_date' => isset($item['recordTargetDate']) ? $item['recordTargetDate'] : NULL,
                                'extra_type' => $extraType
                            ]
                        );
                    }
                }
            }

            if ($item['indicatorCode'] == 4001) {
                (new DoctopiaService())->syncConsumerSportsData($syncData);
            }

            if ($recordKey) {            //运动方式统计
                $sportsWay = $weiXin->queryCommon('t_consumer_sport_way', ['name' => $recordKey], 'id, use_count');
                if (!empty($sportsWay)) {
                    $weiXin->updateCommon('t_consumer_sport_way',
                        ['id' => $sportsWay['id']], ['use_count' => intval($sportsWay['use_count']) + 1]);
                } else {
                    $weiXin->insertCommon('t_consumer_sport_way', ['name' => $recordKey, 'use_count' => 1]);
                }
            }

            //}
        }

        // $bloodSugarService->operationLatestTime($userInfo['id'], $param['recordCode']);

        // 进行血糖记录处理
        $permissions = (new PermissionsService())->getUserPermissions($userInfo['id']);
        if ($permissions['blood_suger_warning'] == 1) {
            $message = $bloodSugarService->operationBloodSugar($param['recordDate'], $param['recordCode'], $param['indicatorList'], $userInfo);
            self::returnMsg(200, $message);
        }

        self::returnMsg();
    }

    public function noMealsRecord(Request $request)
    {

        $param = $request->post();
        $userInfo = $request->userInfo;

        if ($param['recordDate'] == NULL || $param['recordType'] == NULL) {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $insert = [
            'consumer_id' => $userInfo['id'],
            'delivery_id' => $userInfo['birthId'],
            'record_date' => $param['recordDate'],
            'record_type' => $param['recordType'],
            'extra_type' => 1,
        ];
        $weiXin->insertCommon('t_user_record_result', $insert);

        self::returnMsg();
    }

    /**
     * 方法描述 操作饮食plus版本
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-07 11:02:30
     */
    public function operationEatPlus(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

    }

    /**
     * 方法描述 删除记录信息
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-09 10:14:30
     */
    public function deleteRecord(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $resultIdArray = $request->post("resultIdArray", '');
        if ($resultIdArray == '') {
            self::returnMsg(4400);
        }
        $birthId = $request->post('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = $userInfo['birthId'];

        $bloodSugarModel = new BloodSugarModel();
        $indicator = $bloodSugarModel->selectCommon('t_user_indicator',
            [
                'report_code' => 'meals_record_plus',
                'is_delete' => 0,
                'op_status' => 0,
                'is_special' => 0
            ], 'indicator_code');

        $indicatorArray = [];
        foreach ($indicator as $item => $value) {
            $indicatorArray[] = $value['indicator_code'];
        }

        $weiXin = new Weixin();
        foreach ($resultIdArray as $key => $value) {
            $info = $weiXin->queryCommon('t_user_record_result',
                ['id' => $value, 'op_status' => 0], 'record_date, record_key, record_value, value_unit, record_type');

            if (in_array($info['record_type'], $indicatorArray)) {
                $event = [
                    'consumerId' => $userInfo['id'],
                    'recordDate' => $info['record_date'],
                    'recordType' => $info['record_type'],
                    'recordKey' => $info['record_key'],
                    'recordValue' => 0,
                    'valueUnit' => $info['value_unit'],
                ];

                $this->sendEventPlus('calculate_plus_kcal', $event, 2, $birthId);
            }

            $weiXin->updateCommon('t_user_record_result', ['id' => $value, 'op_status' => 0], ['op_status' => 1]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询 血糖表格
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020:05:11 10:14:30
     */
    public function queryBloodSugarTable(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $page = $request->get('page', '1');

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        $endDate = date("Y-m-d", time());
        $bloodSugarModel = new BloodSugarModel();

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'result.delivery_id' => $userInfo['birthId'],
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

            $whereTwo = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $userInfo['id']],
                ['result.delivery_id', '=', $userInfo['birthId']],
                ['result.record_date', '>=', $target['startDate']],
                ['result.record_date', '<=', $target['endDate']],
                ['indicator.report_code', '=', $recordCode],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
            ];

            // 查询相应数据
            $result = $bloodSugarModel->queryBloodSugarInfo($whereTwo, 1);

            // 组装结果集的时间序列
            $result = $this->dateSequence($result, $recordCode, $target['startDate'], $target['endDate'], $userInfo['birthId'], $userInfo['last_menstrual']);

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
    public function queryBloodSugarCurve(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        $bloodSugarModel = new BloodSugarModel();

        $field = 'value_days valueDays, is_interval isInterval, is_today isToday, interval_days intervalDays';

        $curveRule = $bloodSugarModel->selectCommon(
            't_user_record_curve_rule',
            ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0],
            $field
        );

        if (empty($curveRule)) {
            self::returnMsg(444, [], '曲线规则信息不存在');
        }

        $maxValueDay = $this->countMaxValueDay($curveRule);

        $startDate = date('Y-m-d', strtotime('-' . $maxValueDay . ' day', time()));
        $where = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $userInfo['id']],
            ['result.delivery_id', '=', $userInfo['birthId']],
            ['result.record_date', '>=', $startDate],
            ['indicator.report_code', '=', $recordCode],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
        ];

        // 查询相应数据
        $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);

        // 加载时间序列结果
        $res = $this->dateSequence($result, $recordCode, $startDate, date('Y-m-d', time()), $userInfo['birthId'], $userInfo['last_menstrual']);

        $collection = ['pregnancyLimit' => config('bloodsugar.value'), 'nonPregnancyLimit' => config('bloodsugar.non_value'), 'data' => [], 'pregnancyDate' => $userInfo['last_menstrual']];
        foreach ($curveRule as $item => $value) {
            $data = $this->extractIntervalData(
                $res,
                $value['valueDays'],
                $value['isInterval'],
                $value['isToday'],
                $value['intervalDays']
            );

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

        $field =
            'curve_alias curveAlias, indicator_code_list indicatorCodeList, value_days valueDays, is_interval isInterval, is_today isToday, interval_days intervalDays, indicator_alias indicatorAlias';

        $curveRule = $bloodSugarModel->selectCommon(
            't_user_record_curve_rule',
            ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0],
            $field
        );

        if (empty($curveRule)) {

            self::returnMsg(444);
        }

        $collection = [];

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'result.delivery_id' => $userInfo['birthId'],
            'indicator.report_code' => $recordCode,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        foreach ($curveRule as $item => $value) {
            $alias = $value['curveAlias'];
            // 若没有 , 号 则直接进行查询
            if (strpos($value['indicatorCodeList'], ',') === FALSE) {

                $last = $this->curveDataConversion($where, $value, $userInfo, $recordCode);

                $collection[$alias][$value['valueDays']][$value['indicatorAlias']] = $last;
            } else {

                // 指标code
                $indicatorCodeList = explode(',', $value['indicatorCodeList']);
                // 指标别名
                $indicatorAlias = explode(',', $value['indicatorAlias']);
                foreach ($indicatorCodeList as $k => $v) {

                    $value['indicatorCodeList'] = $v;
                    $last = $this->curveDataConversion($where, $value, $userInfo, $recordCode);

                    $collection[$alias][$value['valueDays']][$indicatorAlias[$k]] = $last;
                }
            };
        }

        self::returnMsg(200, $collection);
    }

    /**
     * 过滤数据库查询结果集
     *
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

    /**
     * 构建日期结果序列
     *
     * @param $data
     * @param $startDate
     * @param $endDate
     * @return array
     */
    private function dateSequence($data, $recordCode, $startDate, $endDate, $birthId, $pregnancyDate)
    {

        $bloodSugarModel = new BloodSugarModel();
        $resCodeList = $bloodSugarModel->selectCommon(
            't_user_indicator',
            ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0],
            'indicator_code indicatorCode'
        );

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
     * 处理血糖记录表的开始、结束时间判定
     *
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
     *
     * @param $where
     * @param $value
     * @param $userInfo
     * @param $recordCode
     * @return array
     */
    private function curveDataConversion($where, $value, $userInfo, $recordCode)
    {

        $where['result.record_type'] = $value['indicatorCodeList'];

        // 查询
        $bloodSugarModel = new BloodSugarModel();
        $recordDate = $bloodSugarModel->querySpecifiedInfo($where, 'max(record_date) recordDateMax');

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
            ['result.delivery_id', '=', $userInfo['birthId']],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $recordDate[0]['recordDateMax']],
            ['indicator.report_code', '=', $recordCode],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_type', '=', $value['indicatorCodeList']],
        ];

        // 查询相应数据
        $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
        // 该方法没用 后面两个参数随便传
        $resultArr = $this->dateSequence($result, $recordCode, $startDate, $recordDate[0]['recordDateMax'], '', '');

        if ($value['isInterval'] == 0) {

            // 切换数据排序顺序
            $last = [];
            $count = count($resultArr);

            for ($i = 0; $i < count($resultArr); $i++) {
                $last[] = [
                    'value' => $resultArr[$count - 1][$value['indicatorCodeList']],
                    'date' => $resultArr[$count - 1]['date'],
                    'dateStr' => $resultArr[$count - 1]['dateStr'],
                    'timeStamp' => $resultArr[$count - 1]['timeStamp'],
                ];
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

                            $last[] = [
                                'value' => $v2[$value['indicatorCodeList']],
                                'date' => $v2['date'],
                                'dateStr' => $v2['dateStr'],
                                'timeStamp' => $v2['timeStamp'],
                            ];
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
     *
     * @param $valueDays    取值天数
     * @param $isInterval   是否间隔
     * @param $isToday      是否计算今天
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

    private function sendEventPlus($event, $data, $flag, $birthId = '')
    {
        $data['flag'] = $flag;
        (new EventService())->sendEvent($event, $data, $birthId);
    }

    /**
     * 方法描述 选择食物记录
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-23 19:48:30
     */
    private function chooseFoodRecord($consumerId, $foodId, $type, $birthId = '')
    {

        $weiXin = new Weixin();

        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $params = ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'food_id' => $foodId, 'type' => $type];
        $res = $weiXin->queryCommon('t_log_choose_food', $params, '*');
        if (empty($res)) {
            $params['choose_count'] = 1;
            $weiXin->insertCommon('t_log_choose_food', $params);
        } else {
            $weiXin->updateCommon('t_log_choose_food', $params, ['choose_count' => $res['choose_count'] + 1]);
            $params['choose_count'] = $res['choose_count'] + 1;
        }

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";params:" . json_encode($params), 'log');
    }

    /**
     * 方法描述 选择药品记录
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-07-23 19:48:30
     */
    private function chooseMedicineRecord($consumerId, $medicineId, $birthId = '')
    {

        $weiXin = new Weixin();
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $res = $weiXin->queryCommon('t_log_choose_medicine',
            ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'medicine_id' => $medicineId], '*');
        if (empty($res)) {
            $weiXin->insertCommon('t_log_choose_medicine',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'medicine_id' => $medicineId, 'choose_count' => 1]);
        } else {
            $weiXin->updateCommon('t_log_choose_medicine',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'medicine_id' => $medicineId], ['choose_count' => $res['choose_count'] + 1]);
        }
    }
}
