<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/2 10:19
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


use app\common\logic\wechat\WechatUtilNew;

class BaseUtil
{
    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-08-02 10:23:30
     * @param      $url jssdk授权url
     * @param      $list 授权功能列表
     * @param null $config 加载的config
     * @name       time
     * @return array|bool
     */
    public static function jsSdk($url,$list,$config = null){

        if ($url == NULL || $url == ""){
            return false;
        }
        if ($list != NULL && $list != ''){
            $listArray = strpos($list,",");
        } else {
            $listArray = NULL;
        }
        $wechat = new WechatUtilNew($config);
        $signPackage = $wechat->getSignJsPackageNew($url,$listArray);

        return $signPackage;
    }

    public function batchSendCommon($pushnoticekey,$send_type,$page,$pageSize,$aliasData,$changData){

        // 获取入参
        $rawData = file_get_contents('php://input');
        $rawDataArr = json_decode($rawData,true);

        $pageSize = (isset($rawDataArr['pageSize'])) ? $rawDataArr['pageSize'] : 100;
        $page = (isset($rawDataArr['page'])) ? $rawDataArr['page'] : 1;
        //查询推送人群
        $tableName = ($rawDataArr['send_type'] == 1) ? 't_wx_doctor_info' : 't_wx_consumer_info';
        $aliasString = '';

        foreach ($rawDataArr['aliasData'] as $columns => $alias){

            $aliasString = $aliasString.$columns.' as '.$alias.',';
        }
        $aliasTO = rtrim($aliasString,',');
        $specialUser = model('Msgbatchsend')->specialUser($rawDataArr,$page,$pageSize,$tableName,$aliasTO);

        //查询推送内容
        $sendContent = model('Msgbatchsend')->sendContent($rawDataArr);

        $Obj = ($rawDataArr['send_type'] == 1) ? 'app\common\logic\wechat\WechatUtil' : 'app\common\logic\wechat\WechatUtilConsumer'; // 可变类名必须为全路径


        $wechatObj = new $Obj();
        //请求accesstoken
        $access_token = $wechatObj->getAccessToken();
        //计数
        $num = 0;
        //开始时间毫秒时间戳
        $start_time = microtime(true);
        $idhead = ($rawDataArr['send_type'] == 1) ? 'yly_wx_tempmsg' : 'yly_wx_tempmsg_cus';
        foreach ($specialUser as $key => $value) {

            $changData = json_decode($sendContent['tplmsg'],true);
            if (isset($rawDataArr['changData']) && $rawDataArr['changData'] != null){
                foreach ($rawDataArr['changData'] as $key1 => $value1){
                    if (strpos($key1,'_') !== false){
                        $key1Arr = explode('_',$key1);
                        $key1 = $key1Arr[0];

                        if(strpos($changData[$key1], '{'.$key1Arr[1].'}') !== false){
                            $changData[$key1] = str_replace('{'.$key1Arr[1].'}',$value[$value1],$changData[$key1]);
                        }
                    }
                    if(strpos($changData[$key1], '{'.$key1.'}') !== false){
                        $changData[$key1] = str_replace('{'.$key1.'}',$value[$value1],$changData[$key1]);
                    }
                }
            }
            if ($rawDataArr['is_url'] == 0){
                $params = json_encode($this->json_tempalte($value['openid'],$changData,Config::get($idhead.'.'.$sendContent['tplmsg_flag']),$sendContent['tpl_url'].$value['remark']),JSON_UNESCAPED_UNICODE);
            }else{
                $params = json_encode($this->json_tempalte($value['openid'],$changData,Config::get($idhead.'.'.$sendContent['tplmsg_flag']),'',$sendContent['tpl_minipro_appid'],$sendContent['tpl_minipro_pagepath'],1),JSON_UNESCAPED_UNICODE);
            }

            Log::record('[ '.date('Y-m-d H:i:s')." ][ LOG:specialUser ][ ".__METHOD__." ]".json_encode($params),'log');

            $fp = fsockopen('api.weixin.qq.com', 80, $error_code, $error_msg, 1);
            if (!$fp) {
                Log::record('[ '.date('Y-m-d H:i:s')." ][ LOG:Batch_TmpMsg_Send_SocketInfo ][ ".__METHOD__." ]".json_encode('ERRORCODE:'.$error_code.';ERRORMSG:'.$error_msg),'log');
            }
            stream_set_blocking($fp,0);//开启资源流非阻塞模式
            $http = "POST /cgi-bin/message/template/send?access_token={$access_token} HTTP/1.1\r\nHost: api.weixin.qq.com\r\nContent-type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($params) . "\r\nConnection:close\r\n\r\n$params\r\n\r\n";
            Log::record('[ '.date('Y-m-d H:i:s')." ][ LOG:http ][ ".__METHOD__." ]".$http,'log');
            fwrite($fp, $http);
            fclose($fp);
            $num = $num +1;
            //这里就是遍历推送到各个openID了、sleep是为了防止推送过快出问题。100毫秒 (1秒 = 1000毫秒)
            usleep(100000);
        }

        $losttime = microtime(true) - $start_time;
        $losttime = substr($losttime,0,4);
        $content = 'This bath-send was send to: '.$num.' users,used: '.$losttime.' seconds.';
        Log::record('[ '.date('Y-m-d H:i:s')." ][ LOG:Batch_TmpMsg_Send ][ ".__METHOD__." ]".json_encode($content),'log');
        $this->api->addResponses(['send_nums'=>$num,'used_times'=>$losttime.'sec']);
        $this->api->res2Json();
    }
}