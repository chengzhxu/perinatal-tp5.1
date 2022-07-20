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


use app\admin\model\HospitalModel;
use app\common\logic\redis\RedisManager;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\Send;
use think\facade\Cache;
use think\facade\Log;

class UserInfoController
{
    use Send;
    use Checkout;
    public $userInfo = array();

    public function __construct()
    {
        if (request()->isOptions()) {
            self::returnMsg();
        }
        if (isset($_SERVER['HTTP_TOKEN'])) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['HTTP_TOKEN' => $_SERVER['HTTP_TOKEN']]);
            $openid = Cache::store('redis')->get(sprintf(Constant::REDIS_DOCTOR_TOKEN, $_SERVER['HTTP_TOKEN']));
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['OPENID' => $openid]);
            if ($openid != false) {
                $userInfo = model('Weixin')->selectDocInfo($openid);
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['USERINFO' => $userInfo]);
                if (empty($userInfo)) {
                    self::returnMsg(4409);
                }
                $this->userInfo = $userInfo[0];
                if ($this->userInfo['subscribe_status'] != 1) {
                    self::returnMsg(9999);
                }
                if ($this->userInfo['hospitalVersionType'] == HospitalModel::VERSION_TYPE_CLOSE) {      //服务关闭
                    self::returnMsg(10000);
                }
            } else {
                self::returnMsg(9999);
            }
        } else {
            self::returnMsg(4400);
        }
    }
}