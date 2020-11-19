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


use app\common\service\StandardRecordService;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;

class StandardRecordController
{

    use Send;
    use Checkout;

    public function standard(Request $request)
    {

        $userInfo = $request->userInfo;
        $param = $request->post();

        if (!isset($param['lifeList']) && !isset($param['sportList'])) {
            self::returnMsg(4400);
        }

        $endGestationalWeek = getGestationalWeek($userInfo['last_menstrual'], date('Y-m-d', time()));
        $uuid = uuid();

        StandardRecordService::standardRecord($param['lifeList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', null, 1, 2, $uuid);

        StandardRecordService::standardRecord($param['sportList'], $userInfo['id'], $endGestationalWeek == 'early' ? 'early' : 'middleLate', null, 2, 2, $uuid, $userInfo['group_abel']);

        self::returnMsg();
    }

}