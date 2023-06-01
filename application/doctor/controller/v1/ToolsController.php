<?php

namespace app\doctor\controller\v1;

use app\common\logic\wechat\WechatUtilNew;
use app\common\model\Weixin;
use app\doctor\model\InterventionModel;
use app\utils\BaseUtil;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\Send;
use think\facade\Cache;
use think\facade\Log;
use think\Request;

class ToolsController
{
    use Send;
    use Checkout;

    public function asyncVisitGroup(Request $request)
    {
        $openids      = $request->post('openids');
        $doctorName   = $request->post('doctorName');
        $hospitalName = $request->post('hospitalName');

        $model = new Weixin();
        $date  = date('Y-m-d');

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . $openids, 'log');

        $sendWhere = ['send_date' => $date];
        $sendCount = $model->countCommon('t_group_visit_record', $sendWhere);
        //基于公众号每日模板消息限额（100000次），留出余额供其他场景使用
        if ($sendCount > 90000) exit;

        $vsContent = Constant::VISIT_GROUP_TEMPLATE_CONTENT;

        $intervention = new InterventionModel();
        $res          = $intervention->queryDict(Constant::WX_TEMPLATE, Constant::VISIT_GROUP_TEMPLATE);
        if ($res && $openids) {
            $template      = $res['item_value'];
            $templateArray = json_decode($template, TRUE);

            $sendArray = [
                'keyword1' => $doctorName,
                'keyword2' => $hospitalName,
                'keyword3' => date('Y-m-d H:i'),
                'remark'   => $vsContent
            ];
            foreach ($sendArray as $key => $value) {
                $templateArray[$key] = str_replace('{' . $key . '}', $value, $templateArray[$key]);
            }

            $postData = [];
            foreach ($templateArray as $key => $value) {
                $postData[$key]['value'] = $value;
                if (isset($customColorArr[$key])) {
                    $postData[$key]['color'] = $customColorArr[$key];
                } else {
                    $postData[$key]['color'] = isset($rawDataArr['color']) ? $templateArray['color'] : '';
                }
            }

            $sendOpenids = Cache::store('redis')->get(sprintf(Constant::VISIT_GROUP_SEND_OPENID, $date), '');

            //获取当日已发送的用户（每天每个用户只接收一条推送）
            $openidArr     = explode(',', $openids);
            $sendOpenidArr = $sendOpenids ? explode(',', $sendOpenids) : [];
            foreach ($openidArr as $key => $openid) {
                if (in_array($openid, $sendOpenidArr)) unset($openidArr[$key]);
            }
            if ($sendOpenidArr) {
                $newSendOpenids = $sendOpenids . ',' . implode(',', $openidArr);
            } else {
                $newSendOpenids = implode(',', $openidArr);
            }

            if ($openidArr) {
                Cache::store('redis')->set(
                    sprintf(Constant::VISIT_GROUP_SEND_OPENID, $date),
                    $newSendOpenids,
                    60 * 60 * 24
                );

                $wechatConfig = $model->queryCommon(
                    't_wx_config',
                    ['wechat_code' => 'perinatal_consumer', 'is_delete' => 0],
                    '*'
                );

                BaseUtil::massConsumerTemplateMsg($res['item_value1'], $openidArr, $wechatConfig, $postData, $res['item_value2']);
            }
        }

        exit;
    }

    public function getVoice(Request $request)
    {
        $serverId = $request->param('serverId', 0);

        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";serverId:" . $serverId, 'log');

        $mediaUrl = (new WechatUtilNew())->uploadVoice($serverId);

        if ($mediaUrl) {
            self::returnMsg(200, ['mediaUrl' => $mediaUrl]);
        }

        self::returnMsg(4400, [], '操作失败，请联系管理员');
    }
}