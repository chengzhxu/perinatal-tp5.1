<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerWeightRepo.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-12 20:29
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\repo;

use app\admin\model\HospitalModel;
use app\common\model\ConsumerWeightModel;
use app\common\model\DoctorOperateWeightLogModel;
use app\common\model\LogHandleModel;
use app\common\model\PregnantWeightAdviceModel;
use app\common\model\PregnantWeightReferenceModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo;
use app\common\repo\ConsumerWeightRepo as base;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\HospitalStoreService;
use app\common\service\WeightService;
use app\doctor\model\ConsumerPregnancyWeightModel;
use app\utils\CalculatUtil;
use app\utils\Constant;
use think\Db;
use think\facade\Log;

class ConsumerWeightRepo extends base
{

    /**
     * 方法描述
     *
     * @param $consumerId
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-12 20:31
     *
     */
    public static function get7DayWeight($consumerId, $birthId = '')
    {
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete', '=', 0)
            ->where('delivery_id', '=', $birthId)
            ->order('record_date', 'DESC')
            ->limit(7)
            ->select()
            ->toArray();

        //return array_column($weights, 'weight');
        return $weights;
    }

    /**
     *  获得月份的体重
     *
     * @param $consumerId
     * @param null $yearMonth
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-13 14:34
     *
     */
    public static function getMonthWeight($consumerId, $yearMonth = NULL, $birthId = '')
    {
        if (empty($yearMonth)) { // 默认当月
            $startDate = date('Y-m-01');
        } else {
            $startDate = date('Y-m-01', strtotime($yearMonth));
        }

        $endDate = date('Y-m-01', strtotime($startDate . ' +1 month'));
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->field(['record_date' => 'date', 'weight'])
            ->where('is_delete', '=', 0)
            ->where('record_date', '>=', $startDate)
            ->where('record_date', '<', $endDate)
            ->where('delivery_id', '=', $birthId)
            ->whereNotNull('weight')
            ->order('record_date', 'ASC')
            ->select()
            ->toArray();

        return $weights;

    }

    public static function selectConsumerPregnancyWeight($consumerId)
    {
        $birthId = findConsumerLastDeliveryId($consumerId);

        return ConsumerPregnancyWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete = 0')
            ->where('delivery_id', '=', $birthId)
            ->where('weight_change IS NOT NULL')
            ->where('gestation_age >= 13')
            ->order('gestation_age DESC')
            ->field(['gestation_age' => 'gestationAge', 'weight_change' => 'weightChange'])
            ->select()
            ->toArray();
    }


    /**
     * 更新孕妈指定体重记录
     * @param array $params
     *
     * @return array
     * @author kevin
     * @date 2022-03-24
     *
     */
    public function updateWeightByDate(array $params, $birthId = '')
    {
        try {
            if (empty($params['date'])) return ['code' => 5100, 'msg' => '记录日期不能为空'];
            if (empty($params['consumerId'])) return ['code' => 5101, 'msg' => '用户ID不能为空'];
            if (empty($params['doctorId'])) return ['code' => 5102, 'msg' => '医生ID不能为空'];
            if (empty($params['weight'])) return ['code' => 5102, 'msg' => '体重不能为空'];

            $consumer = WxConsumerInfoRepo::getConsumerBy($params['consumerId']);
            if ( !$consumer) return ['code' => 5103, 'msg' => '用户获取失败'];

            if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($params['consumerId']);
            $consumerWeight = ConsumerWeightModel::where('record_date', $params['date'])
                ->where('consumer_id', $params['consumerId'])
                ->where('delivery_id', $birthId)
                ->where('is_delete', 0)
                ->find();

            if ( !$consumerWeight) return ['code' => 5103, 'msg' => '记录获取失败'];

            // 更新体重
            $oldWeight              = $consumerWeight->weight;
            $consumerWeight->weight = $params['weight'];
            $consumerWeight->save();

            (new WeightService)->day($consumer, $consumerWeight->record_date, $params['weight'], '', $birthId);

            //记录log
            $log = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'doctor_id'   => $params['doctorId'],
                'record_id'   => $consumerWeight->id,
                'weight'      => $params['weight'],
                'old_weight'  => $oldWeight,
                'create_time' => date('Y-m-d H:i:s')
            ];
            (new DoctorOperateWeightLogModel())->save($log);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 检查用户当前孕育阶段是否有记录数据
     */
    public function checkGestateRecord(array $consumer)
    {
        try {
            if (empty($consumer)) return [];

            $birthId        = !empty($consumer['birthId']) ? $consumer['birthId'] : findConsumerLastDeliveryId($consumer['id']);
            $model          = new Weixin();
            $isRecord       = 0;                                            //是否有记录
            $pregnancyState = $consumer['pregnancy_state'];                 //孕育阶段
            $lastMenstrual  = $consumer['last_menstrual'];                  //末次月经时间

            $where = [];
            if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {            //孕前
                if ( !empty($consumer['height']) && !empty('now_weight')) {
                    $where = [
                        ['consumer_id', '=', $consumer['id']],
                        ['delivery_id', '=', $birthId],
                        ['is_delete', '=', 0]
                    ];
                }
                $age = !empty($consumer['birth_date']) ? birthday($consumer['birth_date'], '-') . '岁' : '';   //年龄
            } else {                                                            //孕期
                if ( !empty($consumer['height']) && !empty('now_weight') && !empty($consumer['pregnancy_weight'])) {
                    $where = [
                        ['consumer_id', '=', $consumer['id']],
                        ['delivery_id', '=', $birthId],
                        ['record_date', '>=', $lastMenstrual],
                        ['is_delete', '=', 0]
                    ];
                }
                $age = !empty($consumer['last_menstrual']) ? gestationalWeek($consumer['last_menstrual']) : '';
            }

            if ($where && $model->queryCommon('t_consumer_weight', $where, 'id')) $isRecord = 1;

            return [
                'id'              => $consumer['id'],
                'realName'        => $consumer['real_name'],
                'headImg'         => ($consumer['head_img_url'] && $consumer['head_img_url'] != Constant::DOCTOR_CHAT_HEAD_IMAGE) ? $consumer['head_img_url'] : Constant::CONSUMER_DEFAULT_AVATAR,
                'pregnancyState'  => $pregnancyState,
                'bmi'             => round(CalculatUtil::bmi($consumer['height'] / 100, $consumer['pregnancy_weight']), 2),
                'age'             => $age,
                'height'          => $consumer['height'],
                'pregnancyWeight' => $consumer['pregnancy_weight'],
                'nowWeight'       => $consumer['now_weight'],
                'isRecord'        => $isRecord
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 更新用户身高体重信息
     */
    public function updateWeight(array $params)
    {
        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户信息获取失败'];
            $birthId = ( !empty($params['birthId']) && is_numeric($params['birthId']))
                ? $params['birthId'] : findConsumerLastDeliveryId($params['consumerId']);

            $set      = [];
            $consumer = [];
            !empty($params['height']) && $set['height'] = $params['height'];
            !empty($params['pregnancyWeight']) && $set['pregnancy_weight'] = $params['pregnancyWeight'];

            if ( !empty($params['nowWeight'])) {
                $set['now_weight'] = $params['nowWeight'];

                $consumer = WxConsumerInfoRepo::getConsumerBy($params['consumerId']);
                (new WeightService())->day($consumer, date('Y-m-d'), $params['nowWeight'], '', $birthId);
            }

            if ($set) {
                $model = new Weixin();
                $model->updateCommon('t_wx_consumer_info', ['id' => $params['consumerId']], $set);
                LogHandleModel::consumerUpdate($params['consumerId'], __METHOD__, $birthId, $consumer, $set);
                if ( !empty($set['now_weight']) && $birthId) {
                    $model->updateCommon('t_delivery_result', ['id' => $birthId], ['now_weight' => $set['now_weight']]);
                }
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 获取指定日期增重情况
     */
    public function getRecordByDate(array $consumer, $date = '')
    {
        try {
            if ( !$consumer) return [];

            if ( !$date) {
                $date = date('Y-m-d');
            } else if (strpos($date, '.')) {
                $date = str_replace('.', '-', $date);
            }

            $model           = new Weixin();
            $pregnancyState  = $consumer['pregnancy_state'];
            $pregnancyWeight = $pregnancyState == Constant::PREGNANCY_STATE[0] ? $consumer['now_weight'] : $consumer['pregnancy_weight'];
            $birthId         = !empty($consumer['birthId']) ? $consumer['birthId'] : findConsumerLastDeliveryId($consumer['id']);

            $addWeight       = '';                 //增重值
            $addStatus       = 0;                  //增重状态 - 1: 正常; 2: 偏重;3:偏瘦
            $referenceMinVal = '';                 //正常范围最小增重值
            $referenceMaxVal = '';                 //正常范围最大增重值
            $weightMaxVal    = '';                  //正常体重范围最小值
            $weightMinVal    = '';                  //正常体重范围最大值
            $advice          = NULL;                //增重建议
            $recordAge       = NULL;                //当前日期用户孕周/年龄

            $bmi = $cBmi = round(CalculatUtil::bmi($consumer['height'] / 100, $pregnancyWeight), 2);

            $where      = [
                'consumer_id' => $consumer['id'],
                'delivery_id' => $birthId,
                'record_date' => $date,
                'is_delete'   => 0
            ];
            $weightInfo = $model->queryCommon('t_consumer_weight', $where, 'weight');
            if ($weightInfo) {
                $addWeight = $weightInfo['weight'] - $pregnancyWeight;
                $cBmi      = round(CalculatUtil::bmi($consumer['height'] / 100, $weightInfo['weight']), 2);
            }

            $adviceField = 'diet_advice dietAdvice, sport_advice sportAdvice, summary_advice summaryAdvice';
            if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {             //孕前
                $age       = !empty($consumer['birth_date']) ? birthday($consumer['birth_date'], '-') . '岁' : '';   //年龄
                $addStatus = $cBmi < 18.5 ? 3 : ($cBmi >= 24 ? 2 : 1);
                list($weightMinVal, $weightMaxVal) = $this->getWeightByHeight($consumer['height']);
                $advice = (new PregnantWeightAdviceModel())->fetchBeforeRow($cBmi, $adviceField);  //体重建议
            } else {                                                                        //孕期
                list($weeks, $days) = !empty($consumer['last_menstrual']) ? gestationalWeek($consumer['last_menstrual'], '', FALSE) : ''; //孕周
                $age       = $weeks . Constant::WEEK_DAY . $days . Constant::DAY;
                $reference = (new PregnantWeightReferenceModel())->fetchRowByWeeksBMI($weeks + 1, $bmi);          //增重范围
                if ($reference) {
                    $referenceMinVal = $reference['min_val'];
                    $referenceMaxVal = $reference['max_val'];
                    $weightMaxVal    = $referenceMaxVal + $consumer['pregnancy_weight'];
                    $weightMinVal    = $referenceMinVal + $consumer['pregnancy_weight'];
                    if ($addWeight !== '') {
                        $addStatus = 1;
                        if ($addWeight < $referenceMinVal) $addStatus = 3;
                        if ($addWeight > $referenceMaxVal) $addStatus = 2;

                        $advice = (new PregnantWeightAdviceModel())->fetchRow($weeks, $addStatus, $adviceField);  //增重建议
                    }
                }
            }

            //最早记录日期
            $firstRecord = $model->queryCommonOrder('t_consumer_weight',
                ['consumer_id' => $consumer['id'], 'delivery_id' => $birthId, 'is_delete' => 0],
                'record_date', 'record_date');

            if ($consumer['last_menstrual'] && strtotime($date) >= strtotime($consumer['last_menstrual'])) {
                $recordAge = gestationalWeek($consumer['last_menstrual'], strtotime($date));        //孕期
            }

            //获取医院商城
            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumer['id'], ['hospital.id']);
            $store    = [];
            if ($hospital) {
                $itemVal = '';
                switch ($addStatus) {
                    case 1:
                        $itemVal = 'normal';
                        break;
                    case 2:
                        $itemVal = 'fat';
                        break;
                    case 3:
                        $itemVal = 'thin';
                        break;
                }
                $store = (new HospitalStoreService())->findStoreByHospital($hospital['id'], 'weight', $itemVal, Constant::PREGNANCY_STATE[1]);
            }

            return [
                'realName'        => $consumer['real_name'],
                'headImg'         => ($consumer['head_img_url'] && $consumer['head_img_url'] != Constant::DOCTOR_CHAT_HEAD_IMAGE) ? $consumer['head_img_url'] : Constant::CONSUMER_DEFAULT_AVATAR,
                'age'             => $age,
                'bmi'             => $bmi,
                'firstRecordDate' => $firstRecord ? $firstRecord['record_date'] : '',
                'addWeight'       => is_numeric($addWeight) ? round($addWeight, 2) : $addWeight,
                'addStatus'       => $addStatus,
                'referenceMinVal' => $referenceMinVal,
                'referenceMaxVal' => $referenceMaxVal,
                'advice'          => $advice ?? NULL,
                'currentWeight'   => $weightInfo ? $weightInfo['weight'] : NULL,
                'weightMaxVal'    => round($weightMaxVal, 2),
                'weightMinVal'    => round($weightMinVal, 2),
                'recordAge'       => $recordAge,
                'store'           => $store
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }


    public function checkConsumerWeightStatus($pregnancyState, $nowWeight = '', $lastMenstrual = '', $height = '', $pregnancyWeight = '')
    {
        if ( !$height || !$nowWeight) return '';

        $addStatus = '';
        if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {             //孕前
            $bmi       = round(CalculatUtil::bmi($height, $nowWeight), 2);
            $addStatus = $bmi < 18.5 ? 3 : ($bmi >= 24 ? 2 : 1);
        } else {                                                                        //孕期
            if ( !$lastMenstrual || !$pregnancyWeight) return '';
            $bmi = round(CalculatUtil::bmi($height, $pregnancyWeight), 2);
            list($weeks, $days) = gestationalWeek($lastMenstrual, '', FALSE); //孕周
            $reference = (new PregnantWeightReferenceModel())->fetchRowByWeeksBMI($weeks + 1, $bmi);          //增重范围
            $addWeight = $nowWeight - $pregnancyWeight;
            if ($reference) {
                $referenceMinVal = $reference['min_val'];
                $referenceMaxVal = $reference['max_val'];
                if ($addWeight !== '') {
                    $addStatus = 1;
                    if ($addWeight < $referenceMinVal) $addStatus = 3;
                    if ($addWeight > $referenceMaxVal) $addStatus = 2;
                }
            }
        }

        if ($addStatus == 1) return '增重合理';
        if ($addStatus == 2) return '增重过多';
        if ($addStatus == 3) return '增重过少';

        return '';
    }

    /**
     * 获取体重图表数据
     */
    public function getChartData($consumer, $date = '')
    {
        try {
            if ( !$consumer) return [];

            $birthId = !empty($consumer['birthId']) ? $consumer['birthId'] : findConsumerLastDeliveryId($consumer['id']);
            if ($date && strpos($date, '.')) $date = str_replace('.', '-', $date);
            if ( !$date || strtotime($date) > time()) $date = date('Y-m-d');
            $pregnancyState  = $consumer['pregnancy_state'];
            $lastMenstrual   = $consumer['last_menstrual'];
            $pregnancyWeight = $pregnancyState == Constant::PREGNANCY_STATE[0] ? $consumer['now_weight'] : $consumer['pregnancy_weight'];
            $bmi             = round(CalculatUtil::bmi($consumer['height'] / 100, $pregnancyWeight), 2);
            if ($bmi > 999) $bmi = 999;
            $model    = new Weixin();
            $dateArr  = [];
            $chartArr = [];
            $gapIndex = -1;             //孕前/孕期分界线

            if ($date == date('Y-m-d')) {             //当天取最近 60 天数据
                $startDate = date("Y-m-d", strtotime("-60 day"));
                $endDate   = $date;
            } else {                                        //取前后各30天
                $diffTimes = 30 * 24 * 3600;                //30天
                $startDate = date("Y-m-d", strtotime($date) - $diffTimes);
                $endTimes  = strtotime($date) + $diffTimes;
                if ($endTimes > time()) $endTimes = time();
                $endDate = date('Y-m-d', $endTimes);
            }

            //体重记录
            $where        = [
                ['consumer_id', '=', $consumer['id']],
                ['delivery_id', '=', $birthId],
                ['is_delete', '=', 0],
                ['record_date', '>=', $startDate],
                ['record_date', '<=', $endDate]
            ];
            $field        = 'weight, record_date';
            $weightRes    = $model->queryCommonsOrder('t_consumer_weight', $where, $field, 'record_date');
            $weightResult = [];
            foreach ($weightRes as $row) {
                $weightResult[$row['record_date']] = $row['weight'];
            }

            //获取增重范围
            $referenceWhere  = [
                ['min_bmi', '<=', $bmi],
                ['max_bmi', '>', $bmi]
            ];
            $referenceField  = ['weeks', 'min_val', 'max_val'];
            $referenceRes    = PregnantWeightReferenceModel::where($referenceWhere)->field($referenceField)->select();
            $referenceResult = [];
            foreach ($referenceRes as $row) {
                $referenceResult[$row['weeks']]['minVal'] = $row['min_val'];
                $referenceResult[$row['weeks']]['maxVal'] = $row['max_val'];
            }

            $i           = 0;
            $currentDate = $startDate;
            $rand        = 0.0013141592;
            while ($currentDate <= $endDate) {
                $currentWeight      = !empty($weightResult[$currentDate]) ? $weightResult[$currentDate] : NULL;
                $maxWeight          = NULL;
                $minWeight          = NULL;
                $pregnancyMaxWeight = NULL;            //孕前体重上线
                $pregnancyMinWeight = NULL;            //孕前体重下限
                $status             = '正常';
                if ($pregnancyState == Constant::PREGNANCY_STATE[1] && $currentDate >= $lastMenstrual) {          //孕期
                    list($weeks, $days) = gestationalWeek($lastMenstrual, strtotime($currentDate), FALSE); //孕周
                    $age       = $weeks . Constant::WEEK_DAY . $days . Constant::DAY;
                    $reference = !empty($referenceResult[$weeks + 1]) ? $referenceResult[$weeks + 1] : [];
                    if ($reference) {
                        $minWeight = $reference['minVal'] + $pregnancyWeight;
                        $maxWeight = $reference['maxVal'] + $pregnancyWeight;
                    }
                } else {
                    $age = !empty($consumer['birth_date']) ? birthday($consumer['birth_date'], '-', strtotime($currentDate)) . '岁' : '';   //年龄
                    list($pregnancyMinWeight, $pregnancyMaxWeight) = $this->getWeightByHeight($consumer['height']);
                }
                $item = [
                    'age'                => $age,               //年龄 / 月龄
                    'weight'             => NULL,                 //当前体重
                    'minWeight'          => $minWeight ? round($minWeight + $rand, 10) : NULL,     //孕期体重下限
                    'maxWeight'          => $maxWeight ? round($maxWeight + $rand, 10) : NULL,     //孕期体重上限
                    'pregnancyMinWeight' => $pregnancyMinWeight ? round($pregnancyMinWeight, 2) : NULL,   //孕期体重下限
                    'pregnancyMaxWeight' => $pregnancyMaxWeight ? round($pregnancyMaxWeight, 2) : NULL,   //孕前体重上限
                    'addStatus'          => ''                  //增重状态
                ];
                if ($currentWeight) {                //当日有体重记录
                    $item['weight'] = floatval($currentWeight);
                    if ($minWeight && $currentWeight < $minWeight) $status = '偏瘦';
                    if ($maxWeight && $currentWeight > $maxWeight) $status = '偏重';
                    $item['addStatus'] = $status;
                }
                $chartArr[] = $item;
                $dateArr[]  = $currentDate;
                if ($currentDate == $lastMenstrual) $gapIndex = $i;
                $i++;
                $currentDate = date('Y-m-d', strtotime($currentDate) + 24 * 3600);
            }

            return [
                'dateArr'       => $dateArr,
                'chartArr'      => $chartArr,
                'lastMenstrual' => $lastMenstrual,
                'gapIndex'      => $gapIndex
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取用户体重记录历史
     */
    public function getRecords(array $consumer, $date)
    {
        try {
            if ( !$consumer) return [];

            $birthId = !empty($consumer['birthId']) ? $consumer['birthId'] : findConsumerLastDeliveryId($consumer['id']);
            if ( !$date) $date = date("Y-m-d", strtotime("+1 day"));
            $pregnancyState  = $consumer['pregnancy_state'];
            $lastMenstrual   = $consumer['last_menstrual'];
            $pregnancyWeight = $pregnancyState == Constant::PREGNANCY_STATE[0] ? $consumer['now_weight'] : $consumer['pregnancy_weight'];
            $bmi             = round(CalculatUtil::bmi($consumer['height'] / 100, $pregnancyWeight), 2);

            $model    = new Weixin();
            $table    = 't_consumer_weight';
            $pageSize = 20;
            $whereSql = " consumer_id = " . $consumer['id'] . " and delivery_id = {$birthId} and is_delete = 0 ";
            $field    = " id, weight, record_date recordDate ";
            $lists    = [];
            $result   = [];

            //获取增重范围
            $referenceWhere  = [
                ['min_bmi', '<=', $bmi],
                ['max_bmi', '>', $bmi]
            ];
            $referenceField  = ['weeks', 'min_val', 'max_val'];
            $referenceRes    = PregnantWeightReferenceModel::where($referenceWhere)->field($referenceField)->select();
            $referenceResult = [];
            foreach ($referenceRes as $row) {
                $referenceResult[$row['weeks']]['minVal'] = $row['min_val'];
                $referenceResult[$row['weeks']]['maxVal'] = $row['max_val'];
            }

            if ($pregnancyState == Constant::PREGNANCY_STATE[0] || ($lastMenstrual && $date < $lastMenstrual)) {            //孕前 - 按天返回
                $sql   = "select {$field} from {$table} 
                        where record_date < '{$date}' and {$whereSql}
                        order by record_date desc, create_time desc limit {$pageSize}";
                $lists = $model->queryBySql($sql);
            } else {          //孕期
                //根据日期分页，防止同一孕周数据分两页
                $dateSql = "select {$field} from  {$table} 
                        where record_date < '{$date}' and {$whereSql} 
                        order by record_date desc, create_time desc limit {$pageSize}";
                $dateRes = $model->queryBySql($dateSql);
                if ($dateRes) {
                    $last  = $dateRes[count($dateRes) - 1];
                    $lists = $dateRes;
                    if ($last['recordDate'] > $lastMenstrual) {
                        list($weeks, $days) = gestationalWeek($lastMenstrual, strtotime($last['recordDate']), FALSE);
                        if ($days != 0) {
                            $gapTimes = strtotime($last['recordDate']) - $days * 24 * 3600;
                            $gapDate  = date('Y-m-d', $gapTimes);
                            $sql      = "select {$field} from {$table} where record_date < '{$date}' 
                                        and record_date >= '{$gapDate}' and {$whereSql} 
                                        order by record_date desc";
                            $lists    = $model->queryBySql($sql);
                        }
                    }
                }
            }

            $pDate = '';
            if ($lists) {
                foreach ($lists as $row) {
                    $cbmi              = round(CalculatUtil::bmi($consumer['height'] / 100, $row['weight']), 2);
                    $pDate             = $row['recordDate'];
                    $row['recordDate'] = date('Y.m.d', strtotime($row['recordDate']));
                    if ( !$lastMenstrual || $pDate < $lastMenstrual) {            //天
                        $row['type']      = 1;
                        $row['addStatus'] = $cbmi < 18.5 ? '低体重' : ($cbmi >= 28 ? '肥胖' : ($cbmi >= 24 ? '超重' : '正常体重'));
                        $result[]         = $row;
                    } else {                //孕周
                        list($weeks, $days) = gestationalWeek($lastMenstrual, strtotime($pDate), FALSE);
                        $reference = !empty($referenceResult[$weeks + 1]) ? $referenceResult[$weeks + 1] : [];
                        $addStatus = '体重正常';
                        if ($reference) {
                            $addweight = $row['weight'] - $pregnancyWeight;
                            if ($addweight < $reference['minVal']) $addStatus = '体重偏低';
                            if ($addweight > $reference['maxVal']) $addStatus = '体重偏高';
                        }
                        if ( !isset($result[$weeks])) {
                            $result[$weeks] = [
                                'weeks'     => $weeks,
                                'addStatus' => $addStatus,
                                'items'     => [$row],
                                'type'      => 2
                            ];
                        } else {
                            $result[$weeks]['items'][] = $row;
                        }
                    }
                }
            }

            return [
                'list' => array_values($result),
                'bmi'  => $bmi,
                'date' => $pDate
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取正常的体重范围
     */
    private function getWeightByHeight($height)
    {
        if ( !$height) return ['', ''];

        $height = $height > 100 ? $height / 100 : $height;

        $minWeight = round($height * $height * 18.5, 2);
        $maxWeight = round($height * $height * 24, 2);

        return [$minWeight, $maxWeight];
    }

    /**
     * 删除体重记录
     */
    public function delRecord($consumerId, $date, $birthId = '')
    {
        try {
            if ( !$consumerId || !$date) return FALSE;

            if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

            $model        = new Weixin();
            $consumerInfo = $model->queryCommon('t_wx_consumer_info', ['id' => $consumerId], 'pregnancy_state, last_menstrual, pregnancy_weight');
            if ( !$consumerInfo) return FALSE;

            $where = [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'record_date' => $date,
                'is_delete'   => 0
            ];

            $weightInfo = $model->queryCommon('t_consumer_weight', $where, 'record_date');
            if ( !$weightInfo) return FALSE;

            $model->updateCommon('t_consumer_weight', $where, ['is_delete' => 1]);

            if ($consumerInfo['pregnancy_state'] == Constant::PREGNANCY_STATE[1]) {
                unset($where['record_date']);
                $lastWeight = $model->queryCommonOrder('t_consumer_weight', $where, 'weight, record_date', 'record_date desc');

                $nowWeight       = '';
                $newGestationAge = '';
                $oldGestationAge = week($consumerInfo['last_menstrual'], strtotime($date), 1);
                if ($lastWeight) {
                    $nowWeight       = $lastWeight['weight'];
                    $newGestationAge = week($consumerInfo['last_menstrual'], strtotime($lastWeight['record_date']), 1);
                }
                $consumerSet = ['now_weight' => $nowWeight];
                $model->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerSet);
                LogHandleModel::consumerUpdate($consumerId, __METHOD__, $birthId, $consumerInfo, $consumerSet);

                $ageWhere = [
                    'consumer_id'   => $consumerId,
                    'gestation_age' => $oldGestationAge
                ];
                if ($newGestationAge && $newGestationAge == $oldGestationAge) {
                    $weightChange = $lastWeight['weight'] - $consumerInfo['pregnancy_weight'];
                    ConsumerPregnancyWeightRepo::updateData(['pregnancy_weight' => $lastWeight['weight'], 'weight_change' => $weightChange], $ageWhere);
                } else {
                    ConsumerPregnancyWeightRepo::updateData(['pregnancy_weight' => '', 'weight_change' => ''], $ageWhere);
                }
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return FALSE;
        }

        return TRUE;
    }
}