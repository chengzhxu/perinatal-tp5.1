<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use app\common\service\DeliveryService;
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

            $date   = !empty($params['date']) ? $params['date'] : date('Y-m-d');
            $model  = new Weixin();
            $userId = !empty($params['userId']) ? $params['userId'] : 0;

            $deliveryField = 'id, is_born, pregnancy_date, delivery_time';
            if ( !$birthId) {
                $delivery = (new DeliveryService())->findLastBirth($consumerId, $deliveryField);
            } else {
                $delivery = $model->queryCommon('t_delivery_result', ['id' => $birthId], $deliveryField);
            }
            if ( !$delivery) return ['code' => 710001, 'msg' => '用户胎次信息获取失败'];
            $birthId = $delivery['id'];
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
                    $diffDay    = DateUtil::strDateDiff($date, $delivery['delivery_time']) + 1;
                    $weeklyInfo = $this->fetchInfoByChild($diffDay, $gender, $model);
                    $pStatus    = 1;
                }
            } else {                                      //未出生
                $diffDay = DateUtil::strDateDiff($date, $delivery['pregnancy_date']) + 1;
//                if ($diffDay > $maxDays) {
//                    $diffDay    = $diffDay - $maxDays;
//                    $weeklyInfo = $this->fetchInfoByChild($diffDay, 1, $model);
//                    $pStatus    = 1;
//                } else {
//                    $weeklyInfo = $this->fetchInfoByBaby($diffDay, $model);
//                }
                $weeklyInfo = $this->fetchInfoByBaby($diffDay, $model);
            }
            if ( !$weeklyInfo) return ['code' => 710002, 'msg' => '日期选择错误，获取日历信息失败'];

            if ($weeklyInfo['type'] == 0) {
                $dueDate                    = dueDate($delivery['pregnancy_date']);
                $weeklyInfo['age']          = gestationalWeek($delivery['pregnancy_date'], strtotime($date));   //孕周
                $weeklyInfo['diffBornDays'] = $dueDate > $date ? DateUtil::strDateDiff($dueDate, $date) : 0;   //离出生天数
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
                $task['joinRes'] = $this->fetchTaskJoin($task['tId'], $userId);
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

            if ( !$birthId) {
                $delivery = (new DeliveryService())->findLastBirth($consumerId, 'id');
                if ( !$delivery) return ['code' => 710001, 'msg' => '未找到对应的胎次信息'];
                $birthId = $delivery['id'];
            }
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
     * 任务完成情况
     */
    public function completionTaskInfo(array $params, $consumerId = 0, $birthId = '')
    {
        try {
            if ( !$consumerId) return ['code' => 710001, 'msg' => '用户信息获取失败'];
            $beginDate = !empty($params['beginDate']) ? $params['beginDate'] : '';
            $endDate   = !empty($params['endDate']) ? $params['endDate'] : '';

            if ( !$beginDate || !$endDate) return ['code' => 710001, 'msg' => '日期传入失败'];

            $diffDays = DateUtil::strDateDiff($endDate, $beginDate);
            if ($diffDays < 0) return ['code' => 710001, 'msg' => '日期选择异常'];
            if ($diffDays > 50) return ['code' => 710001, 'msg' => '日期跨度不能超过50天'];

            $model = new Weixin();

            $deliveryField = 'id, is_born, pregnancy_date, delivery_time';
            if ( !$birthId) {
                $delivery = (new DeliveryService())->findLastBirth($consumerId, $deliveryField);
            } else {
                $delivery = $model->queryCommon('t_delivery_result', ['id' => $birthId], $deliveryField);
            }
            if ( !$delivery) return ['code' => 710002, 'msg' => '未找到对应的胎次信息'];

            $birthId = $delivery['id'];
            if ($beginDate < $delivery['pregnancy_date']) $beginDate = $delivery['pregnancy_date'];

            $field   = " wt.days, wt.type, GROUP_CONCAT(wt.task_id ORDER BY wt.task_id) taskIds ";
            $group   = " group by wt.days, wt.type ";
            $taskSql = "select {$field} from t_pregnate_task t
                        inner join t_pregnate_weekly_task  wt on wt.task_id = t.id 
                        where t.is_delete = 0 and t.status = 1 
                        and wt.is_delete = 0 and wt.status = 1 ";

            $dueDate = $delivery['is_born'] == 1 ? $delivery['delivery_time'] : dueDate($delivery['pregnancy_date']);

            if ($beginDate >= $dueDate) {
                $bDays = DateUtil::strDateDiff($beginDate, $dueDate);
                $eDays = DateUtil::strDateDiff($endDate, $dueDate);
                $wtSql = " and wt.days >= " . $bDays . " and wt.days <= " . $eDays . " and wt.type = 1 ";
            } else if ($endDate < $dueDate) {
                $bDays = DateUtil::strDateDiff($beginDate, $delivery['pregnancy_date']);
                $eDays = DateUtil::strDateDiff($endDate, $delivery['pregnancy_date']);
                $wtSql = " and wt.days >= " . $bDays . " and wt.days <= " . $eDays . " and wt.type = 0 ";
            } else {
                $bDays = DateUtil::strDateDiff($beginDate, $delivery['pregnancy_date']);
                $mDays = DateUtil::strDateDiff($endDate, $dueDate);
                $wtSql = " and ((wt.days >= {$bDays} and wt.type = 0) or (wt.days <= {$mDays} and wt.type = 1)) ";
            }
            $taskSql .= $wtSql . $group;

            $taskRes = $model->queryBySql($taskSql);                        //周期所有任务
            $taskArr = [];
            foreach ($taskRes as $row) {
                $key           = $row['type'] . '-' . $row['days'];
                $taskArr[$key] = $row['taskIds'];
            }

            $completeSql = "select {$field} from  t_pregnate_weekly_complete_task wt  
                            where wt.is_delete = 0 and wt.delivery_id = {$birthId}" . $wtSql . $group;
            $completeRes = $model->queryBySql($completeSql);
            $completeArr = [];
            foreach ($completeRes as $row) {
                $key               = $row['type'] . '-' . $row['days'];
                $completeArr[$key] = $row['taskIds'];
            }

            $result = [];
            $date   = $beginDate;
            while ($date <= $endDate) {
                if ($date >= $dueDate) {
                    $key = '1-' . (DateUtil::strDateDiff($date, $dueDate) + 1);
                } else {
                    $key = '0-' . (DateUtil::strDateDiff($date, $delivery['pregnancy_date']) + 1);
                }
                $flag = 0;                      //未完成
                if (isset($completeArr[$key])) {
                    $flag = 1;                  //部分完成
                    if (isset($taskArr[$key]) && $taskArr[$key] == $completeArr[$key]) $flag = 2;            //全部完成
                }
                $result[$date] = $flag;

                $date = date('Y-m-d', strtotime("+1 day", strtotime($date)));
            }

            return ['code' => 200, 'msg' => '', 'data' => $result];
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

        if ($days > 294) $days = 294;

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

        if ($days > 730) $days = 730;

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
                    task.cover, task.link, task.extend, task.label taskLabel, task.label_icon taskLabelIcon';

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


    private function fetchTaskJoin($id = 0, $unUserId = 0)
    {
        $model = new Weixin();

        $sql      = "select count(consumer_id) count from t_pregnate_weekly_complete_task 
                        where is_delete = 0 and task_id = {$id} group by consumer_id";
        $countRes = $model->queryBySql($sql);
        $count    = $countRes ? $countRes[0]['count'] : 0;

        $headImgCount = 4;
        $headImgSql   = "select u.head_img_url from t_pregnate_weekly_complete_task t
                        inner join t_wx_consumer_info c on c.id = t.consumer_id 
                        inner join t_wx_user_info u on u.id = c.user_id 
                        where t.is_delete = 0 and t.task_id = {$id} 
                        group by t.consumer_id limit " . $headImgCount;
        $headImgRes   = $model->queryBySql($headImgSql);
        if (count($headImgRes) < $headImgCount) {
            $diffCount = $headImgCount - count($headImgRes);
            $hiSql     = "select head_img_url from t_wx_user_info where id != {$unUserId} and head_img_url is not null";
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