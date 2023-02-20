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
        $result = (new PregnantTeachService())->getCategoryTree($this->userInfo['hospitalId']);

        self::returnMsg(200, $result);
    }

    /**
     * 更新医院科教菜单
     */
    public function updateTeachCategory(Request $request)
    {
        $result = (new PregnantTeachService())->updateCategory($request->param(), $this->userInfo['hospitalId']);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 获取菜单分类下的 schema
     */
    public function getTeachSchema(Request $request)
    {
        $params = $request->param();
        $result = (new PregnantTeachService())->getSchemaByCategory($params, $this->userInfo['hospitalId']);

        self::returnMsg(200, $result);
    }

    /**
     * 获取 schema 下的视频
     */
    public function getVideoBySchema(Request $request)
    {
        $schemaId = $request->get('schemaId', 0);
        $result   = (new PregnantTeachService())->getVideoBySchema($schemaId);

        self::returnMsg(200, $result);
    }

    /**
     * 新增 schema
     */
    public function addTeachSchema(Request $request)
    {
        $result = (new PregnantTeachService())->addSchema($request->param(), $this->userInfo['hospitalId']);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 新增 schema
     */
    public function updateTeachSchema(Request $request)
    {
        $result = (new PregnantTeachService())->updateSchema($request->param(), $this->userInfo['hospitalId']);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 发送方案（schema）给用户
     */
    public function sendSchema(Request $request)
    {
        $params     = $request->param();
        $hospitalId = $this->userInfo['hospitalId'];
        $doctorId   = $this->userInfo['id'];

        $result = (new PregnantTeachService())->sendSchemaToConsumer($params, $hospitalId, $doctorId);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}