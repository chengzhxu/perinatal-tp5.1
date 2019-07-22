<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.chen@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/14 11:51
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\v1\controller;

use app\common\logic\wechat\WechatUtilNew;
use app\utils\Error;
use app\utils\Send;
use think\Controller;

class Wxbaseinterface extends Controller
{
    use Send;
    public function __construct()
    {
        // 配置允许跨域的请求头设置
        header('Access-Control-Allow-Origin:*'); // 若生产服务器已配置允许跨域，则注释该行
        header('Access-Control-Allow-Methods:POST'); // 若生产服务器已配置允许跨域，则注释该行
        header('Access-Control-Allow-Headers:Content-Type,token');
        // 调用父类构造函数校验请求头中的 token 信息
        parent::__construct();
    }

    /**
     * js sdk
     */
    public function JsSdk(){

        $url  = isset($_POST['url']) ? $_POST['url'] : "";
        $list  = isset($_POST['list']) ? $_POST['list'] : "";
        if ($url == NULL || $url == ""){
            return json(["code" => 400,"msg" => "url为空！"]);
        }
        if ($list != NULL && $list != ''){
            $listArray = strpos($list,",");
        } else {
            $listArray = NULL;
        }
        $wechat = new WechatUtilNew();
        $signPackage = $wechat->getSignJsPackageNew($url,$listArray);

        return self::returnMsg(200,$signPackage);
    }

}