<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * 医生个人中心
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/27 16:09
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


class MyController extends UserInfoController
{

    public function getDoctorUserInfo()
    {
        /** 检查用户当前状态 */
        $this->checkStatus($this->userInfo['verify_status']);
        $res = model('MyModel')->selectUserInfo($this->userInfo['id']);

        return self::returnMsg(200, $res);
    }

}