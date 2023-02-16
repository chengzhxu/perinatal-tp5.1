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
        //$hospitalId = $this->userInfo['hospitalId'];

        $result = (new PregnantTeachService())->getCategoryTree(81);

        self::returnMsg(200, $result);
    }

    /**
     * 获取菜单分类下的 schema
     */
    public function getTeachSchema(Request $request)
    {
        //$hospitalId = $this->userInfo['hospitalId'];
        //$categoryId = $request->get('categoryId', 0);

        $result = (new PregnantTeachService())->getSchemaByCategory(1, 81);

        self::returnMsg(200, $result);
    }

    /**
     * 获取 schema 下的视频
     */
    public function getVideoBySchema(Request $request)
    {
        //$schemaId = $request->get('schemaId', 0);

        $result = (new PregnantTeachService())->getVideoBySchema(1);

        self::returnMsg(200, $result);
    }
}