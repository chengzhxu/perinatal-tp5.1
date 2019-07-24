<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/10 14:05
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\v1\model;


use think\Db;

class Verify
{
    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-10 14:10:30
     * @param    * @param $ip
     * @param $starttime
     * @param $endtime
     * @name  time
     * @param $ip
     * @param $starttime
     * @param $endtime
     * @return mixed
     */
    public function checkOpenid($openid,$starttime,$endtime){
        $res = Db::name('config')
                ->name('t_check_sign')
                ->where('openid',':openid')
                ->where('create_time',':starttime')
                ->where('create_time',':endtime')
                ->bind(['openid' => $openid,'starttime' => $starttime,'endtime' => $endtime])
                ->count();

        return $res;
    }

}