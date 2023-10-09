<?php

namespace app\doctor\service;

use app\common\model\Weixin;

class DeviceService
{
    public function glucometerDataSync($userId, $dataList) {

        if (empty($userId) || empty($dataList)) {
            return ['code' => 4400, 'msg' => '参数不能为空' ];
        }

        $weiXin = new Weixin();
        $row = $weiXin->queryCommon('t_device_bind_list',
            ['device_id' => $userId, 'is_delete' => 0, 'type' => 'glucometer'],'id');
        if (empty($row)) {
            return ['code' => 4400, 'msg' => '用户或设备不存在' ];
        }



        $sql = "INSERT INTO `t_glucometer_record` (`uuid`, `value`, `record_time`) VALUES  
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `record_time` = VALUES(`record_time`);";

        $res = $weiXin->queryBySql($sql);

//        INSERT INTO `users` (`id`, `name`, `email`) VALUES (1, 'John Doe', 'john@example.com')
//ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `email` = VALUES(`email`);

//        INSERT INTO student (id, name, age)
//VALUES (1, 'Tom', 28),
//       (2, 'Jack', 25),
//       (3, 'Lucy', 26);
        return ['code' => 200, 'msg' => '' ];
    }
}