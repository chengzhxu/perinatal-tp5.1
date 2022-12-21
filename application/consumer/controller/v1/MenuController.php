<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/7 17:49
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;

use app\common\logic\wechat\WechatUtilNew;
use app\utils\Constant;
use app\utils\Send;

class MenuController
{

    public function createWxMenu()
    {
        $result      = model('Weixin')->selectInfoById(
            't_wx_menu',
            ['wechat_code' => 2, 'is_delete' => 0],
            'select'
        );
        $array       = [
            'button' => []
        ];
        $mpUrl       = 'http://mp.weixin.qq.com';
        $appId       = config('app.miniProgramAppId');
        $mpPrefixStr = Constant::MINI_PROGRAM_PREFIX_STR;
        $mpMiddleStr = Constant::MINI_PROGRAM_MIDDLE_STR;
        $res         = [];
        if ( !empty($result)) {

            foreach ($result as $item => $value) {

                if ($value['pid'] == 0) {
                    $res[$value['id']]        = $value;
                    $res[$value['id']]['sub'] = [];
                } else {
                    $res[$value['pid']]['sub'][] = $value;
                }
            }

            foreach ($res as $item => $value) {
                $buttonType = $this->switchType($value['type']);
                if (empty($value['sub'])) {
                    $item = [
                        'name' => $value['name'],
                        'type' => $buttonType,
                        'url'  => $value['value']
                    ];
                    if ($buttonType == 'miniprogram') {
                        $item['url']   = $mpUrl;
                        $item['appid'] = $appId;
                        $jumpUrl       = $value['value'];
                        if (stripos($jumpUrl, 'https') !== FALSE) $jumpUrl = $mpMiddleStr . urlencode($jumpUrl);
                        $item['pagepath'] = $mpPrefixStr . urlencode($jumpUrl);
                    }

                    $array['button'][] = $item;
                } else {

                    $local = [];
                    foreach ($value['sub'] as $i => $v) {
                        $buttonType = $this->switchType($v['type']);
                        $item       = [
                            'name' => $v['name'],
                            'type' => $buttonType,
                            'url'  => $v['value']
                        ];
                        if ($buttonType == 'miniprogram') {
                            $item['url']   = $mpUrl;
                            $item['appid'] = $appId;
                            $jumpUrl       = $v['value'];
                            if (stripos($jumpUrl, 'https') !== FALSE) $jumpUrl = $mpMiddleStr . urlencode($jumpUrl);
                            $item['pagepath'] = $mpPrefixStr . urlencode($jumpUrl);
                        }

                        $local[] = $item;
                    }
                    $array['button'][] = [
                        'name'       => $value['name'],
                        'sub_button' => $local
                    ];
                }
            }
        }

        $config = model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer'], '*');
        $wechat = new WechatUtilNew($config);
        $result = $wechat->createMenu($array);

        return json($result);
    }

    private function switchType($type)
    {
        $typeString = '';
        switch ($type) {
            case 0:
                $typeString = 'view';
                break;
            case 1:
                $typeString = 'click';
                break;
            case 2:
                $typeString = 'miniprogram';
                break;
        }

        return $typeString;
    }

}