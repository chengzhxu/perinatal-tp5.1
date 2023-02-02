<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use app\consumer\model\PregnateTaskModel;
use app\utils\DateUtil;
use think\Db;
use think\facade\Log;

class WeeklyService
{

    /**
     * 根据胎次获取对应的日历信息
     */
    public function fetchWeeklyByDelivery(array $params, $consumerId, $birthId = NULL)
    {
        try {
            if ( !$consumerId) return ['code' => 710001, 'msg' => '用户信息获取失败'];

            $date = !empty($params['date']) ? $params['date'] : date('Y-m-d');
            if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

            $model = new Weixin();

            $deliveryField = 'is_born, pregnancy_date, delivery_time';
            $delivery      = $model->queryCommon('t_delivery_result', ['id' => $birthId], $deliveryField);
            if ( !$delivery) return ['code' => 710001, 'msg' => '用户胎次信息获取失败'];
            if ($date < $delivery['pregnancy_date']) return ['code' => 710002, 'msg' => '日期选择错误，不能早于怀孕日期'];

            //获取日历每日详情
            $pStatus = 0;
            if ($delivery['is_born'] == 1) {             //已出生
                $babyWhere = ['delivery_id' => $birthId, 'is_delete' => 0];
                $babyInfo  = $model->queryCommon('t_delivery_baby_info', $babyWhere, 'gender');
                $gender    = !empty($babyInfo['gender']) ? $babyInfo['gender'] : 1;
                if ($date < $delivery['delivery_time']) {
                    $diffDay    = DateUtil::strDateDiff($date, $delivery['pregnancy_date']) + 1;
                    $weeklyInfo = $this->fetchInfoByBaby($diffDay, $model);
                } else {
                    $diffDay    = DateUtil::strDateDiff($date, $delivery['pregnancy_date']) + 1;
                    $weeklyInfo = $this->fetchInfoByChild($diffDay, $gender, $model);
                    $pStatus    = 1;
                }
            } else {                                      //未出生
                $maxDays = 280;     //todo 获取胎儿最大天数
                $diffDay = DateUtil::strDateDiff($date, $delivery['pregnancy_date']) + 1;
                if ($diffDay > $maxDays) {
                    $diffDay    = $diffDay - $maxDays;
                    $weeklyInfo = $this->fetchInfoByChild($diffDay, 1, $model);
                    $pStatus    = 1;
                } else {
                    $weeklyInfo = $this->fetchInfoByBaby($diffDay, $model);
                }
            }
            if ( !$weeklyInfo) return ['code' => 710002, 'msg' => '日期选择错误，获取日历信息失败'];

            if ($weeklyInfo['type'] == 0) {
                $dueDate                    = dueDate($delivery['pregnancy_date']);
                $weeklyInfo['age']          = gestationalWeek($delivery['pregnancy_date'], strtotime($date));   //孕周
                $weeklyInfo['diffBornDays'] = DateUtil::strDateDiff($dueDate, $date);   //离出生天数
            } else if ($delivery['delivery_time']) {
                list($y, $m, $d) = gestationalAge($delivery['delivery_time'], $date);
                $weeklyInfo['age'] = ($y > 0 ? $y . '岁' : '') . ($m > 0 ? $m . '月' : '') . ($d > 0 ? $d . '天' : ''); //月龄
            }

            //获取每日任务及完成度
            $taskList          = $this->fetchTaskByDays($diffDay, $pStatus);
            $completeTaskIdArr = $this->fetchCompleteTaskByDelivery($consumerId, $birthId, $pStatus, $diffDay);
            $completeTaskCount = 0;
            foreach ($taskList as &$task) {
                $task['extend'] = json_decode($task['extend'], TRUE);
                $isComplete     = 0;
                if (in_array($task['tId'], $completeTaskIdArr)) {
                    $completeTaskCount++;
                    $isComplete = 1;
                }
                $task['isComplete']   = $isComplete;
                $task['taskTypeName'] = PregnateTaskModel::fetchTaskType($task['taskType']);

                // 用户参与情况
                $task['joinRes'] = $this->fetchTaskJoin($task['tId']);
            }

            $result = [
                'weeklyInfo'        => $weeklyInfo,
                'taskList'          => $taskList,
                'taskCount'         => count($taskList),
                'completeTaskCount' => $completeTaskCount,
                'completePercent'   => $taskList ? round($completeTaskCount / count($taskList) * 100, 2) : 0,
                'pregnancyDate'     => $delivery['pregnancy_date'],
                'finallyDate'       => date('Y-m-d', strtotime("+1000 day", strtotime($delivery['pregnancy_date']))),
            ];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 完成指定日期任务
     */
    public function completeDaysTask(array $params, $consumerId = 0, $birthId = '')
    {
        try {
            if ( !$consumerId) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            if (empty($params['taskId'])) return ['code' => 710001, 'msg' => '任务ID传入失败'];

            if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

            $model = new Weixin();

            $taskWhere = [
                'id'        => $params['taskId'],
                'status'    => 1,
                'is_delete' => 0
            ];
            $field     = 'task_id, days, type';
            $task      = $model->queryCommon('t_pregnate_weekly_task', $taskWhere, $field);
            if ( !$task) return ['code' => 710002, 'msg' => '未找到对应的任务信息'];

            $table  = 't_pregnate_weekly_complete_task';
            $filter = [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'days'        => $task['days'],
                'type'        => $task['type'],
                'task_id'     => $task['task_id'],
                'is_delete'   => 0
            ];
            if ( !$model->queryCommon($table, $filter, 'id')) $model->insertCommon($table, $filter);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取孕妈日历信息
     */
    private function fetchInfoByBaby($days = 0, $model = NULL)
    {
        if ( !$model) $model = new Weixin();

        $where = ['days' => $days, 'status' => 1];
        $field = 'baby_weight babyWeight, baby_height babyHeight, baby_keyword babyKeyword, cover, 
                    mother_keyword motherKeyword, baby_introduce babyIntroduce, mother_introduce motherIntroduce';

        $res = $model->queryCommon('pregnant_weekly_baby', $where, $field);
        if ($res) {
            $res['type']       = 0;
            $res['babyWeight'] = strval($res['babyWeight']);
        }

        return $res;
    }

    /**
     * 获取宝宝日历信息
     */
    private function fetchInfoByChild($days = 0, $gender = 1, $model = NULL)
    {
        if ( !$model) $model = new Weixin();

        $where = ['days' => $days, 'status' => 1];
        $field = 'child_keyword1 childKeyword1, child_change1 childChange1, cover';
        if ($gender == 2) {
            $field .= ', girl_info babyInfo';
        } else {
            $field .= ', boy_info babyInfo';
        }

        $res = $model->queryCommon('pregnant_weekly_child', $where, $field);
        if ($res) {
            $res['babyInfo'] = json_decode($res['babyInfo'], TRUE);
            $res['type']     = 1;
        }

        return $res;
    }


    /**
     * 根据天数获取任务
     *
     * @param int $days 胎次天数
     * @param int $type 类型 - 0:孕期；1:产后
     *
     * @return array
     */
    private function fetchTaskByDays($days = 0, $type = 0)
    {
        $where = [
            'task.status'    => 1,
            'task.is_delete' => 0,
            'wt.days'        => $days,
            'wt.type'        => $type,
            'wt.status'      => 1,
            'wt.is_delete'   => 0,
        ];
        $field = 'wt.id taskId, task.id tId, task.title, task.desc, task.type taskType, task.text,
                    task.cover, task.link, task.extend';

        return Db::name('t_pregnate_task')->alias('task')
            ->join('t_pregnate_weekly_task wt', 'wt.task_id = task.id')
            ->where($where)
            ->field($field)
            ->select();
    }

    /**
     * 获取胎次已完成任务
     *
     * @param int $consumerId
     * @param string $deliveryId 胎次ID
     * @param int $days 胎次天数
     * @param int $type 类型 - 0:孕期；1:产后
     *
     * @return array
     */
    private function fetchCompleteTaskByDelivery($consumerId = 0, $deliveryId = '', $type = 0, $days = 0)
    {
        $where = [
            'task.status'    => 1,
            'task.is_delete' => 0,
            'ct.consumer_id' => $consumerId,
            'ct.delivery_id' => $deliveryId,
            'ct.type'        => $type,
            'ct.is_delete'   => 0,
            'wt.type'        => $type,
            'wt.status'      => 1,
            'wt.is_delete'   => 0,
        ];
        if ($days) {
            $where['ct.days'] = $days;
            $where['wt.days'] = $days;
        }
        $field = 'task.id taskId';

        $res = Db::name('t_pregnate_task')->alias('task')
            ->join('t_pregnate_weekly_complete_task ct', 'ct.task_id = task.id')
            ->join('t_pregnate_weekly_task wt', 'wt.task_id = task.id')
            ->where($where)
            ->field($field)
            ->select();

        return $res ? array_column($res, 'taskId') : [];
    }


    private function fetchTaskJoin($id = 0)
    {
        $model = new Weixin();

        $sql      = "select count(consumer_id) count from t_pregnate_weekly_complete_task 
                        where is_delete = 0 and id = {$id} group by consumer_id";
        $countRes = $model->queryBySql($sql);
        $count    = $countRes ? $countRes[0]['count'] : 0;

        $headImgCount = 4;
        $headImgSql = "select u.head_img_url from t_pregnate_weekly_complete_task t
                        inner join t_wx_consumer_info c on c.id = t.consumer_id 
                        inner join t_wx_user_info u on u.id = c.user_id 
                        where t.is_delete = 0 
                        group by t.consumer_id limit " . $headImgCount;
        $headImgRes = $model->queryBySql($headImgSql);
        if (count($headImgRes) < $headImgCount) {
            $diffCount = $headImgCount - count($headImgRes);
            $hiSql     = "select head_img_url from t_wx_user_info where head_img_url is not null";
            if ($headImgRes) {
                $hiArr = "'" . implode("','", array_column($headImgRes, 'head_img_url')) . "'";
                $hiSql .= " and head_img_url not in ({$hiArr})";
            }
            $hiSql       .= " limit " . $diffCount;
            $initHeadImg = $model->queryBySql($hiSql);
            for ($i = 0; $i < $diffCount; $i++) {
                $headImgRes[] = $initHeadImg[$i];
            }
        }

        $baseCount = $count * 3 + 235;
        $joinCount = $baseCount > 10000 ? intval($baseCount / 1000) * 1000 . '+' : $baseCount;

        return [
            'joinCount'  => $joinCount,
            'headImgRes' => array_column($headImgRes, 'head_img_url')
        ];
    }


}