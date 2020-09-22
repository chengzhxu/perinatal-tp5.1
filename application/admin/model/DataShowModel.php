<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/14 13:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\admin\model;


use think\Db;

class DataShowModel
{

    public function getDataShow($map, $page, $pageSize, $order = '')
    {
        return Db::name('v_weichan_yingyang')
            ->where($map)
            ->order($order)
            ->paginate($pageSize, false, ['page' => $page]);
    }

    public function getDatePoor($where)
    {
        return Db::name('t_log_data_record')
            ->where($where)
            ->select();
    }
}