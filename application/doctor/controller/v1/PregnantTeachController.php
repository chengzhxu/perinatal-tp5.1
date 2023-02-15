<?php

namespace app\doctor\controller\v1;

use app\common\service\PregnantTeachService;
use think\Request;

class PregnantTeachController extends UserInfoController
{
    /**
     * 获取科教菜单
     */
    public function getTeachCategory(Request $request)
    {
        $result = (new PregnantTeachService())->getCategoryTree();

        self::returnMsg(200, $result);
    }

    /**
     * 获取菜单分类下的 schema
     */
    public function getTeachSchema(Request $request)
    {


        $result = (new PregnantTeachService())->getSchemaByCategory(1, 100);

        self::returnMsg(200, $result);
    }
}