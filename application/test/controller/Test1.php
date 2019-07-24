<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    Test1.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/22 11:05
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\controller;


use think\Db;

class Test1
{

    /**
     * 方法描述
     *
     * @return string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/22 14:10
     */
    public function getName() {

        $res = Db::name('config')
            ->name("t_wx_doctor_info")
            ->where('id',1)
            ->find();

        return json($res);
    }

}