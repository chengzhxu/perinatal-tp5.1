<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.chen@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/14 11:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\doctor\validate\WxBaseInterFaceValidate;
use app\utils\BaseUtil;
use app\utils\RemarkUtil;
use think\facade\Log;

/**
 * Class WxbaseinterfaceController
 *
 * @datetime    2019/8/02 10:28:30
 * @description : 微信jssdk接口
 * @package     app\doctor\controller\v1
 */
class WxbaseinterfaceController extends UserInfoController
{
    /**
     * 方法描述 获取微信JsSdk
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-08-15 15:06:30
     */
    public function jsSdk()
    {
        $data     = [
            'url'  => input('url'),
            'list' => input('list'),
        ];
        $checkOut = new WxBaseInterFaceValidate();
        if ( !$checkOut->scene('checkSign')->check($data)) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['checkErr' => $checkOut->getError()]);
            self::returnMsg(4400, [], $checkOut->getError());
        }

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['data' => $data]);

        $signPackage = BaseUtil::jsSdk($data['url'], $data['list'], NULL, 0);

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['return' => $signPackage]);

        self::returnMsg(200, $signPackage);
    }

}