<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/12 15:45
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\Weixin;
use app\doctor\validate\AutoPushValidate;
use think\Request;

class AutoPushController extends UserInfoController
{

    /**
     * 方法描述 保存自动退送信息
     *
     * @author   zhd
     * @date 2021-01-12 15:49:30
     * @param Request $request
     * @name time
     */
    public function operationAutoPushRole(Request $request)
    {

        $param = $request->post();

        $autoPushValidate = new AutoPushValidate();
        // 校验 不合法添加信息
        if (!$autoPushValidate->scene('insertAutoPushRole')->check($param)) {

            self::returnMsg(4400, [], $autoPushValidate->getError());
        }

        $data = [
            'week_num' => $param['weekNum'],
            'day_num' => $param['dayNum'],
            'push_text' => $param['pushText']
        ];

        $weiXin = new Weixin();
        if (isset($param['autoId']) && $param['autoId'] != null) {
            $weiXin->updateCommon('t_auto_push', ['id' => $param['autoId']], $data);
        } else {
            $weiXin->insertCommon('t_auto_push', $data);
        }

        // 计算门诊患者的消息推送数据


        self::returnMsg();
    }

}