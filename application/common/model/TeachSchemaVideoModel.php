<?php

namespace app\common\model;

use think\Db;
use think\Model;

class TeachSchemaVideoModel extends Model
{
    protected $table = 't_pregnant_teach_schema_video';

    public function fetchVideoSchema()
    {
        $sql = "select schema_id, GROUP_CONCAT(video_id ORDER BY video_id) video_id from t_pregnant_teach_schema_video 
                where is_delete = 0 group by schema_id ";

        $res = Db::table($this->table)->query($sql);

        $result = [];
        foreach ($res as $r) {
            $result[$r['video_id']] = $r['schema_id'];
        }

        return $result;
    }
}