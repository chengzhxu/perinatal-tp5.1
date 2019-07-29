<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/22 14:44
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\utils\Checkout;
use app\utils\Send;

class UserInfoController
{
    use Send;
    use Checkout;
    public $userInfo = array();

    public function __construct()
    {
        if (isset($_SERVER['HTTP_OPENID'])) {
            $userInfo = model('Weixin')->selectDocInfo($_SERVER['HTTP_OPENID']);
            if (empty($userInfo)) {
                self::errorDie(4409);
            }
            $this->userInfo = $userInfo[0];
            if ($this->userInfo['subscribe_status'] != 1) {
                self::errorDie(4410);
            }
        } else {
            self::errorDie(4400);
        }
    }
}