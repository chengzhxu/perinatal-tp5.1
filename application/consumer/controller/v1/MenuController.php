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
use app\common\model\Weixin;
use app\utils\Constant;
use app\utils\Send;

class MenuController
{

    public function createWxMenu()
    {
        $model = new Weixin();

        $tagWhere = [
            ['type', '=', 0],
            ['tag_id', '>', 0]
        ];
        $tagRes   = $model->queryCommonsOrder('t_common_wechat_tag', $tagWhere, 'tag_id, tag_key', 'id');
        $config   = $model->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer'], '*');
        foreach ($tagRes as $t) {
            $this->createTagMenu($t['tag_key'], $t['tag_id'], $config, $model);
        }

        $result = $this->createTagMenu('all', 0, $config, $model);

        return json($result);
    }


    private function createTagMenu($tagKey = "", $tagId = 0, $config = NULL, $model = NULL)
    {
        if ( !$tagKey) return FALSE;

        if ( !$model) $model = new Weixin();
        if ( !$config) $config = $model->queryCommon('t_wx_config', ['wechat_code' => 'perinatal_consumer'], '*');

        $menuSql = "select * from t_wx_menu where wechat_code = 2 and is_delete = 0 ";
        if ($tagKey == 'all') {
            $menuSql .= " and (FIND_IN_SET('" . $tagKey . "', tag_keys) or FIND_IN_SET('onlyall', tag_keys))";
        } else {
            $menuSql .= " and (FIND_IN_SET('all', tag_keys) or FIND_IN_SET('" . $tagKey . "', tag_keys)) ";
        }
        $menuSql .= " order by sort";
        $result  = $model->queryBySql($menuSql);

        $mpUrl       = 'http://mp.weixin.qq.com';
        $appId       = config('app.miniProgramAppId');
        $mpPrefixStr = Constant::MINI_PROGRAM_PREFIX_STR;
        $mpMiddleStr = Constant::MINI_PROGRAM_MIDDLE_STR;
        $array       = [
            'button' => []
        ];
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
                    if ($buttonType == 'event') {
                        $item = [
                            'type' => 'click',
                            'name' => $value['name'],
                            'key'  => $value['value']
                        ];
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
                        if ($buttonType == 'event') {
                            $item = [
                                'type' => 'click',
                                'name' => $v['name'],
                                'key'  => $v['value']
                            ];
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

        $wechat = new WechatUtilNew($config);
        if ($tagId) {
            $array['matchrule'] = ['tag_id' => $tagId];

            return $wechat->createConMenu($array);
        } else {
            return $wechat->createMenu($array);
        }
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
            case 3:
                $typeString = 'event';
                break;
        }

        return $typeString;
    }

}