<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/12/2 14:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\consumer\controller\v1\BloodSugarController;
use app\consumer\model\BiochemicalModel;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\EvaluationModel;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\service\BloodPressureService;
use app\doctor\model\dict\ConsumerControlDictModel;
use app\doctor\model\dict\HospitalControlDictItemModel;
use app\doctor\model\dict\HospitalControlDictItemRemindModel;
use app\doctor\model\StudioModel;
use app\doctor\model\VisitRecordModel;
use app\doctor\service\CgmService;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\InterventionTemplateUtil;
use PHPUnit\Runner\Filter\IncludeGroupFilterIterator;
use think\facade\Cache;
use think\facade\Log;

class StudioService
{

    /**
     * 方法描述 获取健康中心列表权限数据
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2020-12-02 14:34:30
     */
    public function getCenterList($consumerId, $userInfo)
    {

        // 查询健康中心列表
        $weiXin = new Weixin();

        $studioModel = new StudioModel();
        $hos = $studioModel->countUseHealthCenter($consumerId);

        $status = $userInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[0] ? 'consumer_progestation_report' : 'consumer_health_center';

        $res = $weiXin->queryDataDict($status, 1, 99);
        $resArray = $res->toArray();
        $data = $resArray['data'];

        if (empty($hos)) {

            foreach ($data as $item => $value) {
                $data[$item]['flag'] = 1;
            }

            return $data;
        }

        // 查询用户权限列表数据
        $bloodSugarModel = new BloodSugarModel();
        $centerPermission = $bloodSugarModel->selectCommon('t_report_permission',
            [
                'rel_outpatient_id' => $hos[0]['relOutpatientId'],
                'is_delete' => 0,
                'pregnancy_state' => $userInfo['pregnancy_state'],
            ], 'center_value centerValue, 1 flag');

        $target = [];
        foreach ($centerPermission as $item => $value) {
            $target[$value['centerValue']] = $value;
        }

        foreach ($data as $item => $value) {
            if (isset($target[$value['item_value']])) {
                $data[$item]['flag'] = 1;
            } else {
                $data[$item]['flag'] = 0;
            }
        }

        return $data;
    }


    /**
     * 用户筛查列表
     */
    public function getConsumerDictList($consumerId, $userInfo, $hospitalId, $hospitalVersionType, $isVip, $outpatientId, $birthId = '')
    {
        $dictList = $this->getCenterList($consumerId, $userInfo);

        $consumerServiceFlag = 1;       //付费用户权限标识
        $isDidDict = 0;             //是否做过筛查

        if ($hospitalVersionType == HospitalModel::VERSION_TYPE_CONSUMER_PAY && !$isVip) {           //用户付费版本
            $consumerServiceFlag = 0;
        }

        if (Constant::PREGNANCY_STATE[1] == $userInfo['pregnancy_state']) {               //孕期内推荐
            $model = new Weixin();
            //获取医院推荐筛查
            $dictWhere = ['hospital_id' => $hospitalId, 'is_delete' => 0];
            $dict = $model->queryCommon('t_sys_dict_recommended', $dictWhere, 'item_key');
            if (!$dict) {       //获取默认推荐筛查
                $dictWhere = ['is_detault' => 1, 'is_delete' => 0];
                $dict = $model->queryCommon('t_sys_dict_recommended', $dictWhere, 'item_key');
            }
            if (!empty($dict['item_key'])) {
                $topDict = [];
                foreach ($dictList as $key => &$row) {
                    $row['isRecommend'] = 0;
                    if ($row['item_value'] == $dict['item_key']) {           //置顶(推荐)
                        $row['isRecommend'] = 1;
                        $topDict = $row;
                        unset($dictList[$key]);
                    }
                }

                //是否做过筛查
                if (!$consumerServiceFlag) {
                    $visitModel = new VisitRecordModel();
                    $visitParam = ['consumerId' => $consumerId];
                    switch ($dict['item_key']) {
                        case 'risk_screening':          //高危
                            if ($visitModel->getRiskList($visitParam, $birthId)) $isDidDict = 1;
                            break;
                        case 'gdm':          //GDM
                            if ($visitModel->getInterventionList($visitParam, $birthId)) $isDidDict = 1;
                            break;
                        case 'ffq':          //FFQ
                            if ($visitModel->getFfqList($visitParam, $birthId)) $isDidDict = 1;
                            break;
                        case 'accurate':          //孕期营养
                            if ($visitModel->getFoodList($visitParam, $birthId)) $isDidDict = 1;
                            break;
                        case 'weight':          //体重
                            if ($visitModel->getWeightList($visitParam, $birthId)) $isDidDict = 1;
                            break;
                    }
                }

                if ($topDict) array_unshift($dictList, $topDict);
            }
        }

        //医院控制项
        $hospitalDictList = (new HospitalControlDictItemModel())->fetchRowsByHospitalId($hospitalId, 'item_key');
        $hospitalItemKey = array_column($hospitalDictList, 'item_key');

        $remind = [];              //医院门诊提醒文案
        $consumerItemKey = [];              //用户控制项（打开）
        if ($hospitalItemKey) {
            $rWhere = [
                ['hospital_id', '=', $hospitalId],
                ['outpatient_id', 'in', [0, $outpatientId]]
            ];
            $remind = (new HospitalControlDictItemRemindModel())->fetchRow($rWhere, 'text');

            $cWhere = ['hospital_id' => $hospitalId, 'consumer_id' => $consumerId];
            $consumerDictList = (new ConsumerControlDictModel())->fetchRows($cWhere, 'item_key');
            $consumerItemKey = array_column($consumerDictList, 'item_key');
        }

        foreach ($dictList as &$row) {
            $isClose = 0;
            if (in_array($row['item_value'], $hospitalItemKey) && !in_array($row['item_value'], $consumerItemKey)) {
                $isClose = 1;
            }
            $row['isClose'] = $isClose;
        }

        return [
            'dictList' => $dictList,
            'consumerServiceFlag' => $consumerServiceFlag,
            'isDidDict' => $isDidDict,
            'controlRemindText' => $remind ? $remind['text'] : ''
        ];
    }


    public function hotCardTemplate($hotCardValue, $type = '')
    {
        /** 查询缓存 */
        $temp = Cache::store('redis')->get(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $type, $hotCardValue));
        if ($temp == NULL || $temp == FALSE) {
            $weiXin = new Weixin();
            $distribution = $weiXin->queryCommon(
                't_nutrition_distribution',
                ['template_type' => $hotCardValue, 'is_delete' => 0, 'type' => $type],
                'distribution_list distributionList,weight_ratio weightRatio,recipe recipe, old_recipe oldRecipe'
            );
            if (!empty($distribution)) {
                $weightRatio = json_decode($distribution['weightRatio'], TRUE);
                foreach ($weightRatio['food'] as $item => $value) {
                    $weightRatio['food'][$item]['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
                }
                $distribution['distributionList'] = json_decode($distribution['distributionList'], TRUE);
                $distribution['recipe'] = [json_decode($distribution['recipe'], TRUE)];
                $distribution['weightRatio'] = $weightRatio;

                $distribution['radio'] = CalculatUtil::calculateRadio($distribution['distributionList']);
                $distribution['oldRecipe'] = json_decode($distribution['oldRecipe'], TRUE);

                /** 添加入缓存 */
                Cache::store('redis')->set(
                    sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $type, $hotCardValue),
                    $distribution,
                    43200
                );
            }
        } else {
            $distribution = $temp;
        }

        return $distribution;
    }

    /**
     * 方法描述 获取目标食谱模板
     *
     * @param $hotCardValue
     * @author   zhd
     * @date 2021-03-09 15:16:30
     * @name time
     */
    public function targetRecipeTemplate($hotCardValue, $relOutpatientId)
    {

        // 1. 查询是否存在医院自定义的对应食谱模板
        $bloodSugarModel = new BloodSugarModel();
        $recipeList = $bloodSugarModel->selectCommon('t_recipe_template',
            [
                'calorie' => $hotCardValue,
                'rel_outpatient_id' => $relOutpatientId,
                'is_delete' => 0
            ], 'calorie, food_num foodNum, title, recipe, distribution_list distributionList, weight_ratio weightRatio, is_default isDefault, radio');

        $recipe = [
            'recipeList' => [],
            'defaultRecipe' => [],
            'computer' => []
        ];

        foreach ($recipeList as $item => $value) {
            $local = [
                'calorie' => $value['calorie'],
                'foodNum' => $value['foodNum'],
                'title' => $value['isDefault'] == 1 ? $value['title'] . '（医院模板）' : $value['title'],
                'recipe' => json_decode($value['recipe'], TRUE),
                'distributionList' => json_decode($value['distributionList'], TRUE),
                'weightRatio' => json_decode($value['weightRatio'], TRUE),
                'isDefault' => $value['isDefault'],
                'radio' => json_decode($value['radio'], TRUE),
            ];
            $recipe['recipeList'][] = $local;

            if ($value['isDefault'] == 1) {
                $recipe['defaultRecipe'] = $local;
            }
        }

        // 获取系统内置模板
        $computer = $this->hotCardTemplate($hotCardValue);
        $recipe['computer'] = [
            'calorie' => $hotCardValue,
            'foodNum' => $computer['weightRatio']['total_num']['num'],
            'title' => '内置模板（系统默认）',
            'recipe' => $computer['recipe'],
            'distributionList' => $computer['distributionList'],
            'weightRatio' => $computer['weightRatio'],
            'isDefault' => 1,
            'radio' => $computer['radio'],
        ];

        $recipe['oldRecipe'] = $computer['oldRecipe'];

        return $recipe;
    }


    /**
     * 添加用户复诊记录
     */
    public function saveVisit(array $params, $birthId = '')
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户ID不能为空'];
            $visitTime = !empty($params['visitTime']) ? $params['visitTime'] : '';
            if (!$visitTime) return ['code' => 610001, 'msg' => '复诊时间不能为空'];
            $timePoint = !empty($params['timePoint']) ? $params['timePoint'] : 'am';        //am：上午； pm：下午
            if ($timePoint == 'pm') {
                $visitTime = date('Y-m-d H:i', strtotime($visitTime) + 12 * 3600);
            }
            if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);

            $visitWhere = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'appointment_date' => date('Y-m-d', strtotime($visitTime)),
                'is_delete' => 0,
                'op_status' => 0
            ];
            (new Weixin())->updateCommon('t_consumer_visit', $visitWhere, ['is_sign' => 1]);

            $visitModel = new VisitRecordModel();

            $visitData = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'visit_time' => $visitTime
            ];
            if (!$visitModel->where($visitData)->find()) {
                $visitData['rel_outpatient_id'] = $params['relOutpatientId'];
                if (!(new VisitRecordModel())->insertGetId($visitData)) {
                    return ['code' => 610002, 'msg' => '复诊记录添加失败'];
                }
            }
        } catch (\Exception $e) {
            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 复诊记录信息
     */
    public function getVisitRecords(array $params)
    {
        $result = [];

        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户ID不能为空'];

            $birthId = (isset($params['deliveryId']) && is_numeric($params['deliveryId']))
                ? $params['deliveryId'] : findConsumerLastDeliveryId($params['consumerId']);
            $visitModel = new VisitRecordModel();

            $visitWhere = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'is_delete' => 0
            ];
            $visitDateRes = $visitModel->where($visitWhere)->select()->toArray();

            $gdmList = $visitModel->getInterventionList($params, $birthId);       //GDM
            $riskList = $visitModel->getRiskList($params, $birthId);              //高危筛查
            $ffqList = $visitModel->getFfqList($params, $birthId);                //FFQ
            $foodList = $visitModel->getFoodList($params, $birthId);              //24小时膳食
            $weightList = $visitModel->getWeightList($params, $birthId);              //孕期体重
            $bloodList = $visitModel->getBloodList($params, $birthId);              //血糖预防报告

            $visitRes = [];

            foreach ($gdmList as $row) {
                $type = 'gdm';
                if ($row['extraType'] == 1) {
                    $type = 'dietaryGuidanceReport';
                    $row['groupLabel'] = '';
                }
                $row['type'] = $type;
                $visitRes[] = $row;
            }
            foreach ($riskList as $row) {
                $row['type'] = 'risk';
                $visitRes[] = $row;
            }
            foreach ($ffqList as $row) {
                $row['type'] = 'ffq';
                $visitRes[] = $row;
            }
            foreach ($foodList as $row) {
                $row['type'] = $row['channelType'] == 1 ? 'gdmFood' : 'food';
                $visitRes[] = $row;
            }
            foreach ($weightList as $row) {
                $row['type'] = 'weight';
                $visitRes[] = $row;
            }
            foreach ($bloodList as $row) {
                $row['type'] = 'blood';
                $visitRes[] = $row;
            }

            foreach ($visitDateRes as $row) {
                if (!empty($row['visit_time'])) {
                    $visitRes[] = [
                        'createTime' => $row['visit_time'],
                        'id' => $row['id'],
                        'type' => 'visitFinish',
                        'groupLabel' => ''
                    ];
                }
            }

            $sortCols = array_column($visitRes, 'createTime');
            array_multisort($sortCols, SORT_DESC, $visitRes);

            $toDay = '';
            $item = [];
            foreach ($visitRes as $row) {
                if ($row['type'] == 'weight' || $row['type'] == 'blood') {
                    $date = $row['recordDate'];
                    $row['time'] = date('H:i', strtotime($row['createTime']));
                    unset($row['recordDate']);
                } else {
                    $dateTime = strtotime($row['createTime']);
                    $date = date('Y-m-d', $dateTime);
                    $row['time'] = date('H:i', $dateTime);
                }
                unset($row['createTime']);

                if ($toDay && $toDay != $date) {
                    $result[] = [
                        'date' => $toDay,
                        'item' => $item
                    ];
                    $item = [];
                }
                $item[] = $row;
                $toDay = $date;
            }
            if ($item) $result[] = ['date' => $toDay, 'item' => $item];
        } catch (\Exception $e) {
            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => '', 'data' => ['data' => $result]];
    }


    /**
     * 撤销用户复诊记录
     */
    public function revocationVisit(array $params)
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户ID不能为空'];
            if (empty($params['id'])) return ['code' => 610001, 'msg' => '复诊ID不能为空'];

            $visitModel = new VisitRecordModel();

            $where = ['id' => $params['id']];
            $visit = $visitModel->where($where)->find();
            if (!$visit || $visit['consumer_id'] != $params['consumerId']) {
                return ['code' => 610002, 'msg' => '未找到对应的复诊记录'];
            }
            $set = [
                'is_delete' => 1,
                'update_time' => date('Y-m-d H:i:s')
            ];
            if (!$visitModel->update($set, $where)) return ['code' => 610002, 'msg' => '撤销复诊记录失败'];
        } catch (\Exception $e) {
            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 获取用户最近一次的随访信息
     */
    public function findConsumerNextVisit($consumerId)
    {
        if (!$consumerId) return [];

        $visitInfo = (new EvaluationModel())->getVisitList($consumerId, TRUE);
        if ($visitInfo && !$visitInfo['remark']) $visitInfo['remark'] = '随访';

        $visitInfo['defaultMessage'] = Constant::VISIT_CONSUMER_DEFAULT_MESSAGE;

        return $visitInfo;
    }


    /**
     * 获取用户指定日期数据记录
     */
    public function getConsumerRecordByDate(array $params, $birthId = '')
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户信息传入失败'];
            $date = !empty($params['data']) ? $params['date'] : date('Y-m-d', time());
            $userInfo = !empty($params['userInfo']) ? $params['userInfo'] : [];
            if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);

            //血压记录
            $bpWhere = ['consumer_id' => $params['consumerId'], 'date' => date('Y-m-d')];
            $bloodPressureResult = (new BloodPressureService())->getLastItem($bpWhere);
            $bloodPressureData = !empty($bloodPressureResult['data']) ? $bloodPressureResult['data'] : [];

            $result = [
                'bloodResult' => $this->getConsumerBloodRecordByDate($params['consumerId'], $date, $birthId),
                'weightResult' => $this->getConsumerWeightRecordByDate($params['consumerId'], $date, $birthId),
                'sportsResult' => $this->getConsumerSportsRecordByDate($params['consumerId'], $date, $birthId),
                'kcalResult' => $this->getKcalRecordByDate($params['consumerId'], $date, $userInfo, $birthId),
                'bloodPressureResult' => $bloodPressureData
            ];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取用户记录工具列表
     */
    public function getConsumerToolList($consumerInfo)
    {
        try {
            if (!$consumerInfo) return ['code' => 610001, 'msg' => '用户信息获取失败'];

            $consumerId = $consumerInfo['id'];
            $pregnancyState = !empty($consumerInfo['pregnancy_state']) ? $consumerInfo['pregnancy_state'] : Constant::PREGNANCY_STATE[1];

            $hospitalModel = new HospitalModel();
            $hospital = $hospitalModel->findConsumerHospitalIfo($consumerId, ['hospital.id, outpatient.id outpatientId']);
            if (!$hospital) return ['code' => 610002, 'msg' => '用户所属医院信息获取失败'];

            $toolType = !empty(Constant::CONSUMER_TOOLS[$pregnancyState])
                ? Constant::CONSUMER_TOOLS[$pregnancyState] : Constant::CONSUMER_TOOLS[Constant::PREGNANCY_STATE[1]];

            //孕育阶段所有工具
            $field = 'di.item_key itemKey,di.item_value itemValue,di.item_icon itemIcon';
            $dictList = $hospitalModel->queryDataDict($toolType, [], 'asc', $field);

            //医院控制工具（关闭）
            $hospitalDictList = (new HospitalControlDictItemModel())->fetchRowsByHospitalId($hospital['id'], 'item_key');
            $hospitalItemKey = array_column($hospitalDictList, 'item_key');

            $remind = [];              //医院门诊提醒文案
            $consumerItemKey = [];              //用户控制工具（打开）
            if ($hospitalItemKey) {
                $rWhere = [
                    ['hospital_id', '=', $hospital['id']],
                    ['outpatient_id', 'in', [0, $hospital['outpatientId']]]
                ];
                $remind = (new HospitalControlDictItemRemindModel())->fetchRow($rWhere, 'text');

                $cWhere = ['hospital_id' => $hospital['id'], 'consumer_id' => $consumerId];
                $consumerDictList = (new ConsumerControlDictModel())->fetchRows($cWhere, 'item_key');
                $consumerItemKey = array_column($consumerDictList, 'item_key');
            }

            foreach ($dictList as &$row) {
                $isClose = 0;
                if (in_array($row['itemValue'], $hospitalItemKey) && !in_array($row['itemValue'], $consumerItemKey)) {
                    $isClose = 1;
                }
                $row['isClose'] = $isClose;
                $row['record'] = $this->getConsumerToolData($row['itemValue'], $consumerInfo);
            }

            $result = ['result' => $dictList, 'remindText' => $remind ? $remind['text'] : ''];

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    private function getConsumerToolData($toolType = '', $consumerInfo, $date = '')
    {
        if (!$toolType || !$consumerInfo) return [];
        if (!$date) $date = date('Y-m-d', time());
        $birthId = $consumerInfo['birthId'];

        $result = NULL;

        switch ($toolType) {
            case 'weight_tool':         //体重
                $result = $this->getConsumerWeightRecordByDate($consumerInfo['id'], $date, $birthId);
                break;
            case 'dietary_tool':         //膳食
                $result = $this->getKcalRecordByDate($consumerInfo['id'], $date, $consumerInfo, $birthId);
                break;
            case 'blood_sugar_tool':         //血糖
                $result = $this->getConsumerBloodRecordByDate($consumerInfo['id'], $date, $birthId);
                break;
            case 'sports_tool':         //运动
                $result = $this->getConsumerSportsRecordByDate($consumerInfo['id'], $date, $birthId);
                break;
            case 'blood_pressure_tool':         //血压
                $bpWhere = ['consumer_id' => $consumerInfo['id'], 'date' => $date, 'delivery_id' => $birthId];
                $bloodPressureResult = (new BloodPressureService())->getLastItem($bpWhere);
                $result = !empty($bloodPressureResult['data']) ? $bloodPressureResult['data'] : NULL;
                break;
            case 'urine_ketone_body':         //尿酮体记录 楚雄要求
                $result = $this->getLastBiochemicalWithType($consumerInfo['id'], $birthId, $toolType);
                break;
        }

        return $result ? $result : NULL;
    }


    /**
     * 获取用户记录列表数据（我的记录）
     */
    public function getRecordsByConsumer($consumerInfo, $birthId = '')
    {
        try {
            if (!$consumerInfo) return [];

            if (!is_numeric($birthId)) $birthId = $consumerInfo['birthId'];

            $hospitalModel = new HospitalModel();
            $hospital = $hospitalModel->findConsumerHospitalIfo($consumerInfo['id'], ['hospital.id, outpatient.id outpatientId']);
            if (!$hospital) return [];

            //孕育阶段所有工具
            $field = 'di.item_key itemKey,di.item_value itemValue,di.item_icon itemIcon';
            $dictList = $hospitalModel->queryDataDict(Constant::CONSUMER_TOOLS[Constant::PREGNANCY_STATE[1]], [], 'asc', $field);

            //医院控制工具（关闭）
            $hospitalDictList = (new HospitalControlDictItemModel())->fetchRowsByHospitalId($hospital['id'], 'item_key');
            $hospitalItemKey = array_column($hospitalDictList, 'item_key');

            $remind = [];              //医院门诊提醒文案
            $consumerItemKey = [];              //用户控制工具（打开）
            if ($hospitalItemKey) {
                $rWhere = [
                    ['hospital_id', '=', $hospital['id']],
                    ['outpatient_id', 'in', [0, $hospital['outpatientId']]]
                ];
                $remind = (new HospitalControlDictItemRemindModel())->fetchRow($rWhere, 'text');

                $cWhere = ['hospital_id' => $hospital['id'], 'consumer_id' => $consumerInfo['id']];
                $consumerDictList = (new ConsumerControlDictModel())->fetchRows($cWhere, 'item_key');
                $consumerItemKey = array_column($consumerDictList, 'item_key');
            }

            foreach ($dictList as &$row) {
                $isClose = 0;
                if (in_array($row['itemValue'], $hospitalItemKey) && !in_array($row['itemValue'], $consumerItemKey)) {
                    $isClose = 1;
                }
                $row['isClose'] = $isClose;
                $row['record'] = $this->getConsumerRecord($row['itemValue'], $consumerInfo, $birthId);
            }

            //追加用药记录
            $dictList[] = [
                'itemKey' => '用药记录',
                'itemValue' => 'medicine',
                'isClose' => 0,
                'itemIcon' => Constant::CONSUMER_MEDICINE_RECORD_ICON,
                'record' => $this->getLastMedicineByConsumer($consumerInfo['id'], $birthId)
            ];

            //追加生化记录
            $dictList[] = [
                'itemKey' => '生化指标',
                'itemValue' => 'biochemical',
                'isClose' => 0,
                'itemIcon' => Constant::CONSUMER_MEDICINE_RECORD_ICON,
                'record' => $this->getLastBiochemical($consumerInfo['id'], $birthId)
            ];

            return [
                'result' => $dictList,
                'remindText' => $remind ? $remind['text'] : '',
                'pregnancyState' => $consumerInfo['pregnancy_state']
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    private function getConsumerRecord($toolType, $userInfo, $birthId = '')
    {
        if (!$toolType || !$userInfo) return [];

        $result = NULL;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($userInfo['id']);

        switch ($toolType) {
            case 'weight_tool':         //体重
                $weightArray = ConsumerWeightRepo::get7DayWeight($userInfo['id'], $birthId);
                $weights = array_column($weightArray, 'weight');

                $weight = isset($weights[0]) ? $weights[0] : '';
                $pregnancyWeight = $userInfo['pregnancy_weight'] ? $userInfo['pregnancy_weight'] : $userInfo['now_weight'];
                $weightStatus = (new ConsumerWeightRepo())->checkConsumerWeightStatus($userInfo['pregnancy_state'], $weight, $userInfo['last_menstrual'], $userInfo['height'], $pregnancyWeight);

                $result = [
                    'weight' => $weight,
                    'list' => array_column($weightArray, 'weight'),
                    'recordDate' => isset($weightArray[0]['record_date']) ? $weightArray[0]['record_date'] : '',
                    'weightStatus' => $weightStatus == '增重合理' ? sprintf(Constant::GREEN_TEXT, $weightStatus) : sprintf(Constant::RED_TEXT, $weightStatus),
                ];
                break;
            case 'dietary_tool':         //膳食
                $sql = "select result.record_date recordDate, food.food_name foodName, result.record_value recordValue, 
                        indicator.indicator_name indicatorName, dict.item_value2 valueUtil 
                        from t_user_record_result result 
                        inner join t_user_indicator indicator on result.record_type = indicator.indicator_code 
                        inner join t_standard_food food on food.id = result.record_key 
                        inner join t_sys_dict_item dict on dict.id = result.value_unit 
                        where indicator.report_code in ('meals_record', 'meals_record_plus')  
                        and result.is_delete = 0 and result.op_status = 0 and indicator.is_delete = 0 
                        and indicator.op_status = 0 and result.consumer_id = " . $userInfo['id'] . "
                        and result.delivery_id = " . $birthId . "
                        order by result.record_date desc, indicator.sort desc LIMIT 1";
                $res = (new Weixin())->queryBySql($sql);
                if ($res) $result = $res[0];
                break;
            case 'blood_sugar_tool':         //血糖
                $sql = "select result.record_date recordDate, indicator.indicator_name indicatorName, 
                        result.record_value recordValue, result.value_unit valueUnit, '毫摩尔/升' zhValueUnit
                        from t_user_record_result result 
                        inner join t_user_indicator indicator on result.record_type = indicator.indicator_code  
                        where indicator.report_code = 'blood_sugar_record' 
                        and result.is_delete = 0 and result.op_status = 0 and indicator.is_delete = 0 
                        and indicator.op_status = 0 and result.consumer_id = " . $userInfo['id'] . " 
                        and result.delivery_id = {$birthId} and result.record_value != '' and result.record_date = (
                            select max(result.record_date) from t_user_record_result result  
                            inner join t_user_indicator indicator on result.record_type = indicator.indicator_code  
                            where indicator.report_code = 'blood_sugar_record' 
                            and result.is_delete = 0 and result.op_status = 0 and indicator.is_delete = 0 
                            and indicator.op_status = 0 and result.consumer_id = " . $userInfo['id'] . " 
                            and result.delivery_id = {$birthId} and result.record_value != ''
                        )
                        order by result.record_date desc";
                $result = (new Weixin())->queryBySql($sql);
                break;
            case 'sports_tool':         //运动
                $sql = "select result.record_date recordDate, result.record_key recordKey, 
                            result.record_value recordValue, result.value_unit valueUnit
                            from t_user_record_result result 
                            inner join t_user_indicator indicator on result.record_type = indicator.indicator_code  
                            where indicator.report_code = 'motion_record' 
                            and result.is_delete = 0 and result.op_status = 0 and indicator.is_delete = 0 
                            and indicator.op_status = 0 and result.consumer_id = " . $userInfo['id'] . " 
                            and result.delivery_id = " . $birthId . " order by result.record_date desc limit 1";
                $res = (new Weixin())->queryBySql($sql);
                if ($res) $result = $res[0];
                break;
            case 'blood_pressure_tool':         //血压
                $field = 'record_date recordDate, high_pressure highVal, low_pressure lowVal';
                $where = ['consumer_id' => $userInfo['id'], 'delivery_id' => $birthId, 'is_delete' => 0];
                $order = 'record_time desc';
                $result = (new Weixin())->queryCommonOrder('t_consumer_blood_pressure_record', $where, $field, $order);
                break;
        }

        return $result;
    }

    /**
     * 获取最近的用药记录
     */
    public function getLastMedicineByConsumer($consumerId, $birthId = '')
    {
        if (!$consumerId) return [];

        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $sql = "select result.record_date recordDate, medicine.medicine_name indicatorName, 
                        result.record_value recordValue, result.value_unit valueUnit, result.extra_type extraType
                        from t_user_record_result result 
                        inner join t_user_indicator indicator on result.record_type = indicator.indicator_code  
												inner join t_medicine_list medicine on medicine.id = result.record_key 
                        where indicator.report_code = 'use_medicine_record' 
                        and result.is_delete = 0 and result.op_status = 0 and indicator.is_delete = 0 
                        and indicator.op_status = 0 and result.consumer_id = {$consumerId} 
                        and result.delivery_id = {$birthId} and result.record_value != '' and result.record_date = (
                            select max(result.record_date) from t_user_record_result result  
                            inner join t_user_indicator indicator on result.record_type = indicator.indicator_code  
                            where indicator.report_code = 'use_medicine_record' 
                            and result.is_delete = 0 and result.op_status = 0 and indicator.is_delete = 0 
                            and indicator.op_status = 0 and result.consumer_id = {$consumerId} 
                            and result.delivery_id = {$birthId} and result.record_value != ''
                        )
                        order by result.create_time desc";

        return (new Weixin())->queryBySql($sql);
    }


    /**
     * 获取最近的生化记录
     */
    public function getLastBiochemical($consumerId = 0, $deliveryId = 0)
    {
        if (!$consumerId) return [];

        $result = (new BiochemicalModel())->selectLastBiochemical($consumerId, $deliveryId);
        $res = [];
        foreach ($result as $r) {
            if (empty($res[$r['reportCode']])) {
                $res[$r['reportCode']] = [
                    'reportName' => $r['reportName'],
                    'reportCode' => $r['reportCode'],
                    'reportDate' => $r['reportDate'],
                ];
            }

            $res[$r['reportCode']]['item'][] = [
                'indicatorCode' => $r['indicatorCode'],
                'userResultValue' => $r['userResultValue'],
                'valueUnit' => $r['valueUnit'],
                'indicatorName' => $r['indicatorName'],
            ];
        }

        return array_values($res);
    }

    /*
     * 查询最后一次生化指标
     */
    public function getLastBiochemicalWithType($consumerId = 0, $deliveryId = 0, $type)
    {
        if (!$consumerId || !$type) return [];
        return (new BiochemicalModel())->selectLastBiochemicalWithType($consumerId, $deliveryId, $type);
    }


    /**
     * 指定日期血糖记录
     * @param $consumerId       用户ID
     * @param $date             日期
     *
     * @return array
     */
    private function getConsumerBloodRecordByDate($consumerId, $date, $birthId = '')
    {
        if (!$consumerId) return [];
        if (!$date) $date = date('Y-m-d', time());
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        // 是否有cgm
        $cgm = (new CgmService())->getLastRecord($consumerId, $date);
        if (empty($cgm)) {
            $bloodSql = "select r.record_value, r.value_unit, i.indicator_name 
                            from t_user_record_result r 
                            inner join t_user_indicator i on i.indicator_code = r.record_type 
                            where i.report_code = 'blood_sugar_record' 
                            and r.record_date = '" . $date . "' and r.record_value is not null 
                            and consumer_id = " . $consumerId . " and delivery_id = " . $birthId . " and r.is_delete = 0 
                            order by i.sort desc limit 1";
            $bloodRes = (new Weixin())->queryBySql($bloodSql);
            if ($bloodRes) {
                return [
                    'value' => $bloodRes[0]['record_value'],
                    'unit' => '毫摩尔/升',//$bloodRes[0]['value_unit'],
                    'typeName' => $bloodRes[0]['indicator_name']
                ];
            }
        } else {
            return [
                'value' => floatval($cgm[0]['value']),
                'unit' => '毫摩尔/升',//$bloodRes[0]['value_unit'],
                'typeName' => date('H:i', strtotime($cgm[0]['time']))
            ];
        }

        return [];
    }

    /**
     * 指定日期体重记录
     * @param $consumerId       用户ID
     * @param $date             日期
     *
     * @return array
     */
    private function getConsumerWeightRecordByDate($consumerId, $date, $birthId = '')
    {
        if (!$consumerId) return [];
        if (!$date) $date = date('Y-m-d', time());
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $sql = "SELECT weight, record_date from t_consumer_weight where consumer_id = {$consumerId}  
                   and delivery_id = {$birthId} and is_delete = 0 order by record_date desc limit 2";
        $res = (new Weixin())->queryBySql($sql);
        if ($res) {
            if ($res[0]['record_date'] != $date) return [];

            $diffVal = '';              //体重变化值
            $diffType = 0;              //体重变化类型 - 0：增长；1：下降
            $result = [
                'value' => $res[0]['weight'],
                'unit' => '公斤',
            ];
            if (count($res) > 1) {
                $diffVal = round(($res[0]['weight'] - $res[1]['weight']), 2);
                if ($diffVal < 0) $diffType = 1;
            }
            $result['diffType'] = $diffType;
            $result['diffValue'] = abs($diffVal);

            return $result;
        }

        return [];
    }

    /**
     * 指定日期运动数据
     * @param $consumerId       用户ID
     * @param $date             日期
     *
     * @return array
     */
    private function getConsumerSportsRecordByDate($consumerId, $date, $birthId = '')
    {
        if (!$consumerId) return [];
        if (!$date) $date = date('Y-m-d', time());
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $sql = "select sum(r.record_value) recordValue from t_user_record_result r 
                inner join t_user_indicator i on i.indicator_code = r.record_type 
            where i.report_code = 'motion_record' and r.record_date = '" . $date . "'
            and consumer_id = " . $consumerId . " and delivery_id = " . $birthId . " 
            and r.is_delete = 0 and r.op_status = 0";
        $res = (new Weixin())->queryBySql($sql);
        if ($res && !empty($res[0]['recordValue'])) {
            return [
                'value' => $res[0]['recordValue'],
                'unit' => '分钟'
            ];
        }

        return [];
    }

    /**
     * 指定日期膳食摄入情况
     */
    private function getKcalRecordByDate($consumerId, $date, $userInfo, $birthId = '')
    {
        if (!$consumerId || !$userInfo) return [];
        if (!$date) $date = date('Y-m-d', time());
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $model = new Weixin();
        $group = $userInfo['group_label'];
        // 查询用户热卡记录表
        $userKcalSummary = $model->queryCommon('t_user_kcal_summary',
            [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'record_date' => $date,
                'is_delete' => 0,
            ],
            '*'
        );
        $totalKcal = 0;
        if (!empty($userKcalSummary) && floatval($userKcalSummary['total_kcal']) > 0) {
            $totalKcal = round((float)$userKcalSummary['total_kcal']);
        }

        // 目前date都是空 是今天 所以下面的孕育状态直接取当前的
        // 孕期和非孕期进行区分 非孕期依据医生开具 并发送 的医学减重食谱
        if ($birthId === 0) {
            // 非孕期
            $res = $model->queryCommonOrder('t_lose_weight_report', ['consumer_id' => $consumerId, 'delivery_id' => 0, 'is_delete' => 0, 'is_send' => 1], 'id, total_heat totalHeat, activity_level activityLevel', 'id desc');
            $activityLevel = !empty($res['activityLevel']) ? $res['activityLevel'] : 'lose_weight_physical_activity_1';
            $totalHeat = !empty($res['totalHeat']) ? $res['totalHeat'] : 0;
            if (date('Y-m-d', time()) == $date) {
                $target = $totalHeat ? $totalHeat : $this->calculateLoseWeightKcal($userInfo, $activityLevel);
            } else {
                if (empty($userKcalSummary)) {
                    $target = $this->calculateLoseWeightKcal($userInfo, $activityLevel);
                } else {
                    $target = floatval($userKcalSummary['target_kcal']) > 0 ? $userKcalSummary['target_kcal']
                        : $this->calculateLoseWeightKcal($userInfo, $activityLevel);
                }
            }
        } else {
            $res = $model->queryCommonOrder('t_log_intervention',
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'is_delete' => 0, 'op_status' => 0,
                    'pregnancy_state' => Constant::PREGNANCY_STATE[1]
                ],
                'id, total_heat totalHeat, physical_activity_level physicalActivityLevel',
                'id desc'
            );
            $physicalActivityLevel = !empty($res['physicalActivityLevel']) ? $res['physicalActivityLevel'] : 'light_physical_activity';
            $totalHeat = !empty($res['totalHeat']) ? $res['totalHeat'] : 0;

            // 低危组处理
            if ($group == Constant::LOW_RISK_GROUP || $group == Constant::OTHER_DISEASE_GROUP) {
                // 如果目标日期是今天 则计算推荐热卡
                if (date('Y-m-d', time()) == $date) {
                    $target = $this->calculateKcal($userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $physicalActivityLevel, $date);
                } else {
                    if (empty($userKcalSummary) || $userKcalSummary['target_kcal'] === 0.0) {
                        $target = $this->calculateKcal($userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $physicalActivityLevel, $date);
                    } else {
                        $target = $userKcalSummary['target_kcal'];
                    }
                }

            } else {
                // 如果目标日期是今天 则计算推荐热卡
                if (date('Y-m-d', time()) == $date) {
                    $target = $totalHeat ? $totalHeat : $this->calculateKcal($userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $physicalActivityLevel, $date);
                } else {
                    if (empty($userKcalSummary)) {
                        $target = (new BloodSugarService())->getKcalByDate($consumerId, $userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $date);
                        if ($target == NULL) $target = $this->calculateKcal($userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $physicalActivityLevel, $date);
                    } else {
                        $target = floatval($userKcalSummary['target_kcal']) > 0 ? $userKcalSummary['target_kcal']
                            : $this->calculateKcal($userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $physicalActivityLevel, $date);
                    }
                }
            }
        }

        $lackKcal = round($target) - $totalKcal;

        return [
            'totalKcal' => $totalKcal,                  //当日总摄入量
            'targetKcal' => round($target),              //推荐摄入量
            'lackKcal' => $lackKcal > 0 ? $lackKcal : 0,  //剩余摄入量
            'unit' => '千卡'
        ];
    }


    /**
     * 孕期的热卡计算
     * @param $height 身高
     * @param $pregnancyWeight 孕前体重
     * @param $pregnancyDate  怀孕时间
     * @param $physicalActivityLevel 体力活动
     * @param $date 热卡时间
     */
    public function calculateKcal($height, $pregnancyWeight, $pregnancyDate, $physicalActivityLevel, $date)
    {
        $weiXin = new Weixin();
        $target = 0;

        $itemValue = $weiXin->queryCommon(
            't_sys_dict_item',
            ['item_key' => $physicalActivityLevel, 'is_delete' => 0],
            'item_value'
        );
        // 计算热卡值
        $bmi = round(CalculatUtil::bmi($height / 100, $pregnancyWeight), 2);
        $kcal = CalculatUtil::dailylcal($height, $bmi, $pregnancyDate, $itemValue['item_value'], $date);
        // 获取当前孕周
        /** 计算相应的干预指导模板值 */
        $value = InterventionTemplateUtil::calculateTempValue($kcal, 'intervention_template');
        if ($value != NULL && !empty($value)) {
            if (is_array($value) && count($value) == 2) {
                $value1 = $kcal - $value[0]['item_value'];
                $value2 = $value[1]['item_value'] - $kcal;
                if ($value1 > $value2) {
                    $target = $value[1]['item_value'];
                } else {
                    $target = $value[0]['item_value'];
                }
            } else {
                $target = $value['item_value'];
            }
        }

        return $target;
    }

    public function calculateLoseWeightKcal($userInfo, $activityLevel)
    {
        /** 查询相应体力活动水平的值 */
        $itemValue = (new Weixin())->queryCommon('t_sys_dict_item', ['item_key' => $activityLevel, 'is_delete' => 0], 'item_value');
        // 目前性别固定为女性
        $userInfo['sex'] = 2;
        $age = birthdayAccurate($userInfo['birth_date'], date('Y-m-d', time()));
        return CalculatUtil::dailyLcalorLoseWeight($userInfo['sex'], $userInfo['now_weight'], $userInfo['height'], $age, $itemValue['item_value']);
    }
}
