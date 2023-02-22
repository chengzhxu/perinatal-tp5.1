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
            ->select();
    }

    public function findCurrentSchema($hospitalId, $consumerId, $birthId = NULL, $date = NULL)
    {
        if ( !$hospitalId || !$consumerId) return 0;

        if ( !$date) $date = date('Y-m-d');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $sql = "select schema_id from {$this->table} 
                where status = 0 and consumer_id = {$consumerId} and delivery_id = {$birthId} and hospital_id = {$hospitalId} 
                and (date >= '{$date}' or date <= '{$date}') order by create_time desc limit 1";

        $res = $this->query($sql);

        return $res ? $res[0]['schema_id'] : 0;
    }

    public function getConsumerVideoBySchema($schemaId = 0, $hospitalId, $consumerId, $birthId = NULL, $onlyVideo = FALSE)
    {
        if ( !$schemaId || !$hospitalId || !$consumerId) return [];

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $goStr = "";
        if ( !$onlyVideo) {
            $field = "c.video_id videoId, c.watch_duration watchDuration, c.is_finish isFinish, video.duration";
        } else {
            $field = "video.id videoId, video.title, video.desc, video.taboo, video.muscle_group muscleGroup, 
                video.equipment, video.guide, video.video_count videoCount, video.action_count actionCount, 
                video.action_time actionTime, video.video_url videoUrl, video.duration, video.cover, video.attribute";
            $goStr = " group by video.id order by video.sort desc";
        }

        $sql = "select {$field} from {$this->table} c 
                inner join t_pregnant_teach_video video on video.id = c.video_id 
                where c.status = 0 and c.consumer_id = {$consumerId} and c.delivery_id = {$birthId} 
                and c.hospital_id = {$hospitalId} and video.status = 1 and video.is_delete = 0 ";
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
                    video.title title, video.video_url videoUrl, video.duration, video.cover";

        return Db::name($this->table)->alias('c')
            ->join('t_pregnant_teach_video video', 'video.id = c.video_id')
            ->where($where)
            ->field($field)
            ->order('video.sort desc')
            ->select();
    }
}