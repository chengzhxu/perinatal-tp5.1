<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/10 13:52
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class ClientModel
{

    /**
     * 方法描述
     *
     * @author   zhd
     * @date 2020-09-10 13::52:30
     * @param
     * @name time
     */
    public function getManagementEd()
    {

        return Db::name('t_wx_consumer_info')
            ->where('TIMESTAMPDIFF(WEEK,last_menstrual,DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),\'%Y-%m-%d\')) > 42')
            ->count();
    }

}