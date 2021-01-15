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
use app\doctor\model\AutoPushModel;
use app\doctor\model\VisitModel;
use app\doctor\validate\AutoPushValidate;
use app\utils\Constant;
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

            // 删除推送时间记录
            $weiXin->updateCommon('t_wx_pushnoticebatch',
                [
                    'visit_id' => $param['autoId'],
                    'temp_id' => Constant::AUTO_VISIT_TEMPLATE,
                    'is_delete' => 0,
                    'op_status' => 0,
                ],
                [
                    'op_status' => 1,
                ]
            );
        } else {
            $param['autoId'] = $weiXin->insertCommon('t_auto_push', $data);
        }

        // 计算门诊患者的消息推送数据
        $addDay = $param['weekNum'] * 7 + $param['dayNum'];
        $autoPushModel = new AutoPushModel();
        $autoPushModel->saveAutoPushInfo($this->userInfo['relOutpatientId'], 1, $param['autoId'], Constant::AUTO_VISIT_TEMPLATE, $addDay);

        self::returnMsg();
    }

}