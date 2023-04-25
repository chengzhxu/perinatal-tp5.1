<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      kirito <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/07/19 19:41
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 * @desc        公众号开发者模式的服务器配置入口文件
 */

namespace app\doctor\controller\v1;

use app\admin\model\DocInfoModel;
use app\common\logic\wechat\WechatUtilNew;
use think\Db;
use think\Facade\Log;

class WeixinController
{
    public $wechat_config;
    public $textTpl;

    public function __construct($wechat_code = 'perinatal')
    {
        //获取微信配置信息
        $this->wechat_config =
            model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => $wechat_code, 'is_delete' => 0], '*');
        $this->textTpl = "<xml>
                    <ToUserName><![CDATA[%s]]></ToUserName>
                    <FromUserName><![CDATA[%s]]></FromUserName>
                    <CreateTime>%s</CreateTime>
                    <MsgType><![CDATA[%s]]></MsgType>
                    <Content><![CDATA[%s]]></Content>
                    <FuncFlag>0</FuncFlag>
                    </xml>";
    }

    /*
     * 入口函数
     * */
    public function index()
    {
        if (isset($_GET['echostr'])) {
            $this->valid();
        } else {
            $this->responseMsg();
        }
    }

    /*
     * 验证函数
     * */
    public function valid()
    {
        $echoStr = $_GET["echostr"];
        if ($this->checkSignature()) {
            header('content-type:text');
            echo $echoStr;
            exit;
        }
    }

    /*
     * 验签函数
     * */
    public function checkSignature()
    {
        $signature = $_GET["signature"];
        $timestamp = $_GET["timestamp"];
        $nonce = $_GET["nonce"];
        $token = $this->wechat_config['w_token'];
        $tmpArr = [$token, $timestamp, $nonce];
        sort($tmpArr, SORT_STRING);
        $tmpStr = implode($tmpArr);
        $tmpStr = sha1($tmpStr);
        if ($tmpStr == $signature) {
            return true;
        } else {
            return false;
        }
    }

    /*
     * 响应函数
     * */
    public function responseMsg()
    {
        $postStr = file_get_contents("php://input");
        if (!empty($postStr)) {

            $postObj = simplexml_load_string($postStr, 'SimpleXMLElement', LIBXML_NOCDATA);

            //1.记录日志
            //http_log($postObj, __METHOD__, __LINE__); // 记录日志
            $logRes = $this->sendRecord((string)$postObj->FromUserName, $postStr);
            if ($logRes == 0 || $logRes == 9) {  // 数据库存在日志，就不允许重复发送消息
                echo "";

                return '';
            }


            $RX_TYPE = trim($postObj->MsgType);
            switch ($RX_TYPE) {
                /*case "text":
                case "image":
                case "voice":
                case "video":
                case "shortvideo":
                case "location":
                case "link":
                    $resultStr = $this->handleText($postObj);
                    break;*/
                case "event":
                    $resultStr = $this->handleEvent($postObj);
                    break;
                default:
                    //$resultStr = "Unknow msg type: ".$RX_TYPE;
                    $resultStr = '';
                    break;
            }
            echo $resultStr; // 回复给微信推送
            exit;
        } else {
            echo "";
            exit;
        }
    }

    /*
     * 微信文本消息处理函数
     * */
    public function handleText($postObj)
    {
        $fromUsername = $postObj->FromUserName;
        $toUsername = $postObj->ToUserName;
        $keyword = trim($postObj->Content);
        $time = time();
        if (!empty($keyword)) {
            $msgType = "text";
            $contentStr = "谢谢你长这么好看还关注我(∩_∩)";
            $resultStr = sprintf($this->textTpl, $fromUsername, $toUsername, $time, $msgType, $contentStr);
            echo $resultStr;
            //return 'SUCCESS';
        } else {
            //echo "请输入...";
            $msgType = "text";
            $contentStr = "谢谢你长这么好看还关注我(∩_∩)lll";
            $resultStr = sprintf($this->textTpl, $fromUsername, $toUsername, $time, $msgType, $contentStr);
            return $resultStr;
        }
    }

    /*
     * 微信事件消息处理函数
     * */
    public function handleEvent($object)
    {
        $contentStr = ""; // 待回复信息
        $toUsername = $object->ToUserName;
        $openid = (string)$object->FromUserName; // 事件发送者openid
        $createTime = (int)$object->CreateTime; // 事件消息创建时间

        switch ($object->Event) { // 事件类型
            case "subscribe": // 关注事件
                if ($object->EventKey) { // 场景值
                    $sceneValue = (string)$object->EventKey;
                } else {
                    $sceneValue = '';
                }

                $userInfo = $this->getUserInfo($openid); // 从公众号获取用户信息
                trace(123123);
                trace($userInfo);
                $this->insertAttentionLog($openid, 1, 1, $sceneValue, $userInfo['subscribe_scene']); // 记录attentionlog
                $this->operateUserInfo($userInfo); // 用户信息入库

                // TODO 场景值待处理
                $docInfo = model('Weixin')->selectDocInfo($openid);
                if ($sceneValue != '') {
                    $sceneArray = explode('_', $sceneValue);
                    $source_type = $sceneArray[1] == 'hospital' ? 1 : 2;
                    $this->insertAttention($sceneArray[2], $source_type, $docInfo[0]['id'], 1);
                } else {
                    /** -1表示来源为空 */
                    $this->insertAttention(-1, 0, $docInfo[0]['id'], 1);
                }

                // 组装查询参数
                $txtParams = [
                    'wechat_code'  => 1, // 微信事件类型，1=关注
                    'wechat_event' => 1, //1:关注 2:扫码
                ];
                $contentStr = $this->querySendMsg($openid, $txtParams); // 查询待回复的文本信息
                if ($contentStr == null) {
                    $contentStr = '欢迎关注!!';
                }
                //$contentStr = '欢迎关注 -- 张厚德';
                break;
            case "SCAN": // 带参二维码扫描事件
                if ($object->EventKey) { // 场景值
                    $sceneValue = (string)$object->EventKey;
                } else {
                    $sceneValue = '';
                }
                // TODO 场景值待处理
                $docInfo = model('Weixin')->selectDocInfo($openid);
                trace($docInfo);
                if ($sceneValue != '') {
                    $sceneArray = explode('_', $sceneValue);
                    $source_type = $sceneArray[0] == 'hospital' ? 1 : 2;
                    $this->insertAttention($sceneArray[1], $source_type, $docInfo[0]['id'], 1);
                } else {
                    /** -1表示来源为空 */
                    $this->insertAttention(-1, 0, $docInfo[0]['id'], 1);
                }

                $this->insertAttentionLog($openid, 1, 3, $sceneValue); // 记录attentionlog
                // 组装查询参数
                $txtParams = [
                    'wechat_code'  => 1, // 微信事件类型，1=关注
                    'wechat_event' => 3, //1:关注 2:扫码
                ];
                $contentStr = $this->querySendMsg($openid, $txtParams); // 查询待回复的文本信息
                if ($contentStr == null) {
                    $contentStr = '感谢扫描!!';
                }
                break;
            case "unsubscribe": // 取关事件
                $this->insertAttentionLog($openid, 1, 2, ''); // 记录attentionlog
                $this->operateUserInfo(['openid' => $openid, 'unsubscribe_time' => $createTime], 1);
                break;
            default:
                //$contentStr = (string)$object->Event;
                break;
        }
        echo sprintf($this->textTpl, $openid, $toUsername, time(), 'text', $contentStr);
    }

    /*
     * 获取公众号用户的基本信息
     * */
    public function getUserInfo($openid)
    {

        $obj = new WechatUtilNew($this->wechat_config);
        $userInfo = $obj->getFanInfo($openid);
        //http_log($userInfo, __METHOD__, __LINE__);

        return $userInfo;
    }

    /*
     * 获取数据库用户的基本信息
     * */
    public function getUserInfoFromDB($openid)
    {
        $userInfoDB = model('Weixin')->selectDocInfo($openid);
        if (!empty($userInfoDB) && $userInfoDB[0]['openid'] != null) { // 已存在记录
            return $userInfoDB;
        } else {
            return false;
        }
    }

    /*
     * 公众号用户的基本信息入库
     * */
    public function operateUserInfo($infoArr, $operateType = 0)
    {
        // TODO 先查询，存在则更新，不存在则新增
        $queryRes = model('Weixin')->selectDocInfo($infoArr['openid']);
        if (!empty($queryRes) && $queryRes != null) { // 已存在记录，更新
            switch ($operateType) {
                case 0: // 关注
                    $params = [
                        'sex'                 => $infoArr['sex'],
                        'nickname'            => $infoArr['nickname'],
                        'province'            => $infoArr['province'],
                        'city'                => $infoArr['city'],
                        'country'             => $infoArr['country'],
                        'head_img_url'        => $infoArr['headimgurl'],
                        'subscribe_status'    => $infoArr['subscribe'],
                        'subscribe_time_last' => date('Y-m-d H:i:s', $infoArr['subscribe_time']),
                        'subscribe_scene'     => $infoArr['subscribe_scene'],
                        'qr_scene'            => $infoArr['qr_scene'],
                        'qr_scene_str'        => $infoArr['qr_scene_str'],
                        'remark'              => $infoArr['remark'],
                        'groupid'             => $infoArr['groupid'],
                        'tagid_list'          => $infoArr['tagid_list'],

                    ];
                    break;
                case 1: // 取关
                    $params = [
                        'subscribe_status' => 2,
                        'unsubscribe_time' => date('Y-m-d H:i:s', $infoArr['unsubscribe_time']),
                    ];
                    break;
                default: // 其他
                    $params = [];
                    break;
            }
            trace($params);
            model('Weixin')->updateCommon(
                't_wx_user_info',
                ['openid' => $infoArr['openid'], 'is_delete' => 0],
                $params
            );
        } else { // 不存在记录，新增
            switch ($operateType) {
                case 0:
                    $params = [
                        'openid'              => $infoArr['openid'],
                        'unionid'             => isset($infoArr['unionid']) ? $infoArr['unionid'] : "",
                        'sex'                 => $infoArr['sex'],
                        'nickname'            => $infoArr['nickname'],
                        'province'            => $infoArr['province'],
                        'city'                => $infoArr['city'],
                        'country'             => $infoArr['country'],
                        'head_img_url'        => $infoArr['headimgurl'],
                        'subscribe_status'    => $infoArr['subscribe'],
                        'subscribe_time'      => date('Y-m-d H:i:s', $infoArr['subscribe_time']),
                        'subscribe_time_last' => date('Y-m-d H:i:s', $infoArr['subscribe_time']),
                        'subscribe_scene'     => $infoArr['subscribe_scene'],
                        'qr_scene'            => $infoArr['qr_scene'],
                        'qr_scene_str'        => $infoArr['qr_scene_str'],
                        'remark'              => $infoArr['remark'],
                        'groupid'             => $infoArr['groupid'],
                        'tagid_list'          => $infoArr['tagid_list'],
                        'user_type'           => 0,

                    ];
                    $params['user_type'] = 0;
                    $userIdQuery = model('Weixin')->queryCommon(
                        't_wx_user_info',
                        ['openid' => $infoArr['openid'], 'is_delete' => 0, 'user_type' => 0],
                        'id,subscribe_status'
                    );
                    if ($userIdQuery['subscribe_status'] != 1) {
                        model('Weixin')->updateCommon(
                            't_wx_user_info',
                            ['openid' => $infoArr['openid'], 'is_delete' => 0, 'user_type' => 0],
                            ['subscribe_status' => 1]
                        );
                    }
                    if (empty($userIdQuery) || $userIdQuery['id'] == null) {
                        $userId = model('Weixin')->insertCommon('t_wx_user_info', $params);
                        model('Weixin')->insertCommon('t_wx_doctor_info', ['user_id' => $userId]);
                    } else {
                        model('Weixin')->insertCommon('t_wx_doctor_info', ['user_id' => $userIdQuery['id']]);
                    }
                    break;
                case 1:
                    $params = [
                        'subscribe_status' => 2,
                        'unsubscribe_time' => date('Y-m-d H:i:s', $infoArr['unsubscribe_time']),
                    ];
                    model('Weixin')->updateCommon(
                        't_wx_user_info',
                        ['openid' => $infoArr['openid'], 'is_delete' => 0, 'user_type' => 0],
                        $params
                    );
                    break;
            }

        }
    }

    /*
     * 写入t_wx_attention_log表
     * */
    public function insertAttentionLog($attention_source, $source_type, $operation_type, $scene_value, $remark = '')
    {
        $arr = [
            'attention_source' => $attention_source,
            'source_type'      => $source_type,
            'operation_time'   => date("Y-m-d H:i:s", time()),
            'operation_type'   => $operation_type,
            'scene_value'      => $scene_value,
            'remark'           => $remark,
        ];
        //http_log($arr, __METHOD__, __LINE__); // 记录入参数据
        model('Weixin')->insertCommon('t_log_attention', $arr); // 数据写入 t_wx_attention_log 表
    }

    /*
     * 写入t_attention表
     * */
    public function insertAttention($attention_source, $source_type, $attention_user, $user_type)
    {
        $arr = [
            'attention_source' => $attention_source,
            'source_type'      => $source_type,
            'attention_user'   => $attention_user,
            'user_type'        => $user_type,
        ];
        //http_log($arr, __METHOD__, __LINE__); // 记录入参数据
        model('Weixin')->insertCommon('t_attention', $arr); // 数据写入 t_wx_attention_log 表
    }

    /*
     * 获取待推送的文本内容
     * */
    public function querySendMsg($openid, $paramsArr)
    {
        // 从DB获取用户信息
        $userInfoDB = $this->getUserInfoFromDB($openid);
        if ($userInfoDB[0]['verify_status'] == DocInfoModel::DOCTOR_STATUS_NR) {
            $paramsArr['push_type'] = 1;
        } elseif ($userInfoDB[0]['verify_status'] == DocInfoModel::DOCTOR_STATUS_NO) {
            $paramsArr['push_type'] = 2;
        } else {
            return null;
        }
        // 继续组装查询参数
        $paramsArr['is_delete'] = 0;
        $paramsArr['is_close'] = 0;
        $paramsArr['push_start_time'] = ['<=', date('Y-m-d H:i:s', time())];
        $paramsArr['push_end_time'] = ['>=', date('Y-m-d H:i:s', time())];
        $array = [
            ['wechat_code', '=', $paramsArr['wechat_code']],
            ['wechat_event', '=', $paramsArr['wechat_event']],
            ['push_type', '=', $paramsArr['push_type']],
            ['is_delete', '=', $paramsArr['is_delete']],
            ['is_close', '=', $paramsArr['is_close']],
            ['push_start_time', '<=', date('Y-m-d H:i:s', time())],
            ['push_end_time', '>=', date('Y-m-d H:i:s', time())],
        ];
        $contentRes = model('Weixin')->queryCommon('t_wx_push_rule', $array, 'id,push_content', 1);
        if (!empty($contentRes) && $contentRes['push_content'] != null) { // 查得到
            $content = $contentRes['push_content'];
        } else {
            $content = ' ';
        }

        // 待回复文本记录log，也可写在该方法外记录log
        model('Weixin')->insertPushLogs($openid, 1, $content, 0);

        return $content;
    }

    /*
     * 存储日志 -- 记录微信事件推送log
     * */
    public function sendRecord($openid, $params)
    {
        // XML转数组
        $xmlData = xml2Array($params);
        $wxCreatetime = $xmlData['CreateTime']; // 微信消息创建时间
        unset($xmlData['CreateTime']); // 去掉微信消息创建时间
        $finalParams = json_encode($xmlData);
        $postdata = [
            'openid'           => $openid,
            'type'             => 9,
            'params'           => $finalParams,
            'wxmsg_createtime' => $wxCreatetime,
        ];

        return model('Weixin')->insertPushLogs(
            $postdata['openid'],
            $postdata['type'],
            $postdata['params'],
            $postdata['wxmsg_createtime']
        );
    }
}