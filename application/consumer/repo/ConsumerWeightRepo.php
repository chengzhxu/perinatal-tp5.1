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

use app\common\model\ConsumerWeightModel;
use app\common\model\DoctorOperateWeightLogModel;
use app\common\model\PregnantWeightAdviceModel;
use app\common\model\PregnantWeightReferenceModel;
use app\common\model\Weixin;
use app\common\repo\ConsumerWeightRepo as base;
use app\common\repo\WxConsumerInfoRepo;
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
    public static function get7DayWeight($consumerId)
    {
        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete', '=', 0)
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
    public static function getMonthWeight($consumerId, $yearMonth = NULL)
    {
        if (empty($yearMonth)) { // 默认当月
            $startDate = date('Y-m-01');
        } else {
            $startDate = date('Y-m-01', strtotime($yearMonth));
        }

        $endDate = date('Y-m-01', strtotime($startDate . ' +1 month'));

        $weights = ConsumerWeightModel::where('consumer_id', '=', $consumerId)
            ->field(['record_date' => 'date', 'weight'])
            ->where('is_delete', '=', 0)
            ->where('record_date', '>=', $startDate)
            ->where('record_date', '<', $endDate)
            ->whereNotNull('weight')
            ->order('record_date', 'ASC')
            ->select()
            ->toArray();

        return $weights;

    }

    public static function selectConsumerPregnancyWeight($consumerId)
    {
        return ConsumerPregnancyWeightModel::where('consumer_id', '=', $consumerId)
            ->where('is_delete = 0')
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
    public function updateWeightByDate(array $params)
    {
        try {
            if (empty($params['date'])) return ['code' => 5100, 'msg' => '记录日期不能为空'];
            if (empty($params['consumerId'])) return ['code' => 5101, 'msg' => '用户ID不能为空'];
            if (empty($params['doctorId'])) return ['code' => 5102, 'msg' => '医生ID不能为空'];
            if (empty($params['weight'])) return ['code' => 5102, 'msg' => '体重不能为空'];

            $consumer = WxConsumerInfoRepo::getConsumerBy($params['consumerId']);
            if ( !$consumer) return ['code' => 5103, 'msg' => '用户获取失败'];

            $consumerWeight = ConsumerWeightModel::where('record_date', $params['date'])
                ->where('consumer_id', $params['consumerId'])
                ->where('is_delete', 0)
                ->find();

            if ( !$consumerWeight) return ['code' => 5103, 'msg' => '记录获取失败'];

            // 更新体重
            $oldWeight              = $consumerWeight->weight;
            $consumerWeight->weight = $params['weight'];
            $consumerWeight->save();

            (new WeightService)->day($consumer, $consumerWeight->record_date, $params['weight']);

            //记录log
            $log = [
                'consumer_id' => $params['consumerId'],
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

            $model          = new Weixin();
            $isRecord       = 0;                                            //是否有记录
            $pregnancyState = $consumer['pregnancy_state'];                 //孕育阶段
            $lastMenstrual  = $consumer['last_menstrual'];                  //末次月经时间

            $where = [];
            if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {            //孕前
                if ( !empty($consumer['height']) && !empty('now_weight')) {
                    if ( !$lastMenstrual) $lastMenstrual = date('Y-m-d');
                    $where = [
                        ['consumer_id', '=', $consumer['id']],
                        ['record_date', '<', $lastMenstrual],
                        ['is_delete', '=', 0]
                    ];
                }
                $age = !empty($consumer['birth_date']) ? birthday($consumer['birth_date'], '-') : '';   //年龄
            } else {                                                            //孕期
                if ( !empty($consumer['height']) && !empty('now_weight') && !empty($consumer['pregnancy_weight'])) {
                    $where = [
                        ['consumer_id', '=', $consumer['id']],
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
                'headImg'         => $consumer['head_img_url'],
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

            $set = [];
            !empty($params['height']) && $set['height'] = $params['height'];
            !empty($params['pregnancyWeight']) && $set['pregnancy_weight'] = $params['pregnancyWeight'];

            if ( !empty($params['nowWeight'])) {
                $set['now_weight'] = $params['nowWeight'];

                $consumer = WxConsumerInfoRepo::getConsumerBy($params['consumerId']);
                (new WeightService())->day($consumer, date('Y-m-d'), $params['nowWeight']);
            }

            if ($set) (new Weixin())->updateCommon('t_wx_consumer_info', ['id' => $params['consumerId']], $set);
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

            if ( !$date) $date = date('Y-m-d');

            $model          = new Weixin();
            $pregnancyState = $consumer['pregnancy_state'];

            $addWeight       = '';                 //增重值
            $addStatus       = 0;                  //增重状态 - 1: 正常; 2: 偏重;3:偏瘦
            $referenceMinVal = '';                 //正常范围最小增重值
            $referenceMaxVal = '';                 //正常范围最大增重值
            $advice          = NULL;                //增重建议
            $bmi             = round(CalculatUtil::bmi($consumer['height'] / 100, $consumer['pregnancy_weight']), 2);

            $where      = [
                'consumer_id' => $consumer['id'],
                'record_date' => $date,
                'is_delete'   => 0
            ];
            $weightInfo = $model->queryCommon('t_consumer_weight', $where, 'weight');
            if ($weightInfo && $consumer['pregnancy_weight']) $addWeight = $weightInfo['weight'] - $consumer['pregnancy_weight'];

            if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {             //孕前
                $age = !empty($consumer['birth_date']) ? birthday($consumer['birth_date'], '-') : '';   //年龄

                //todo 获取增重正常范围 & 增重建议
            } else {                                                                        //孕期
                list($weeks, $days) = !empty($consumer['last_menstrual']) ? gestationalWeek($consumer['last_menstrual'], '', FALSE) : ''; //孕周
                $age       = $weeks . Constant::WEEK_DAY . $days . Constant::DAY;
                $reference = (new PregnantWeightReferenceModel())->fetchRowByWeeksBMI($weeks, $bmi);          //增重范围=
                if ($reference) {
                    $referenceMinVal = $reference['min_val'];
                    $referenceMaxVal = $reference['max_val'];
                    if ($addWeight) {
                        $addStatus = 1;
                        if ($addWeight < $referenceMinVal) $addStatus = 3;
                        if ($addWeight > $referenceMaxVal) $addStatus = 2;

                        $adviceField = 'diet_advice dietAdvice, sport_advice sportAdvice, summary_advice summaryAdvice';
                        $advice      = (new PregnantWeightAdviceModel())->fetchRow($age, $addStatus, $adviceField);  //增重建议
                    }
                }
            }

            //最早记录日期
            $firstRecord = $model->queryCommonOrder('t_consumer_weight',
                ['consumer_id' => $consumer['id'], 'is_delete' => 0], 'record_date', 'record_date');

            return [
                'realName'        => $consumer['real_name'],
                'headImg'         => $consumer['head_img_url'],
                'age'             => $age,
                'bmi'             => $bmi,
                'firstRecordDate' => $firstRecord ? $firstRecord['record_date'] : '',
                'addWeight'       => is_numeric($addWeight) ? round($addWeight, 2) : $addWeight,
                'addStatus'       => $addStatus,
                'referenceMinVal' => $referenceMinVal,
                'referenceMaxVal' => $referenceMaxVal,
                'advice'          => $advice,
                'currentWeight'   => $weightInfo ? $weightInfo['weight'] : '',
                'weightMaxVal'    => $referenceMaxVal ? round($referenceMaxVal + $consumer['pregnancy_weight'], 2) : '',
                'weightMinVal'    => $referenceMinVal ? round($referenceMinVal + $consumer['pregnancy_weight'], 2) : '',
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取体重图表数据
     */
    public function getChartData($consumer, $date = '')
    {
        try {
            if ( !$consumer) return [];

            if ( !$date || strtotime($date) > time()) $date = date('Y-m-d');
            $pregnancyWeight = $consumer['pregnancy_weight'];
            $pregnancyState  = $consumer['pregnancy_state'];
            $lastMenstrual   = $consumer['last_menstrual'];
            $bmi             = round(CalculatUtil::bmi($consumer['height'] / 100, $pregnancyWeight), 2);
            if ($bmi > 999) $bmi = 999;
            $model    = new Weixin();
            $dateArr  = [];
            $chartArr = [];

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

            $currentDate = $startDate;
            while ($currentDate <= $endDate) {
                $currentWeight = !empty($weightResult[$currentDate]) ? $weightResult[$currentDate] : '';

                //todo 获取孕前增重上下限
                $maxWeight = 0;
                $minWeight = 0;
                if ($pregnancyState == Constant::PREGNANCY_STATE[1] && $currentDate >= $lastMenstrual) {          //孕期
                    list($weeks, $days) = gestationalWeek($lastMenstrual, strtotime($currentDate), FALSE); //孕周
                    $age       = $weeks . Constant::WEEK_DAY . $days . Constant::DAY;
                    $reference = !empty($referenceResult[$weeks]) ? $referenceResult[$weeks] : [];
                    if ($reference) {
                        $minWeight = $reference['minVal'] + $pregnancyWeight;
                        $maxWeight = $reference['maxVal'] + $pregnancyWeight;
                    }
                } else {
                    $age = !empty($consumer['birth_date']) ? birthday($currentDate, '-') : '';   //年龄
                }
                $item = [
                    'age'       => $age,               //年龄 / 月龄
                    'weight'    => '',                 //当前体重
                    'minWeight' => round($minWeight, 2),         //体重下限
                    'maxWeight' => round($maxWeight, 2),         //体重上限
                    'addStatus' => ''                  //增重状态
                ];
                if ($currentWeight) {                //当日有体重记录
                    $item['weight'] = $currentWeight;
                    $status         = '正常';
                    if ($minWeight && $currentWeight < $minWeight) $status = '偏瘦';
                    if ($maxWeight && $currentWeight > $maxWeight) $status = '偏重';
                    $item['addStatus'] = $status;
                }
                $chartArr[]  = $item;
                $dateArr[]   = $currentDate;
                $currentDate = date('Y-m-d', strtotime($currentDate) + 24 * 3600);
            }

            return [
                'dateArr'  => $dateArr,
                'chartArr' => $chartArr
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

            if ( !$date) $date = date("Y-m-d", strtotime("+1 day"));
            $pregnancyWeight = $consumer['pregnancy_weight'];
            $pregnancyState  = $consumer['pregnancy_state'];
            $lastMenstrual   = !empty($consumer['last_menstrual']) ? $consumer['last_menstrual'] : date('Y-m-d');
            $bmi             = round(CalculatUtil::bmi($consumer['height'] / 100, $pregnancyWeight), 2);

            $model    = new Weixin();
            $table    = 't_consumer_weight';
            $pageSize = 20;
            $whereSql = " consumer_id = " . $consumer['id'] . " and is_delete = 0 ";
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

            if ($pregnancyState == Constant::PREGNANCY_STATE[0] || $date < $lastMenstrual) {            //孕前 - 按天返回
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
                    if ($row['recordDate'] < $lastMenstrual) {            //天
                        //todo 获取增重范围
                        $row['type']      = 1;
                        $row['addStatus'] = '增重正常？';
                        $result[]         = $row;
                    } else {                //孕周
                        list($weeks, $days) = gestationalWeek($lastMenstrual, strtotime($row['recordDate']), FALSE);
                        $reference = !empty($referenceResult[$weeks]) ? $referenceResult[$weeks] : [];
                        $addStatus = '增重正常';
                        if ($reference) {
                            $addweight = $row['weight'] - $pregnancyWeight;
                            if ($addweight < $reference['minVal']) $addStatus = '增重不足';
                            if ($addweight > $reference['maxVal']) $addStatus = '增重过多';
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
                    $pDate = $row['recordDate'];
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
}