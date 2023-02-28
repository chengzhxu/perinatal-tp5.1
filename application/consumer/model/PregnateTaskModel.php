<?php

namespace app\consumer\model;

class PregnateTaskModel
{
    /**
     * 孕育日历 - 任务
     */

    protected $table = 't_pregnate_task';

    //任务类型
    const TASK_TYPE_TEXT = 0;               //文本
    const TASK_TYPE_IMG = 1;                //图片
    const TASK_TYPE_VIDEO = 2;              //视频
    const TASK_TYPE_WEB = 3;                //WEB
    const TASK_TYPE_MINI_PROGRAM = 4;       //小程序
    const TASK_TYPE_MINI_COLOR = 9;       //色块


    public static function fetchTaskType($type = 0)
    {
        $typeList = [
            self::TASK_TYPE_TEXT         => '文本',
            self::TASK_TYPE_IMG          => '图片',
            self::TASK_TYPE_VIDEO        => '视频',
            self::TASK_TYPE_WEB          => 'WEB',
            self::TASK_TYPE_MINI_PROGRAM => '小程序',
            self::TASK_TYPE_MINI_COLOR   => '色块',
        ];

        if (isset($typeList[$type])) return $typeList[$type];

        return '';
    }
}