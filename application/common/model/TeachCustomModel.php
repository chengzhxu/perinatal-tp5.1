<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachCustomModel extends Model
{
    protected $table = 't_pregnant_teach_consumer_custom';

    public function item($where, $field = '*')
    {
        if ( !$where) return [];

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->find();
    }

    public function lists($where, $field = '*')
    {
        if ( !$where) return [];

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('date')
            ->select();
    }

    public function findCurrentSchema($hospitalId, $consumerId, $birthId = NULL, $date = NULL)
    {
        if ( !$hospitalId || !$consumerId) return 0;

        if ( !$date) $date = date('Y-m-d');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $sql  = "select schema_id, MAX(date) maxDate, MIN(date) minDate from {$this->table} 
                where status = 0 and consumer_id = {$consumerId} and delivery_id = {$birthId} and hospital_id = {$hospitalId} 
                and (date >= '{$date}' or date <= '{$date}') order by create_time desc limit 1";
        $res  = $this->query($sql);
        $flag = 0;
        if ( $res && $date <= $res[0]['maxDate'] && $date >= $res[0]['minDate']) $flag = $res[0]['schema_id'];

        if ( !$flag && $date == date('Y-m-d')) {
            $where = [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'hospital_id' => $hospitalId
            ];
            $this->where($where)->update(['status' => 1]);
        }

        return $flag;
    }

    public function getConsumerVideoBySchema($schemaId = 0, $hospitalId, $consumerId, $birthId = NULL, $onlyVideo = FALSE, $date = NULL)
    {
        if ( !$schemaId || !$hospitalId || !$consumerId) return [];

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if ( !$date) $date = date('Y-m-d');

        $filterWhere = "";
        if ( !$onlyVideo) {
            $field = "c.video_id videoId, c.watch_duration watchDuration, c.is_finish isFinish, video.duration, video.cover";
            $goStr = " order by video.sort desc, video.id";
        } else {
            $field       = "video.id videoId, video.title, video.desc, video.taboo, video.muscle_group muscleGroup, 
                video.equipment, video.guide, video.video_count videoCount, video.action_count actionCount, 
                video.action_time actionTime, video.video_url videoUrl, video.duration, video.cover, video.attribute,
                c.watch_duration watchDuration, c.is_finish isFinish";
            $goStr       = " group by video.id order by video.sort desc, video.id";
            $filterWhere = " and c.date = '{$date}' ";
        }

        $sql = "select {$field} from {$this->table} c 
                inner join t_pregnant_teach_video video on video.id = c.video_id 
                where c.schema_id = {$schemaId} and c.status = 0 and c.consumer_id = {$consumerId} and c.delivery_id = {$birthId} 
                and c.hospital_id = {$hospitalId} and video.status = 1 and video.is_delete = 0 ";
        if ($filterWhere) $sql .= $filterWhere;
        if ($goStr) $sql .= $goStr;

        return $this->query($sql);
    }


    /**
     * 获取用户指定日期的视频信息
     */
    public function getConsumerVideoByDate($hospitalId, $consumerId, $birthId = NULL, $date = NULL)
    {
        if ( !$hospitalId || !$consumerId) return [];

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if ( !$date) $date = date('Y-m-d');

        $where = [
            'c.status'        => 0,
            'c.consumer_id'   => $consumerId,
            'c.delivery_id'   => $birthId,
            'c.hospital_id'   => $hospitalId,
            'c.date'          => $date,
            'video.status'    => 1,
            'video.is_delete' => 0
        ];
        $field = "c.video_id videoId, c.watch_duration watchDuration, c.is_finish isFinish, c.schema_id schemaId, 
                    video.title title, video.video_url videoUrl, video.duration, video.cover, video.equipment,
                    video.desc, video.taboo, video.muscle_group muscleGroup, video.guide, video.video_count videoCount,
                    video.action_count actionCount, video.action_time actionTime";

        return Db::name($this->table)->alias('c')
            ->join('t_pregnant_teach_video video', 'video.id = c.video_id')
            ->where($where)
            ->field($field)
            ->order('video.sort desc, video.id')
            ->select();
    }

    /**
     * 获取已完成的课程信息
     */
    public function getWatchedSchema($hospitalId, $consumerId, $birthId = NULL)
    {
        if ( !$hospitalId || !$consumerId) return [];

        if ( !is_numeric($birthId)) findConsumerLastDeliveryId($consumerId);

        $where       = [
            'c.consumer_id' => $consumerId,
            'c.delivery_id' => $birthId,
            'c.hospital_id' => $hospitalId,
        ];
        $field       = "c.schema_id schemaId, s.title, s.cover, s.desc, s.label, s.period_type periodType, 
                    s.period_val periodVal, s.frequency, s.group, s.count, s.gap_time gapTime, c.is_finish isFinish,
                    c.date, c.batch, c.video_id videoId, c.watch_duration watchDuration, v.duration, v.cover";
        $watchedList = Db::name($this->table)->alias('c')
            ->join('t_pregnant_teach_schema s', 's.id = c.schema_id')
            ->join('t_pregnant_teach_video v', 'v.id = c.video_id')
            ->where($where)
            ->field($field)
//            ->group('c.batch')
            ->order('c.id desc, v.sort')
            ->select();

//        $videoIdArr           = array_column($watchedList, 'videoId');

//        if ( !$videoIdArr) return [];
//
//        $coverArr  = [];
//        $coverList = Db::name('t_pregnant_teach_video')->whereIn('id', $videoIdArr)->field('id, cover')->select();
//        foreach ($coverList as $c) {
//            $coverArr[$c['id']] = $c['cover'];
//        }
//
//        foreach ($watchedList as &$row) {
//            if (empty($row['cover']) && !empty($coverArr[$row['videoId']])) $row['cover'] = $coverArr[$row['videoId']];
//
//            unset($row['videoId']);
//        }

        return $watchedList;
    }

    /**
     * 获取课程下的视频
     */
    public function getVideoBySchemaBatch($schemaId, $consumerId, $batch = 0, $birthId = NULL)
    {
        if ( !$schemaId || !$consumerId) return [];

        if ( !is_numeric($birthId)) findConsumerLastDeliveryId($consumerId);

        $where = [
            'c.consumer_id' => $consumerId,
            'c.delivery_id' => $birthId,
            'c.schema_id'   => $schemaId,
            'c.batch'       => $batch,
//            'c.is_finish'   => 1,
            'v.status'      => 1,
            'v.is_delete'   => 0
        ];

        $field = "c.video_id videoId, sum(c.watch_duration) watchDuration, c.status,v.title title, v.taboo, v.desc,
                    v.muscle_group muscleGroup, v.video_url videoUrl, sum(v.duration) duration, v.cover, v.equipment,
                    v.guide, v.video_count videoCount, v.action_count actionCount, v.action_time actionTime, 
                    GROUP_CONCAT(DISTINCT c.date ) customDate";

        return Db::name($this->table)->alias('c')
            ->join('t_pregnant_teach_video v', 'v.id = c.video_id')
            ->where($where)
            ->field($field)
            ->group('v.id')
            ->order('v.sort desc')
            ->select();
    }
}