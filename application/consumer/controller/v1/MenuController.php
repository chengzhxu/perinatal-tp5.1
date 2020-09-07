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

class MenuController
{

    public function createWxMenu() {
        $result = model('Weixin')->selectInfoById(
            't_wx_menu',
            ['wechat_code' => 2, 'is_delete' => 0],
            'select'
        );
        $array = [
            'button' => []
        ];
        if (!empty($result)) {
            foreach ($result as $item => $value) {

                $array['button'][] = [
                    'name' => $value['name'],
                    'type' => $this->switchType($value['type']),
                    'url'  => $value['value']
                ];
            }
        }
        $config = model('Weixin')->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer'], '*');
        $wechat = new WechatUtilNew($config);
        $result = $wechat->createMenu($array);
        return json($result);
    }

    private function switchType($type) {
        $typeString = '';
        switch ($type) {
            case 0: $typeString = 'view';break;
            case 1: $typeString = 'click';break;
        }
        return $typeString;
    }

}