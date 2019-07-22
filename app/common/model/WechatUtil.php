<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/6 14:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */
namespace app\common\model;

use think\Db;

class WechatUtil
{
    public function queryCommon($tablename,$where,$field)
    {
        $res = Db::name('config')
            ->name($tablename)
            ->where($where)
            ->field($field)
            ->find();
        return $res;
    }
}