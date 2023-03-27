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

namespace app\consumer\controller\v1;

use app\admin\model\HospitalModel;
use app\common\logic\wechat\WechatUtilNew;
use app\common\model\HospitalOutpatientModel;
use app\common\model\Weixin;
use app\common\model\WxDoctorInfoModel;
use app\common\model\WxPushRuleModel;
use app\consumer\service\PayService;
use app\doctor\service\MedicalCommunityService;
use app\utils\Constant;
use app\utils\WxUrlConstant;
use app\common\model\WxUserInfoModel;
use app\utils\BaseUtil;
use app\utils\CommonUtil;
use think\facade\Cache;
use think\facade\Log;

class WeixinController
{
    public $wechat_config;
    public $textTpl;

    private $medicalCommunityId = 0;                //医共体ID
    private $hospitalId = 0;                        //医院ID

    public $subscribeJumpUrl = '';

    public function __construct($wechat_code = 'perinatal_consumer')
    {
        //获取微信配置信息
        $this->wechat_config =
            model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => $wechat_code, 'is_delete' => 0], '*');
        $this->textTpl       = "<xml>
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
        $nonce     = $_GET["nonce"];
        $token     = $this->wechat_config['w_token'];
        $tmpArr    = [$token, $timestamp, $nonce];
        sort($tmpArr, SORT_STRING);
        $tmpStr = implode($tmpArr);
        $tmpStr = sha1($tmpStr);
        if ($tmpStr == $signature) {
            return TRUE;
        } else {
            return FALSE;
        }
    }

    /*
     * 响应函数
     * */
    public function responseMsg()
    {
        $postStr = file_get_contents("php://input");
        if ( !empty($postStr)) {

            $postObj = simplexml_load_string($postStr, 'SimpleXMLElement', LIBXML_NOCDATA);
            $logRes  = $this->sendRecord((string)$postObj->FromUserName, $postObj);
            if ($logRes == 0 || $logRes == 9) {  // 数据库存在日志，就不允许重复发送消息
                echo 'success';
                exit;
            }

            $RX_TYPE = trim($postObj->MsgType);
            switch ($RX_TYPE) {
                case "event":
                    $resultStr = $this->handleEvent($postObj);
                    break;
                default:
                    $resultStr = 'success';
                    break;
            }

            echo $resultStr; // 回复给微信推送
            exit;
        } else {
            echo 'success';
            exit;
        }
    }


    /*
     * 微信事件消息处理函数
     * */
    public function handleEvent($object)
    {
        $contentStr       = "";
        $toUsername       = $object->ToUserName;//公众号原始ID
        $openid           = (string)$object->FromUserName;
        $createTime       = (int)$object->CreateTime;
        $sceneValue       = '';
        $sceneArray       = [];
        $hospital_id      = 0;
        $hospital_version = '';

        if (isset($object->EventKey)) {
            $sceneValue = (string)$object->EventKey;

            if (strpos($object->EventKey, 'qrscene_') !== FALSE) {
                $sceneValue = str_replace('qrscene_', '', $object->EventKey);
            }

            $sceneArray = explode('_', $sceneValue);
        }

        $mpCardContent = '';
        switch ($object->Event) {
            // 关注事件
            case "subscribe":

                // 从公众号获取用户信息
                $userInfo = $this->getUserInfo($openid);
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ subscribeUserInfo ]" . json_encode($userInfo), 'log');
                // 记录attentionlog
                $this->insertAttentionLog($openid, 2, 1, $sceneValue, $userInfo['subscribe_scene']);

                if (count($sceneArray) > 1) {
                    $relDoctorId               = $sceneArray[0] == 'doctor' ? $sceneArray[1] : NULL;
                    $userInfo['rel_doctor_id'] = $relDoctorId;
                }

                // 用户信息入库
                $this->operateUserInfo($userInfo);
                $hospitalName   = '围产营养健康管理';
                $outpatientName = '围产营养';

                $conInfo = model('Weixin')->selectConInfo($openid);
                if (count($sceneArray) > 1) {

                    switch ($sceneArray[0]) {
                        case 'hospital' :
                            $source_type = 1;
                            $hospital_id = $sceneArray[1];
                            break;
                        case 'doctor' :
                            $source_type = 2;
                            $doc_info    = (new WxDoctorInfoModel())->item(['id' => intval($sceneArray[1])], 'hospital_id');
                            $hospital_id = $doc_info['hospital_id'];
                            break;
                        case 'outpatient' :
                            $source_type = 3;
                            $field       = 'hospital.id hospitalId, hospital.name hospitalName, hospital.version_type versionType, 
                                            outpatient.outpatient_name outpatientName';
                            $out_info    = (new HospitalOutpatientModel())->findOutpatient(intval($sceneArray[1]), $field);
                            if ($out_info) {
                                $hospital_id      = $out_info['hospitalId'];
                                $hospital_version = $out_info['versionType'];
                            }
                            if (isset($sceneArray[2]) && !empty($sceneArray[2])) $this->medicalCommunityId = $sceneArray[2];
                            $this->hospitalId = $hospital_id;
                            if ($out_info) {
                                $hospitalName   = $out_info['hospitalName'];
                                $outpatientName = $out_info['outpatientName'];
                            }
                            $outpatientArr = ['openid' => $openid, 'sceneArr' => $sceneArray, 'hospitalId' => $hospital_id, 'consumerId' => $conInfo[0]['id']];
                            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode($outpatientArr), 'log');
                            break;
                        default:
                            $source_type = 0;
                            break;
                    }

                    $this->insertAttention($sceneArray[1], $source_type, $conInfo[0]['id'], 2);
                    if ($hospital_id) $this->bindConsumerTag($hospital_id, $openid, $hospital_version);

                    if ($userInfo['rel_doctor_id'] != NULL) {
                        model('Weixin')->updateCommon(
                            't_wx_consumer_info',
                            ['id' => $conInfo[0]['id'], 'is_delete' => 0],
                            ['rel_doctor_id' => $userInfo['rel_doctor_id']]
                        );
                    }

                } else {
                    /** -1表示来源为空 */
                    $hospital = (new HospitalModel())->findConsumerHospitalIfo($conInfo[0]['id'], ['hospital.id, hospital.version_type']);
                    if ($hospital) $this->bindConsumerTag($hospital['id'], $openid, $hospital['version_type']);
                    $this->insertAttention(-1, 0, $conInfo[0]['id'], 2);
                }

                // 组装查询参数
                $txtParams              = [
                    'wechat_code'  => 2, // 微信事件类型，1=关注
                    'wechat_event' => 1, //1:关注 2:扫码
                    'hospital_id'  => $hospital_id,
                    'push_type'    => WxPushRuleModel::PUSH_TYPE_SUBSCRIBE
                ];
                $this->subscribeJumpUrl = '';
                $contentStr             = $this->querySendMsg($openid, $txtParams);
                // 查询待回复的文本信息
                $realName = !empty($conInfo[0]['real_name']) ? CommonUtil::hideFirstWord($conInfo[0]['real_name']) : '待注册';
                if ( !$contentStr) $contentStr = '欢迎来到围产营养在线管理工具，请点击【查看详情】建立个人电子档案，完成注册！';
                if ( !empty($this->subscribeJumpUrl)) {
                    Cache::store('redis')->set(
                        sprintf(Constant::SUBSCRIBE_TEMPLATE_MES_JUMP_URL, $conInfo[0]['id']),
                        $this->subscribeJumpUrl,
                        600
                    );
                }

                //$mpCardContent = $this->getSubscribeSendMsg($openid);

                $msgArray = [
                    'keyword1' => $hospitalName,
                    'keyword2' => $outpatientName,
                    'keyword3' => $outpatientName . '医生',
                    'keyword4' => '以医院实体卡为准',
                    'keyword5' => $realName,
                    'remark'   => $contentStr
                ];
                $msgRes   = BaseUtil::sendInterventionInfo($msgArray, $openid, 1, Constant::CONSUMER_REGISTER_TEMPLATE, $conInfo[0]['id']);
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]-WxTmpMsg:" . json_encode($msgRes), 'log');
                if ($msgRes) return NULL;

                break;
            // 带参二维码扫描事件
            case "SCAN":
                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode($sceneArray), 'log');
                $conInfo = model('Weixin')->selectConInfo($openid);

                if (count($sceneArray) > 1) {
                    switch ($sceneArray[0]) {
                        case 'hospital' :
                            $source_type = 1;
                            $hospital_id = $sceneArray[1];
                            break;
                        case 'doctor' :
                            $source_type = 2;
                            $doc_info    = (new WxDoctorInfoModel())->item(['id' => intval($sceneArray[1])], 'hospital_id');
                            $hospital_id = $doc_info['hospital_id'];
                            break;
                        case 'outpatient' :
                            $source_type = 3;
                            $field       = 'hospital.id hospitalId, hospital.name hospitalName, hospital.version_type versionType, 
                                            outpatient.outpatient_name outpatientName';
                            $out_info    = (new HospitalOutpatientModel())->findOutpatient(intval($sceneArray[1]), $field);
                            if ($out_info) {
                                $hospital_id      = $out_info['hospitalId'];
                                $hospital_version = $out_info['versionType'];
                            }
//                            $out_info      = (new HospitalOutpatientModel())->item(['id' => intval($sceneArray[1])], 'hospital_id');
//                            $hospital_id   = $out_info['hospital_id'];
                            $outpatientArr = ['openid' => $openid, 'sceneArr' => $sceneArray, 'hospitalId' => $hospital_id, 'consumerId' => $conInfo[0]['id']];
                            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode($outpatientArr), 'log');
                            if (isset($sceneArray[2]) && !empty($sceneArray[2])) $this->medicalCommunityId = $sceneArray[2];
                            $this->hospitalId = $hospital_id;
                            break;
                        default:
                            $source_type = 0;
                            break;
                    }

                    $registerStatus = $conInfo[0]['register_status'];
                    $isClose        = $conInfo[0]['is_close'];

                    $this->insertAttention($sceneArray[1], $source_type, $conInfo[0]['id'], 2, 'scan', $registerStatus, $isClose);
                    if ($source_type == 2) {
                        model('Weixin')->updateCommon(
                            't_wx_consumer_info',
                            ['id' => $conInfo[0]['id'], 'is_delete' => 0],
                            ['rel_doctor_id' => $sceneArray[1]]
                        );
                    }
                    if ($hospital_id) $this->bindConsumerTag($hospital_id, $openid, $hospital_version);
                } else {
                    /** -1表示来源为空 */
                    $hospital = (new HospitalModel())->findConsumerHospitalIfo($conInfo[0]['id'], ['hospital.id, hospital.version_type']);
                    if ($hospital) $this->bindConsumerTag($hospital['id'], $openid, $hospital['version_type']);
                    $this->insertAttention(-1, 0, $conInfo[0]['id'], 2);
                }

                // 记录attentionlog
                $this->insertAttentionLog($openid, 2, 3, $sceneValue);
                // 组装查询参数
                $txtParams = [
                    'wechat_code'  => 2, // 微信事件类型，1=关注
                    'wechat_event' => 3, //1:关注 2:扫码
                    'hospital_id'  => $hospital_id,
                ];

                $contentStr = $this->querySendMsg($openid, $txtParams); // 查询待回复的文本信息
                if ($contentStr == NULL) {
                    $contentStr = '您已完成测评，请通过公众号菜单体验更多服务';
                }

                break;
            case "unsubscribe": // 取关事件
                $this->insertAttentionLog($openid, 2, 2, ''); // 记录attentionlog
                $this->operateUserInfo(['openid' => $openid, 'unsubscribe_time' => $createTime], 1);
                break;
            case "CLICK":
                $key     = $object->EventKey;
                $msgInfo = "";
                switch ($key) {
                    case Constant::CUSTOMER_SERVICE_KET;                //客服
                        $msgInfo = $this->getCustomerSendMsg($openid);
                        break;
                    case Constant::HOSPITAL_SERVICE_KET:                //医院服务
                        $msgInfo = $this->getHospitalServiceSendMsg($openid);
                        break;
                }
                if ($msgInfo) $this->subSendCustomMpCardMsg($msgInfo);

                return "success";
                break;
            default:
                break;
        }

        if ($mpCardContent) {
            $this->subSendCustomMpCardMsg($mpCardContent);

            return "";
        } else {
            return sprintf($this->textTpl, $openid, $toUsername, time(), 'text', $contentStr);
        }
    }

    /*
     * 获取公众号用户的基本信息
     * */
    public function getUserInfo($openid)
    {

        $obj      = new WechatUtilNew($this->wechat_config);
        $userInfo = $obj->getFanInfo($openid);

        return $userInfo;
    }

    private function getSubscribeSendMsg($openid)
    {
        $title    = Constant::CONSUMER_MP_CARD_MESSAGE_TITLE;
        $linkUrl  = 'pages/index/index';
        $mediaUrl = config('view_replace_str')['__STATIC__'] . '/images/mp_card.png';;
        $mediaRes = $this->uploadTempMedia($mediaUrl);
        $mediaId  = !empty($mediaRes['media_id']) ? $mediaRes['media_id'] : 0;
        $appId    = config('app.miniProgramAppId');

        return '{"touser":"' . $openid . '","msgtype":"miniprogrampage","miniprogrampage":{"appid":"' .
            $appId . '","title":"' . $title . '","pagepath":"' . $linkUrl . '","thumb_media_id":"' . $mediaId . '"}}';
    }

    private function getCustomerSendMsg($openid)
    {
        $mediaUrl = config('view_replace_str')['__STATIC__'] . '/images/customer.png';;
        $mediaRes = $this->uploadTempMedia($mediaUrl);
        $mediaId  = !empty($mediaRes['media_id']) ? $mediaRes['media_id'] : 0;

        $res = [
            "touser"  => $openid,
            "msgtype" => 'image',
            "image"   => ["media_id" => $mediaId]
        ];

        return json_encode($res);
    }

    private function getHospitalServiceSendMsg($openid)
    {
        $res = [
            "touser"  => $openid,
            "msgtype" => "text",
            "text"    => ["content" => Constant::HOSPITAL_SERVICE_TEXT]
        ];

        return json_encode($res, JSON_UNESCAPED_UNICODE);
    }

    public function getAccessToken()
    {
        $obj = new WechatUtilNew($this->wechat_config);

        return $obj->getAccessToken();
    }

    private function uploadTempMedia($mediaUrl)
    {
        $access_token = $this->getAccessToken();

        $image = exif_imagetype($mediaUrl);
        $type  = image_type_to_mime_type($image); // 获取文件类型

        $paramData = ['media' => new \CURLFile(realpath($mediaUrl))];
        $url       = "https://api.weixin.qq.com/cgi-bin/media/upload?access_token=" . $access_token . '&type=' . $type;
        $res       = curlByPost($url, $paramData); // 获取 media

        \think\facade\Log::record('[ ' . date('Y-m-d H:i:s') . " ][ uploadTempMedia ]" . $res, 'log');

        $res = json_decode($res, TRUE);

        if (isset($res['error'])) return FALSE;

        return $res;
    }

    public function subSendCustomMpCardMsg($sendStr, $accessToken = '')
    {
        if ( !$sendStr) return FALSE;

        if ( !$accessToken) $accessToken = $this->getAccessToken(); // 获取消费者公众号的基础access_token

        $sendUrl = "https://api.weixin.qq.com/cgi-bin/message/custom/send?access_token=" . $accessToken;
        $res     = curlByPost($sendUrl, $sendStr);

        \think\facade\Log::record('[ ' . date('Y-m-d H:i:s') . " ][ subSendCustomMpCardMsg ]" . $res, 'log');

        return $res;
    }

    /*
     * 获取数据库用户的基本信息
     * */
    public function getUserInfoFromDB($openid)
    {
        $userInfoDB = model('Weixin')->selectConInfo($openid);
        if ( !empty($userInfoDB) && $userInfoDB[0]['openid'] != NULL) { // 已存在记录
            return $userInfoDB[0];
        } else {
            return FALSE;
        }
    }

    /*
     * 公众号用户的基本信息入库
     * */
    public function operateUserInfo(array $infoArr, $operateType = 0)
    {
        $model    = new Weixin();
        $where    = ['openid' => $infoArr['openid'], 'is_delete' => 0];
        $queryRes = (new WxUserInfoModel())->item($where, 'id');

        if ( !empty($queryRes) && $queryRes != NULL) { // 已存在记录，更新
            switch ($operateType) {
                case 0: // 关注
                    $params = [
                        'sex'                 => $infoArr['sex'],
                        'nickname'            => !empty($infoArr['nickname']) ? $infoArr['nickname'] : "",
                        'province'            => $infoArr['province'],
                        'city'                => $infoArr['city'],
                        'country'             => $infoArr['country'],
//                        'head_img_url'        => !empty($infoArr['headimgurl']) ? $infoArr['headimgurl'] : Constant::CONSUMER_DEFAULT_AVATAR,
                        'subscribe_status'    => $infoArr['subscribe'],
                        'subscribe_time_last' => date('Y-m-d H:i:s', $infoArr['subscribe_time']),
                        'subscribe_scene'     => $infoArr['subscribe_scene'],
                        'qr_scene'            => $infoArr['qr_scene'],
                        'qr_scene_str'        => $infoArr['qr_scene_str'],
                        'remark'              => $infoArr['remark'],
                        'groupid'             => $infoArr['groupid'],
                        'tagid_list'          => $infoArr['tagid_list'],
                    ];
                    if ( !empty($infoArr['headimgurl'])) $params['head_img_url'] = $infoArr['headimgurl'];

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
            $model->updateCommon(
                't_wx_user_info',
                $where,
                $params
            );

            $consumer = $model->queryCommon('t_wx_consumer_info', ['user_id' => $queryRes['id']], 'id');
            if ( !$consumer) {
                $model->insertCommon('t_wx_consumer_info', ['user_id' => $queryRes['id'], 'sex' => $infoArr['sex']]);
            }

        } else {

            // 不存在记录，新增
            switch ($operateType) {
                case 0:
                    $params                 = [
                        'openid'              => $infoArr['openid'],
                        'unionid'             => isset($infoArr['unionid']) ? $infoArr['unionid'] : "",
                        'sex'                 => $infoArr['sex'],
                        'nickname'            => !empty($infoArr['nickname']) ? $infoArr['nickname'] : "",
                        'province'            => $infoArr['province'],
                        'city'                => $infoArr['city'],
                        'country'             => $infoArr['country'],
//                        'head_img_url'        => !empty($infoArr['headimgurl']) ? $infoArr['headimgurl'] : Constant::CONSUMER_DEFAULT_AVATAR,
                        'subscribe_status'    => $infoArr['subscribe'],
                        'subscribe_time'      => date('Y-m-d H:i:s', $infoArr['subscribe_time']),
                        'subscribe_time_last' => date('Y-m-d H:i:s', $infoArr['subscribe_time']),
                        'subscribe_scene'     => $infoArr['subscribe_scene'],
                        'qr_scene'            => $infoArr['qr_scene'],
                        'qr_scene_str'        => $infoArr['qr_scene_str'],
                        'remark'              => $infoArr['remark'],
                        'groupid'             => $infoArr['groupid'],
                        'tagid_list'          => $infoArr['tagid_list'],
                        'user_type'           => 1,
                    ];
                    $params['head_img_url'] = !empty($infoArr['headimgurl']) ? $infoArr['headimgurl'] : Constant::CONSUMER_DEFAULT_AVATAR;

                    trace($params);
                    $params['user_type'] = 1;
                    $userIdQuery         = $model->queryCommon(
                        't_wx_user_info',
                        ['openid' => $infoArr['openid'], 'is_delete' => 0, 'user_type' => 1],
                        'id,subscribe_status'
                    );

                    if ( !empty($userIdQuery) && $userIdQuery['subscribe_status'] != 1) {
                        $model->updateCommon(
                            't_wx_user_info',
                            ['openid' => $infoArr['openid'], 'is_delete' => 0, 'user_type' => 1],
                            ['subscribe_status' => 1]
                        );
                    }

                    if (empty($userIdQuery) || $userIdQuery['id'] == NULL) {
                        $userId = $model->insertCommon('t_wx_user_info', $params);
                        $model->insertCommon(
                            't_wx_consumer_info',
                            ['user_id' => $userId, 'sex' => $infoArr['sex']]
                        );
                    } else {
                        $model->insertCommon(
                            't_wx_consumer_info',
                            ['user_id' => $userIdQuery['id'], 'sex' => $infoArr['sex']]
                        );
                    }

                    break;
                case 1:

                    $params = [
                        'subscribe_status' => 2,
                        'unsubscribe_time' => date('Y-m-d H:i:s', $infoArr['unsubscribe_time']),
                    ];
                    $model->updateCommon(
                        't_wx_user_info',
                        $where,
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

        model('Weixin')->insertCommon('t_log_attention', $arr);
    }

    /*
     * 写入t_wx_attention_log表
     * */
    public function insertAttention($attention_source, $source_type, $attention_user, $user_type, $sceneFlag = '', $registerStatus = 0, $consumerClose = 0)
    {
        $weiXin = new Weixin();
        $arr    = [
            'attention_source' => $attention_source,
            'source_type'      => $source_type,
            'attention_user'   => $attention_user,
            'user_type'        => $user_type,
            'is_delete'        => 0
        ];

        $weiXin->insertCommon('t_attention_all', $arr); // 数据写入 t_attention 表

        if ($source_type == 2) {
            $hosOutId = $weiXin->selectHosOut($attention_source);
            if ( !empty($hosOutId) && $hosOutId != NULL && $hosOutId['hosOutId'] != NULL) {

                $array = [
                    'attention_source' => $hosOutId['hosOutId'],
                    'source_type'      => 3,
                    'attention_user'   => $attention_user,
                    'user_type'        => $user_type,
                ];
                $count = $weiXin->countCommon('t_attention', $array);
                if ($count == 0) {
                    $array['rel_doctor_id'] = $attention_source;
                    $weiXin->insertCommon('t_attention', $array);
                }
                $weiXin->insertCommon('t_attention_all', $array);
            }
        }

        if ($source_type == 3) {
            $count   = $weiXin->countCommon('t_attention', $arr);
            $isClose = 0;
            $isCheck = 0;
            if ($count == 0) {
                $weiXin->insertCommon('t_attention', $arr);

                //todo 若医院为用户人数套餐，减少有效数 (扫码且用户已注册)
                if ($sceneFlag == 'scan' && $registerStatus == 1) $isCheck = 1;

                $this->checkMedicalCommunity($attention_user);
            } else {
                //更新绑定时间
                $weiXin->updateCommon('t_attention', $arr, ['attention_time' => date('Y-m-d H:i:s')]);

                //若医院为用户人数套餐且之前为关闭状态，减少有效数
                if ($consumerClose == 1) $isCheck = 1;
                if ($registerStatus == 0) $this->checkMedicalCommunity($attention_user);
            }

            if ($isCheck == 1) {
                $comboFlag = (new PayService())->checkHospitalConsumerCombo(2, $attention_source, $attention_user);
                if ($comboFlag) $isClose = 1;            //患者人数套餐且已达到人数上线, 关闭用户
            }

            if ($consumerClose != $isClose) {
                $weiXin->updateCommon('t_wx_consumer_info', ['id' => $attention_user], ['is_close' => $isClose]);
            }
        }
    }

    /**
     * 给用户打标签
     */
    public function bindConsumerTag($hospitalId = 0, $openid = '', $hospitalVersionType = '')
    {
        if ( !$hospitalId || !$openid) return FALSE;

        $obj        = new WechatUtilNew($this->wechat_config);
        $payTagId   = $obj->createTag(Constant::HOSPITAL_PAY_TAG_NAME, Constant::HOSPITAL_PAY_TAG_KEY);
        $unPayTagId = $obj->createTag(Constant::HOSPITAL_UN_PAY_TAG_NAME, Constant::HOSPITAL_UN_PAY_TAG_KEY);

        if ($payTagId && $unPayTagId) {
            $model = new Weixin();
            if ( !is_numeric($hospitalVersionType)) {
                $hospital            = $model->queryCommon('t_hospital', ['id' => $hospitalId], 'version_type');
                $hospitalVersionType = $hospital ? $hospital['version_type'] : '';
            }

            if ($hospitalVersionType == HospitalModel::VERSION_TYPE_PAY) {
                $obj->batchTagging([$openid], $payTagId);
                $obj->batchUnTagging([$openid], $unPayTagId);
            } else {
                $obj->batchTagging([$openid], $unPayTagId);
                $obj->batchUnTagging([$openid], $payTagId);
            }
        }
    }

    /**
     * 医共体引流
     */
    private function checkMedicalCommunity($consumerId = 0)
    {
        $params = ['consumerId' => $consumerId, 'mcId' => $this->medicalCommunityId];
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . json_encode($params), 'log');
        if ( !$consumerId) return FALSE;

        $model = new Weixin();
        $tag   = $model->queryCommon('t_common_tags', ['name' => '医共体'], 'id');
        if ( !$tag) {
            $tagId = $model->insertCommon('t_common_tags', ['name' => '医共体', 'is_effective' => 1]);
        } else {
            $tagId = $tag['id'];
        }

        if ($this->medicalCommunityId) {
            $mcParams = [
                'consumerId' => $consumerId,
                'mcId'       => $this->medicalCommunityId
            ];
            (new MedicalCommunityService())->addMedicalCommunityConsumer($mcParams);        //引流

            //打标签
            if ($this->hospitalId) {

                $sql = "select * from t_consumer_tags where consumer_id = {$consumerId} and tag_id = {$tagId} 
                            and ( hospital_id = 0 or hospital_id = {$this->hospitalId} )";
                if ( !$model->queryBySql($sql)) {
                    $tagData = ['consumer_id' => $consumerId, 'tag_id' => $tagId, 'hospital_id' => $this->hospitalId];
                    $model->insertCommon('t_consumer_tags', $tagData);
                }
            }

        }
    }

    /*
     * 获取待推送的文本内容
     * */
    public function querySendMsg($openid, $paramsArr)
    {
        // 从DB获取用户信息
        $userInfoDB = $this->getUserInfoFromDB($openid);
        $content    = '';

//        if ($userInfoDB['is_evaluation'] == 1) {
//            return $content;
//        }

        if (empty($paramsArr['push_type'])) {
            if ($userInfoDB['register_status'] == 0) {
                $pushType = 1;
            } else if ($userInfoDB['register_status'] == 1) {
                $pushType = 6;
            }
        } else {
            $pushType = $paramsArr['push_type'];
        }

        $model = new Weixin();

        $array = [
            ['wechat_code', '=', $paramsArr['wechat_code']],
            ['wechat_event', '=', $paramsArr['wechat_event']],
            ['push_type', '=', $pushType],
            ['is_delete', '=', 0],
            ['is_close', '=', 0],
            ['push_start_time', '<=', date('Y-m-d H:i:s', time())],
            ['push_end_time', '>=', date('Y-m-d H:i:s', time())],
        ];

        if ($paramsArr['hospital_id'] > 0) {
            $newArr     = array_merge($array, [['hospital_id', '=', $paramsArr['hospital_id']]]);
            $diyContent = $model->queryCommon('t_wx_push_rule', $newArr, 'id,push_content,jump_url');

            if ( !empty($diyContent) && $diyContent['push_content'] != NULL) { // 查得到
                $content                = $diyContent['push_content'];
                $this->subscribeJumpUrl = $diyContent['jump_url'];

                $model->insertPushLogs($openid, 1, $content, time());

                return $content;
            }
        }

        $array[]    = ['hospital_id', '=', 0];
        $contentRes = $model->queryCommon('t_wx_push_rule', $array, 'id,push_content,jump_url');

        if ( !empty($contentRes) && $contentRes['push_content'] != NULL) { // 查得到
            $content                = $contentRes['push_content'];
            $this->subscribeJumpUrl = $contentRes['jump_url'];
        }

        $model->insertPushLogs($openid, 1, $content, time());

        return $content;
    }

    /*
     * 存储日志 -- 记录微信事件推送log
     * */
    public function sendRecord($openid, $params)
    {
        $xmlData    = json_decode(json_encode($params), TRUE);
        $createTime = $xmlData['CreateTime'];
        unset($xmlData['CreateTime']); // 去掉微信消息创建时间

        return model('Weixin')->insertPushLogs($openid, 9, json_encode($xmlData), $createTime);
    }
}