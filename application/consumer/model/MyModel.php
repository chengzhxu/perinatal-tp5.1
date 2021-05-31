<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/31 13:42
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\model;


use think\Db;

class MyModel
{

    public function getSignStatus($consumerId)
    {
        return Db::table('t_sign_center')
            ->where(
                [
                    'consumer_id' => $consumerId,
                    'is_sign' => 0,
                    'is_delete' => 0
                ]
            )
            ->field('sign_type signType, is_sign isSign')
            ->group('consumer_id, sign_type')
            ->select();
    }

}