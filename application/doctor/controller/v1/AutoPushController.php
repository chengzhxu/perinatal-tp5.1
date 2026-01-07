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
     * @param Request $request
     * @name time
     * @author   zhd
     * @date 2021-01-12 15:49:30
     */
    public function operationAutoPushRole(Request $request)
    {

        $param = $request->post();

        $autoPushValidate = new AutoPushValidate();
        // 校验 不合法添加信息
        if ( !$autoPushValidate->scene('insertAutoPushRole')->check($param)) {

            self::returnMsg(4400, [], $autoPushValidate->getError());
        }

        $groupLabel = !empty($param['groupLabel']) ? $param['groupLabel'] : '';
        $data       = [
            'week_num'    => $param['weekNum'],
            'day_num'     => $param['dayNum'],
            'push_text'   => $param['pushText'],
            'group_label' => $groupLabel
        ];

        $weiXin = new Weixin();
        if (isset($param['autoId']) && $param['autoId'] != NULL) {
            $item = $weiXin->queryCommon('t_auto_push', ['id' => $param['autoId']], 'is_open');
            if ( !$item) self::returnMsg(4400, [], '未找到对应的数据');
            if ($item['is_open'] == 1 && $groupLabel) {
                $cWhere = [
                    ['group_label', '=', $groupLabel],
                    ['hospital_outpatient_id', '=', $this->userInfo['relOutpatientId']],
                    ['id', '<>', $param['autoId']],
                    ['is_open', '=', 1],
                    ['is_delete', '=', 0],
                    ['week_num', '=', $param['weekNum']],
                    ['day_num', '=', $param['dayNum']]
                ];
                $row    = $weiXin->queryCommon('t_auto_push', $cWhere, 'id');
                if ($row) self::returnMsg(4400, [], '此分组已使用其他宣教信息，保存前请先将其关闭');
            }

            $weiXin->updateCommon('t_auto_push', ['id' => $param['autoId']], $data);

            // 删除推送时间记录
            $weiXin->updateCommon('t_wx_pushnoticebatch',
                [
                    'visit_id'  => $param['autoId'],
                    'temp_id'   => Constant::AUTO_VISIT_TEMPLATE,
                    'is_delete' => 0,
                    'op_status' => 0,
                ],
                [
                    'op_status' => 1,
                ]
            );
        } else {
            $data['hospital_outpatient_id'] = $this->userInfo['relOutpatientId'];
            $param['autoId']                = $weiXin->insertCommon('t_auto_push', $data);
        }

        // 计算门诊患者的消息推送数据
        $addDay = $param['weekNum'] * 7 + $param['dayNum'];
        if ($addDay === 0) {
            self::returnMsg(4400, [], '请选择正确的日期');
        }

        $addDay        -= 1;
        $autoPushModel = new AutoPushModel();
        $autoPushModel->saveAutoPushInfo($this->userInfo['relOutpatientId'], 1, $param['autoId'], Constant::AUTO_VISIT_TEMPLATE, $addDay, $groupLabel);

        self::returnMsg(200, ['id' => $param['autoId']]);
    }

    /**
     * 方法描述 护球孕周自动推送配置列表
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-01-15 15:53:30
     * @name time
     */
    public function getAutoPushList(Request $request)
    {
        $groupLabel = $request->get('groupLabel', '');
        $status     = $request->get('isOpen', NULL);
        $week       = $request->get('week', NULL);
        $page       = $request->get('page', 1);
        $pageSize   = $request->get('pageSize', 20);

        $where = [
            'hospital_outpatient_id' => $this->userInfo['relOutpatientId'],
            'is_delete'              => 0
        ];
        if ($groupLabel) $where['group_label'] = $groupLabel;
        if (is_numeric($status)) $where['is_open'] = $status;
        if (is_numeric($week)) $where['week_num'] = $week;

        $filed  = 'id autoId, week_num weekNum, day_num dayNum, push_text pushText, group_label groupLabel, is_open isOpen';
        $result = (new Weixin())->selectCommon('t_auto_push', $where, $filed, $page, $pageSize, 'is_open desc, id desc');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 开启/关闭自动推送
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-01-15 15:58:30
     * @name time
     */
    public function openAutoPush(Request $request)
    {

        $status = $request->post('isOpen', 0);
        $id     = $request->post('autoId', 0);

        if ( !$id) self::returnMsg(4400, [], '模板ID不能为空');

        $table = 't_auto_push';
        $model = new Weixin();
        if ($status == 0) {
            $model->updateCommon($table, ['id' => $id], ['is_open' => $status]);
        } else {
            $template = $model->queryCommon($table, ['id' => $id], 'hospital_outpatient_id, group_label, week_num, day_num');
            if ( !$template) self::returnMsg(4400, [], '模板获取失败');

            //判断该门诊下是否有开启相同分组的模板信息
            $cWhere = [
                ['group_label', '=', $template['group_label']],
                ['hospital_outpatient_id', '=', $template['hospital_outpatient_id']],
                ['id', '<>', $id],
                ['is_open', '=', 1],
                ['is_delete', '=', 0],
                ['week_num', '=', $template['week_num']],
                ['day_num', '=', $template['day_num']]
            ];
            $row    = $model->queryCommon($table, $cWhere, 'id');
            if ($row) self::returnMsg(831001, [], '此分组已使用其他宣教信息，开启前请先将其关闭');

            $model->updateCommon($table, ['id' => $id], ['is_open' => 1]);
        }

        self::returnMsg();
    }

    /**
     * 获取指定模板消息内容
     */
    public function findAutoPush(Request $request)
    {
        $id = $request->get('id', 0);

        if ( !$id) self::returnMsg(4400, [], '模板ID不能为空');

        $field = 'id autoId, week_num weekNum, day_num dayNum, push_text pushText, group_label groupLabel';
        $item  = (new Weixin())->queryCommon('t_auto_push', ['id' => $id], $field);

        self::returnMsg(200, $item);
    }

    /**
     * 方法描述 查询自动推送开启状态
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-01-18 15:00:00
     * @name time
     */
    public function getAutoOpenStatus(Request $request)
    {
        $weiXin = new Weixin();
        $res    = $weiXin->queryCommon('t_auto_rule', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'is_open isOpen');

        $isOpen = empty($res) ? 1 : $res['isOpen'];

        self::returnMsg(200, ['isOpen' => $isOpen]);
    }

    /**
     * 方法描述 删除自动推送配置
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date ${DATE} ${TIME}
     */
    public function delAutoPush(Request $request)
    {

        $autoId = $request->put('autoId', '');
        if ($autoId == '') {

            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_auto_push', ['id' => $autoId], ['is_delete' => 1]);

        $weiXin->updateCommon('t_wx_pushnoticebatch',
            [
                'temp_id'   => Constant::AUTO_VISIT_TEMPLATE,
                'visit_id'  => $autoId,
                'op_status' => 0,
                'user_type' => 1
            ], ['op_status' => 1]);

        self::returnMsg();
    }
}