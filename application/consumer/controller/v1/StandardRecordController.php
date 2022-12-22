<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/11/16 20:15
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\service\StandardRecordService;
use app\common\service\WeightService;
use app\doctor\repo\WxConsumerInfoRepo;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;

class StandardRecordController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 添加标准记录
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-11-25 13:42:30
     * @name time
     */
    public function standard(Request $request)
    {

        $userInfo = $request->userInfo;
        $param    = $request->post();

        if ( !isset($param['lifeList']) && !isset($param['sportList'])) {
            self::returnMsg(4400);
        }

        $birthId = !empty($param['deliveryId']) ? $param['deliveryId'] : '';
        if ( !is_numeric($birthId)) $birthId = $userInfo['birthId'];

        // 添加当前体重信息
        if ( !empty($param['nowWeight'])) {
            $consumer = WxConsumerInfoRepo::getConsumerBy($userInfo['id']);
            (new WeightService)->day($consumer, date('Y-m-d'), $param['nowWeight'], '', $birthId);
        }

        $endGestationalWeek = getGestationalWeek($userInfo['last_menstrual'], date('Y-m-d', time()));
        $uuid               = str_replace('-', '', uuid());

        StandardRecordService::standardRecord($param['lifeList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', NULL, 1, 2, $uuid, '', $birthId);

        StandardRecordService::standardRecord($param['sportList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', NULL, 2, 2, $uuid, $userInfo['group_label'], $birthId);

        self::returnMsg();
    }

    /**
     * 方法描述 获取是否添加标准记录
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-11-25 13:33:30
     */
    public function getStandardStatus(Request $request)
    {

        $userInfo = $request->userInfo;

        $weiXin = new Weixin();
        $res    = $weiXin->queryCommon('t_standard_record',
            ['consumer_id' => $userInfo['id'], 'delivery_id' => $userInfo['birthId'], 'is_delete' => 0], 'id');
        $flag   = empty($res) ? 0 : 1;

        self::returnMsg(200, ['standardFlag' => $flag]);
    }
}