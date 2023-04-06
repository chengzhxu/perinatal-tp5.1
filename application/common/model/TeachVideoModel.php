<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachVideoModel extends Model
{
    protected $table = 't_pregnant_teach_video';

    public function fetchVideoList(array $where = [], $field = '*')
    {
        $where['is_delete'] = 0;
        $where['status']    = 1;

        return Db::name($this->table)
            ->where($where)
            ->field($field)
            ->order('sort desc, id desc')
            ->select();
    }

    /**
     * 获取 schema 下的 video
     */
    public function fetchVideoBySchema($schemaId = 0, $field = '')
    {
        if ( !$schemaId) return [];

        if ( !$field) {
            $field = "video.id videoId, video.title, video.desc, video.taboo, video.muscle_group muscleGroup, 
                video.equipment, video.guide, video.video_count videoCount, video.action_count actionCount, 
                video.action_time actionTime, video.video_url videoUrl, video.duration, video.cover, video.attribute";
        }

        $sql = "select {$field} from t_pregnant_teach_video video 
                inner join t_pregnant_teach_schema_video sv on sv.video_id = video.id 
                where video.status = 1 and video.is_delete = 0 and sv.is_delete = 0 and sv.schema_id = {$schemaId} 
                order by sv.sort desc, video.sort desc, video.id";

        return $this->query($sql);
    }
}