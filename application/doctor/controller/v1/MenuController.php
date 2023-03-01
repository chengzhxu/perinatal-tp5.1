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

namespace app\doctor\controller\v1;

use app\common\logic\wechat\WechatUtilNew;
use app\common\service\PregnantTeachService;
use think\Request;

class MenuController
{

    public function createWxMenu()
    {
        $result = model('Weixin')->selectInfoById(
            't_wx_menu',
            ['wechat_code' => 1],
            'select'
        );
        $array  = [
            'button' => []
        ];
        if ( !empty($result)) {
            foreach ($result as $item => $value) {

                $array['button'][] = [
                    'name' => $value['name'],
                    'type' => $this->switchType($value['type']),
                    'url'  => $value['value']
                ];
            }
        }

        $wechat = new WechatUtilNew();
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
        }

        return $typeString;
    }


    /**
     * 刷新医院孕育科教菜单
     */
    public function refreshTeachCategory(Request $request)
    {
        $hospitalId = $request->param('hospitalId', 0);

        $result = (new PregnantTeachService())->getCategoryTree($hospitalId);
        if ($result) return json($result);

        return json(FALSE);
    }

}