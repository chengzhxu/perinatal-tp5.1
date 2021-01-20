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
use app\consumer\model\BloodSugarModel;
use app\doctor\model\AutoPushModel;
use app\doctor\model\VisitModel;
use app\doctor\validate\AutoPushValidate;
use app\utils\Constant;
use app\utils\RemarkUtil;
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

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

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
            $data['hospital_outpatient_id'] = $this->userInfo['relOutpatientId'];
            $param['autoId'] = $weiXin->insertCommon('t_auto_push', $data);
        }

        // 计算门诊患者的消息推送数据
        $addDay = $param['weekNum'] * 7 + $param['dayNum'];
        if ($addDay === 0) {
            self::returnMsg(4400, [], '请选择正确的日期');
        }

        $addDay -= 1;
        $autoPushModel = new AutoPushModel();
        $autoPushModel->saveAutoPushInfo($this->userInfo['relOutpatientId'], 1, $param['autoId'], Constant::AUTO_VISIT_TEMPLATE, $addDay);

        self::returnMsg();
    }

    /**
     * 方法描述 护球孕周自动推送配置列表
     *
     * @author   zhd
     * @date 2021-01-15 15:53:30
     * @name time
     * @param Request $request
     */
    public function getAutoPushList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $bloodSugarModel = new BloodSugarModel();
        $result = $bloodSugarModel->selectCommon('t_auto_push', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'id autoId, week_num weekNum, day_num dayNum, push_text pushText');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 开启/关闭自动推送
     *
     * @author   zhd
     * @date 2021-01-15 15:58:30
     * @name time
     * @param Request $request
     */
    public function openAutoPush(Request $request)
    {

        $open = $request->post('isOpen', '');

        if ($open === '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $count = $weiXin->countCommon('t_auto_rule', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0]);
        if ($count == 0) {
            $weiXin->insertCommon('t_auto_rule', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_open' => $open]);
        } else {
            $weiXin->updateCommon('t_auto_rule', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId']], ['is_open' => $open]);
        }

        $bloodSugarModel = new BloodSugarModel();
        $data = $bloodSugarModel->selectCommon('t_auto_push', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'id limitId');
        if (!empty($data)) {

            $weiXin->updateCommon('t_auto_push', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId']], ['is_open' => $open]);
            $limitList = array_column($data, 'limitId');
            $update = [
                ['visit_id', 'in', $limitList],
                ['temp_id', '=', Constant::AUTO_VISIT_TEMPLATE],
                ['user_type', '=', 1],
                ['is_delete', '=', 0],
            ];
            $weiXin->updateCommon('t_wx_pushnoticebatch', $update, ['op_status' => $open]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询自动推送开启状态
     *
     * @author   zhd
     * @date 2021-01-18 15:00:00
     * @name time
     * @param Request $request
     */
    public function getAutoOpenStatus(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $res = $weiXin->queryCommon('t_auto_rule', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'is_open isOpen');

        $isOpen = empty($res) ? 1 : $res['isOpen'];

        self::returnMsg(200, ['isOpen' => $isOpen]);
    }

    /**
     * 方法描述 删除自动推送配置
     *
     * @author   zhd
     * @date ${DATE} ${TIME}
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function delAutoPush(Request $request)
    {

        $autoId = $request->put('autoId', '');
        if ($autoId == '') {

            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_auto_push', ['id' => $autoId], ['is_delete' => 1]);

        $weiXin->updateCommon('t_wx_pushnoticebatch',
            [
                'temp_id' => Constant::AUTO_VISIT_TEMPLATE,
                'visit_id' => $autoId,
                'op_status' => 0,
                'user_type' => 1
            ], ['op_status' => 1]);

        self::returnMsg();
    }
}